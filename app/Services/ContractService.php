<?php

/**
 * Contratos de prestación de servicios (SPEC cap. 14).
 *
 * - La plantilla y sus cláusulas viven en Domain\Contracts; aquí se arman
 *   los DATOS: los fijos del estudio (Ajustes → Contrato) y los de cada
 *   reserva (cliente, evento, paquete, precio acordado).
 * - Un contrato por reserva. Mientras es borrador o enviado se puede editar;
 *   al aceptarse queda bloqueado con la huella SHA-256 de sus datos. Para
 *   cambiar uno aceptado hay que anularlo (con motivo) y rehacerlo: sube la
 *   versión.
 * - El código "Cliente AK" (AK-2026-001) se asigna al cliente con su primer
 *   contrato y se conserva para los siguientes.
 *
 * Traslado de `contracts.service.ts`.
 */

namespace App\Services;

use App\Domain\CalendarDate;
use App\Domain\Contracts;
use App\Exceptions\RequestRejected;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Package;
use App\Models\QuoteRequest;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ContractService
{
    private const SETTINGS_KEY = 'contract';

    /** Transiciones permitidas de un contrato. */
    private const ALLOWED = [
        'borrador' => ['enviado', 'aceptado', 'anulado'],
        'enviado' => ['enviado', 'aceptado', 'anulado'],
        'aceptado' => ['anulado'],
        'anulado' => [],
    ];

    public function __construct(
        private SettingsService $settings,
        private RequestService $requests,
        private PdfService $pdf,
    ) {}

    /**
     * Datos fijos del estudio para los contratos (guardados o los iniciales:
     * los del contrato que el estudio usa hoy; el DNI se completa en el panel).
     *
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $defaults = [
            'place' => 'Perú',
            'representative' => 'Jhamil Saul Mendoza Cotrina',
            'representativeDocument' => '',
            'address' => 'Jirón Rafael Narvaez 191 - Cajamarca',
            'phone' => $this->settings->site()['phones'][0]['display'] ?? '',
            'email' => 'akjhamilmcestudios@gmail.com',
            'contacts' => [],
            'videoFormat' => Contracts::DEFAULT_TEXTS['videoFormat'],
            'photoFormat' => Contracts::DEFAULT_TEXTS['photoFormat'],
            'deadlines' => Contracts::DEFAULT_TEXTS['deadlines'],
            'balanceMoment' => Contracts::DEFAULT_TEXTS['balanceMoment'],
        ];

        return array_merge($defaults, $this->settings->raw(self::SETTINGS_KEY) ?? []);
    }

    /** Guarda los datos fijos (Ajustes → Contrato). */
    public function saveSettings(array $input, string $userId): void
    {
        $this->settings->put(self::SETTINGS_KEY, $input, $userId);
    }

    /**
     * Pantalla del contrato de una reserva: el guardado, el borrador a
     * editar, lo que falta y si se puede editar.
     *
     * @return array{contract: ?Contract, draft: array, missing: list<string>, canEdit: bool}
     */
    public function editor(ReservationRequest $reservation): array
    {
        $contract = Contract::query()->where('reservation_id', $reservation->id)->first();
        $draft = $contract && $contract->status !== 'anulado' ? $contract->data : $this->draft($reservation);

        return [
            'contract' => $contract,
            'draft' => $draft,
            'missing' => self::missing($draft, $reservation->pricing !== null),
            'canEdit' => $contract?->status !== 'aceptado',
        ];
    }

    /**
     * Crea o actualiza el contrato de una reserva (queda como borrador, o
     * sube de versión si estaba anulado).
     *
     * @param  array<string, mixed>  $input  datos validados (ContractForm)
     *
     * @throws RequestRejected
     */
    public function save(ReservationRequest $reservation, array $input, User $user): Contract
    {
        if (! $reservation->pricing) {
            throw new RequestRejected('CONFLICT', 409, 'Primero define el precio acordado de la reserva.');
        }
        $existing = Contract::query()->where('reservation_id', $reservation->id)->first();
        if ($existing?->status === 'aceptado') {
            throw new RequestRejected('CONFLICT', 409, 'El contrato ya fue aceptado. Anúlalo para rehacerlo.');
        }
        $base = $this->draft($reservation);
        $year = (int) substr($input['contractDate'], 0, 4);

        return DB::transaction(function () use ($reservation, $input, $user, $existing, $base, $year) {
            $client = $reservation->client_id ? Client::query()->find($reservation->client_id) : null;
            // Código Cliente AK: se asigna una vez y se conserva.
            $clientCode = $client?->client_code ?: Contracts::clientCode($year, $this->requests->nextSequence("CLI-{$year}"));
            if ($client) {
                // El nombre completo y el DNI del contrato son los oficiales: se guardan en la ficha.
                $client->update(['client_code' => $clientCode, 'full_name' => $input['clientName']]
                    + ($input['clientDocument'] !== '' ? ['document_id' => $input['clientDocument']] : []));
            }

            $data = array_merge($base, [
                'contractDate' => $input['contractDate'],
                'client' => ['name' => $input['clientName'], 'document' => $input['clientDocument'], 'treatment' => $input['treatment'], 'code' => $clientCode],
                'protagonists' => $input['protagonists'],
                'occasion' => $input['occasion'],
                'event' => [
                    'title' => $input['eventTitle'],
                    'date' => substr((string) $reservation->event_date, 0, 10),
                    'details' => $input['eventDetails'],
                    'coverage' => $input['coverage'],
                    'startTime' => $input['startTime'],
                    'endTime' => $input['endTime'],
                ],
                'packageLabel' => $input['packageLabel'],
                'services' => $input['services'],
                'deliverables' => $input['deliverables'],
                'delivery' => ['videoFormat' => $input['videoFormat'], 'photoFormat' => $input['photoFormat'], 'deadlines' => $input['deadlines']],
                'payment' => ['balanceMoment' => $input['balanceMoment']] + $base['payment'],
                'options' => ['meal' => $input['meal'], 'referralProgram' => $input['referralProgram'], 'extraClauses' => $input['extraClauses']],
            ]);

            if ($existing) {
                $redo = $existing->status === 'anulado';
                $existing->update([
                    'data' => $data,
                    'client_id' => $reservation->client_id,
                    'status' => $redo ? 'borrador' : $existing->status,
                    'version' => $redo ? $existing->version + 1 : $existing->version,
                    'void_reason' => $redo ? null : $existing->void_reason,
                    'updated_by' => $user->id,
                ]);
                $contract = $existing;
            } else {
                $contract = Contract::query()->create([
                    'code' => Contracts::contractCode($year, $this->requests->nextSequence("CTR-{$year}")),
                    'reservation_id' => $reservation->id,
                    'client_id' => $reservation->client_id,
                    'data' => $data,
                    'created_by' => $user->id,
                    'updated_by' => $user->id,
                ]);
                $contract->refresh();
            }
            $this->requests->recordEvent('reservation', $reservation->id, $reservation->status, $reservation->status,
                "Contrato {$contract->code} guardado (versión {$contract->version}).", $user->id);

            return $contract;
        });
    }

    /**
     * Marca un contrato como enviado, aceptado (lo bloquea con su huella) o
     * anulado (con motivo).
     *
     * @throws RequestRejected
     */
    public function changeStatus(Contract $contract, string $to, ?string $note, User $user): void
    {
        $from = $contract->status;
        if (! in_array($to, self::ALLOWED[$from] ?? [], true)) {
            throw new RequestRejected('INVALID_TRANSITION', 409, 'No se puede pasar de «'.Contracts::STATUS_LABELS[$from].'» a «'.(Contracts::STATUS_LABELS[$to] ?? $to).'».');
        }
        $set = ['status' => $to, 'updated_by' => $user->id];
        if ($to === 'aceptado') {
            $set += ['accepted_at' => now(), 'accepted_note' => $note, 'data_hash' => self::hash($contract->data)];
        }
        if ($to === 'anulado') {
            $set['void_reason'] = $note;
        }
        $contract->update($set);

        if ($from !== $to) {
            $reservation = $contract->reservation;
            $label = ['enviado' => 'enviado al cliente', 'aceptado' => 'aceptado', 'anulado' => 'anulado'][$to];
            $this->requests->recordEvent('reservation', $reservation->id, $reservation->status, $reservation->status,
                "Contrato {$contract->code} {$label}".($note ? ": {$note}" : '.'), $user->id);
        }
    }

    /** Huella SHA-256 de los datos de un contrato (para verificar que no cambió). */
    public static function hash(array $data): string
    {
        return hash('sha256', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * PDF del contrato con sus datos guardados (congelados).
     *
     * @return array{file: string, fileName: string}
     */
    public function pdf(Contract $contract): array
    {
        $code = $contract->code.($contract->version > 1 ? ' · v'.$contract->version : '');
        $file = $this->pdf->render('pdf.contract', ['c' => $contract, 'd' => $contract->data], 'A4', 'portrait',
            ['text' => $code.' · {PAGE_NUM}/{PAGE_COUNT}', 'right' => 56, 'bottom' => 30, 'size' => 6.8]);

        return ['file' => $file, 'fileName' => "Contrato-{$contract->code}-".PdfService::fileSafe($contract->data['client']['name']).'.pdf'];
    }

    /** Avisos de lo que falta para un contrato completo. */
    public static function missing(array $data, bool $hasPricing): array
    {
        $missing = [];
        if (! $hasPricing) {
            $missing[] = 'Define el precio acordado de la reserva (el contrato toma de ahí el total, el adelanto y el saldo).';
        }
        if (! $data['studio']['representativeDocument']) {
            $missing[] = 'Falta el DNI del representante (Ajustes → Contrato).';
        }
        if (! $data['client']['document']) {
            $missing[] = 'Falta el DNI del cliente.';
        }
        if (! $data['event']['startTime'] || ! $data['event']['endTime']) {
            $missing[] = 'Falta el horario de cobertura (saldrá con líneas para llenar a mano).';
        }
        if ($data['deliverables'] === []) {
            $missing[] = 'La lista «Se entregará» está vacía.';
        }

        return $missing;
    }

    /**
     * Borrador sugerido con los datos de la reserva y del estudio.
     *
     * @return array<string, mixed>
     */
    private function draft(ReservationRequest $r): array
    {
        $settings = $this->settings();
        $site = $this->settings->site();
        $client = $r->client_id ? Client::query()->find($r->client_id) : null;
        $package = $r->package_id ? Package::query()->find($r->package_id) : null;
        $eventType = ($r->quote_id ? QuoteRequest::query()->whereKey($r->quote_id)->value('event_type') : null) ?? $r->service_name ?? 'Evento';
        $pricing = $r->pricing;

        $packageName = $pricing['packageName'] ?? $r->package_name ?? 'Propuesta a medida';
        $packageLabel = preg_match('/^paquete/i', $packageName) ? $packageName : "Paquete {$packageName}";
        $coverage = $package?->duration ?? '';
        $hours = self::hoursOf($coverage);
        $services = array_merge($package?->deliverables ?? [], array_map(
            fn ($e) => $e['name'].($e['quantity'] > 1 ? ' × '.$e['quantity'] : ''), $pricing['extras'] ?? []));
        $deadlines = $settings['deadlines'];
        if (collect($services)->contains(fn ($s) => preg_match('/cuadro de firmas/i', $s))) {
            $deadlines[] = 'Cuadro de firmas (5 días hábiles antes del evento).';
        }
        $treatment = 'la';
        $total = $pricing['totalCents'] ?? 0;
        $deposit = $pricing['depositCents'] ?? 0;
        $startTime = $r->start_time;

        return [
            'contractDate' => CalendarDate::today(now()),
            'place' => $settings['place'],
            'studio' => [
                'name' => $site['name'],
                'tagline' => $site['tagline'],
                'representative' => $settings['representative'],
                'representativeDocument' => $settings['representativeDocument'],
                'address' => $settings['address'],
                'phone' => $settings['phone'],
                'email' => $settings['email'],
                'contacts' => $settings['contacts'],
            ],
            'client' => ['name' => $client?->full_name ?? $r->client_name, 'document' => $client?->document_id ?? '', 'treatment' => $treatment, 'code' => $client?->client_code ?? ''],
        ] + Contracts::defaultsFor($eventType, $treatment) + [
            'event' => [
                'title' => mb_strtoupper("{$eventType} – {$packageLabel}"),
                'date' => substr((string) $r->event_date, 0, 10),
                'details' => $r->location ? ["Lugar: {$r->location}"] : [],
                'coverage' => $coverage,
                'startTime' => $startTime,
                'endTime' => self::addHours($startTime, $hours),
            ],
            'packageLabel' => $packageLabel,
            'services' => array_values($services),
            'deliverables' => [],
            'delivery' => ['videoFormat' => $settings['videoFormat'], 'photoFormat' => $settings['photoFormat'], 'deadlines' => array_values($deadlines)],
            'payment' => [
                'totalCents' => $total,
                'depositPercent' => $pricing['depositPercent'] ?? 50,
                'depositCents' => $deposit,
                'balanceCents' => $total - $deposit,
                'balanceMoment' => $settings['balanceMoment'],
            ],
            'options' => ['meal' => $hours === null || $hours >= 4, 'referralProgram' => true, 'extraClauses' => ''],
        ];
    }

    /** "5 horas" → 5; "1:30 h" → 1.5; sin número → null. */
    private static function hoursOf(?string $text): ?float
    {
        return $text && preg_match('/(\d+)(?::(\d{2}))?\s*h/i', $text, $m) ? (int) $m[1] + (isset($m[2]) ? (int) $m[2] / 60 : 0) : null;
    }

    /** "16:00" + 5 h → "21:00" (sin pasar de las 23:59). */
    private static function addHours(?string $time, ?float $hours): ?string
    {
        if (! $time || $hours === null) {
            return null;
        }
        [$h, $m] = array_map('intval', explode(':', $time));
        $total = min($h * 60 + $m + (int) round($hours * 60), 23 * 60 + 59);

        return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
    }
}
