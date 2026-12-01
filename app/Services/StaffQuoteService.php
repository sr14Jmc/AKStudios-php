<?php

/**
 * Cotizaciones en el panel (SPEC cap. 12): las arma el equipo para clientes
 * que escriben por WhatsApp, llaman o vienen al estudio, cambian de estado y
 * se convierten en reserva.
 *
 * Reglas:
 * - Los precios de paquetes y extras salen del catálogo de la base, nunca de
 *   lo que mande el formulario (cap. 12.4). Solo una propuesta "a medida"
 *   lleva un precio escrito por el equipo.
 * - Hasta 4 alternativas; cada una queda congelada con su total y adelanto.
 * - Una cotización produce UNA sola reserva (índice único en quote_id).
 *
 * Traslado de `staff-quotes.service.ts` y de changeQuoteStatus /
 * convertQuoteToReservation de `quotes.service.ts`.
 */

namespace App\Services;

use App\Domain\CalendarDate;
use App\Domain\Money;
use App\Domain\Pricing;
use App\Domain\RequestStatus;
use App\Exceptions\RequestRejected;
use App\Models\Category;
use App\Models\Client;
use App\Models\Extra;
use App\Models\Package;
use App\Models\QuoteRequest;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StaffQuoteService
{
    /** Máximo de alternativas (Básico / Plus / Premium / Integral). */
    public const MAX_OPTIONS = 4;

    /** Adelanto por defecto de una propuesta a medida. */
    private const DEFAULT_DEPOSIT_PERCENT = 50;

    public function __construct(
        private AvailabilityService $availability,
        private RequestService $requests,
        private ClientService $clients,
    ) {}

    /**
     * Alternativas en un formato común: las de una cotización del panel o la
     * opción única de una solicitud web (sacada de su copia congelada).
     *
     * @return list<array<string, mixed>>
     */
    public static function optionsOf(QuoteRequest $quote): array
    {
        if (! empty($quote->options)) {
            return $quote->options;
        }
        $s = $quote->snapshot;

        return [[
            'id' => '',
            'label' => 'Pedido del cliente',
            'packageName' => $s['packageName'] ?? 'Propuesta a medida',
            'packagePriceCents' => $s['packagePriceCents'] ?? null,
            'extras' => $s['extras'] ?? [],
            'discountCents' => 0,
            'depositPercent' => 50,
            'totalCents' => $s['totalCents'] ?? null,
            'depositCents' => $s['depositCents'] ?? null,
            'note' => null,
        ]];
    }

    /**
     * Crea una cotización desde el panel.
     *
     * @param  array<string, mixed>  $data  datos validados (StaffQuoteForm)
     * @return array{id: string, code: string, duplicate: bool}
     *
     * @throws RequestRejected
     */
    public function create(array $data, User $user): array
    {
        $key = $data['idempotencyKey'] ?? null;
        if ($key && ($existing = QuoteRequest::query()->where('idempotency_key', $key)->first())) {
            return ['id' => $existing->id, 'code' => $existing->code, 'duplicate' => true];
        }
        $today = $this->availability->today();
        if (CalendarDate::compare($data['eventDate'], $today) < 0) {
            throw new RequestRejected('DATE_TOO_SOON', 400, 'La fecha del evento ya pasó.', ['eventDate' => 'Fecha pasada']);
        }
        if (! empty($data['validUntil']) && CalendarDate::compare($data['validUntil'], $today) < 0) {
            throw new RequestRejected('VALIDATION_ERROR', 400, 'La vigencia no puede ser una fecha pasada.', ['validUntil' => 'Fecha pasada']);
        }

        $options = [];
        foreach (array_values($data['options']) as $i => $option) {
            $options[] = $this->buildOption($option, $i);
        }
        $first = $options[0];
        $year = (int) substr($today, 0, 4);

        return DB::transaction(function () use ($data, $options, $first, $year, $key, $user) {
            $contact = $this->resolveContact($data);
            $quote = QuoteRequest::query()->create([
                'code' => RequestStatus::quoteCode($year, $this->requests->nextSequence("COT-{$year}")),
                'status' => 'en_revision',
                'source' => 'panel',
                'package_id' => $first['packageId'],
                'category_id' => null,
                // Resumen = primera alternativa (para listas y totales rápidos).
                'snapshot' => [
                    'packageName' => $first['packageName'],
                    'categoryName' => $first['categoryName'],
                    'packagePriceCents' => $first['packagePriceCents'],
                    'extras' => $first['extras'],
                    'totalCents' => $first['totalCents'],
                    'depositCents' => $first['depositCents'],
                ],
                'options' => $options,
                'valid_until' => $data['validUntil'] ?? null,
                'event_type' => $data['eventType'],
                'event_date' => $data['eventDate'],
                'location' => $data['location'] ?? null,
                'guests' => $data['guests'] ?? null,
                'notes' => $data['notes'] ?? null,
                'client_name' => $contact['fullName'],
                'client_phone' => $contact['phone'],
                'client_email' => $contact['email'],
                'client_id' => $contact['clientId'],
                'created_by' => $user->id,
                'idempotency_key' => $key,
            ]);
            $n = count($options);
            $this->requests->recordEvent('quote', $quote->id, null, 'en_revision', "Creada en el panel con {$n} alternativa".($n === 1 ? '' : 's').'.', $user->id);

            return ['id' => $quote->id, 'code' => $quote->code, 'duplicate' => false];
        });
    }

    /**
     * Cambia el estado si la transición está permitida y lo deja en el historial.
     *
     * @throws RequestRejected
     */
    public function changeStatus(QuoteRequest $quote, string $to, User $user, ?string $note): void
    {
        DB::transaction(function () use ($quote, $to, $user, $note) {
            $current = QuoteRequest::query()->lockForUpdate()->findOrFail($quote->id);
            $from = $current->status;
            if (! RequestStatus::canChangeQuote($from, $to)) {
                throw new RequestRejected('INVALID_TRANSITION', 409, 'No se puede pasar de «'.RequestStatus::label($from).'» a «'.RequestStatus::label($to).'».');
            }
            $current->update(['status' => $to]);
            $this->requests->recordEvent('quote', $current->id, $from, $to, $note, $user->id);
        });
    }

    /**
     * Convierte una cotización en UNA reserva "Pendiente de confirmación"
     * (SPEC cap. 12.7): precio acordado = base + extras que se mantienen −
     * descuento + recargo; la fecha se vuelve a validar (salvo excepción con
     * motivo); la cotización queda Aceptada y todo va al historial.
     *
     * @param  array<string, mixed>  $input  datos validados (ConvertQuoteForm)
     *
     * @throws RequestRejected
     */
    public function convert(QuoteRequest $quote, array $input, User $user): ReservationRequest
    {
        try {
            return DB::transaction(function () use ($quote, $input, $user) {
                $quote = QuoteRequest::query()->lockForUpdate()->findOrFail($quote->id);
                if ($quote->reservation()->exists()) {
                    throw new RequestRejected('QUOTE_ALREADY_CONVERTED', 409, 'Esta cotización ya tiene una reserva.');
                }
                $status = $quote->status;
                if (! RequestStatus::canConvertQuote($status)) {
                    throw new RequestRejected('INVALID_TRANSITION', 409, 'Una cotización «'.RequestStatus::label($status).'» no se puede convertir en reserva.');
                }

                // Lo que se acepta: la alternativa elegida o la única opción de una cotización web.
                $option = null;
                if (! empty($quote->options)) {
                    $wanted = $input['optionId'] ?? $quote->options[0]['id'];
                    $option = collect($quote->options)->firstWhere('id', $wanted);
                    if (! $option) {
                        throw new RequestRejected('VALIDATION_ERROR', 400, 'Elige la alternativa que aceptó el cliente.', ['optionId' => 'Alternativa no válida']);
                    }
                }
                $s = $quote->snapshot;
                $accepted = $option ? [
                    'packageId' => $option['packageId'], 'packageName' => $option['packageName'], 'categoryName' => $option['categoryName'],
                    'packagePriceCents' => $option['packagePriceCents'], 'extras' => $option['extras'],
                    'depositPercent' => $option['depositPercent'], 'discountCents' => $option['discountCents'],
                ] : [
                    'packageId' => $quote->package_id, 'packageName' => $s['packageName'] ?? null, 'categoryName' => $s['categoryName'] ?? null,
                    'packagePriceCents' => $s['packagePriceCents'] ?? null, 'extras' => $s['extras'] ?? [],
                    'depositPercent' => null, 'discountCents' => 0,
                ];

                $base = $input['basePriceCents'] ?? $accepted['packagePriceCents'];
                if ($base === null) {
                    throw new RequestRejected('VALIDATION_ERROR', 400, 'Esta cotización es a medida: indica el precio acordado.', ['basePrice' => 'Escribe el precio acordado']);
                }
                $kept = isset($input['keepExtraIds'])
                    ? array_values(array_filter($accepted['extras'], fn ($e) => in_array($e['id'], $input['keepExtraIds'], true)))
                    : $accepted['extras'];
                $package = $accepted['packageId'] ? Package::query()->find($accepted['packageId']) : null;
                $depositPercent = $input['depositPercent'] ?? $accepted['depositPercent'] ?? $package?->deposit_percent ?? 50;
                // Descuento de la alternativa + el adicional que se pacte al convertir.
                $discount = $accepted['discountCents'] + ($input['discountCents'] ?? 0);
                $surcharge = $input['surchargeCents'] ?? 0;
                $price = $this->price($base, $kept, $discount, $surcharge, $depositPercent);

                $pricing = [
                    'packageName' => $accepted['packageName'],
                    'basePriceCents' => $base,
                    'extras' => $kept,
                    'discountCents' => $discount,
                    'surchargeCents' => $surcharge,
                    'totalCents' => $price['total']->cents,
                    'depositPercent' => $depositPercent,
                    'depositCents' => $price['deposit']->cents,
                    'note' => ($input['note'] ?? null) ?: null,
                ];

                // Fecha: misma regla de cupos que la web, con candado por día.
                $date = substr((string) $quote->event_date, 0, 10);
                $this->requests->lockDay($date);
                $override = (bool) ($input['overrideAvailability'] ?? false);
                if (! $override) {
                    $this->availability->assertDateForStaff($date);
                }

                $serviceId = $quote->category_id ?? $package?->category_id ?? 'otros';
                $service = Category::query()->find($serviceId);
                $clientId = $quote->client_id ?? $this->clients->ensureForContact(['fullName' => $quote->client_name, 'phone' => $quote->client_phone, 'email' => $quote->client_email]);
                $today = $this->availability->today();
                $reservation = ReservationRequest::query()->create([
                    'code' => RequestStatus::reservationCode($today, $this->requests->nextSequence("RES-{$today}")),
                    'status' => 'pendiente',
                    'service_id' => $serviceId,
                    'service_name' => $service?->name ?? $accepted['categoryName'] ?? 'Propuesta a medida',
                    'package_id' => $package?->id,
                    'package_name' => $accepted['packageName'],
                    'event_date' => $date,
                    'start_time' => $input['startTime'] ?? null,
                    'guests' => $quote->guests,
                    'location' => $quote->location,
                    'notes' => $quote->notes,
                    'client_name' => $quote->client_name,
                    'client_phone' => $quote->client_phone,
                    'client_email' => $quote->client_email,
                    'client_id' => $clientId,
                    'referral_code' => $quote->referral_code,
                    'quote_id' => $quote->id,
                    'pricing' => $pricing,
                ]);
                $overrideNote = $override ? ' Fecha forzada: '.$input['overrideReason'].'.' : '';
                $this->requests->recordEvent('reservation', $reservation->id, null, 'pendiente', "Creada desde la cotización {$quote->code}.{$overrideNote}", $user->id);

                $quote->update(['status' => 'aceptada', 'client_id' => $clientId, 'accepted_option_id' => $option['id'] ?? null]);
                $optionNote = $option ? " (aceptó «{$option['label']}»: {$option['packageName']})" : '';
                $this->requests->recordEvent('quote', $quote->id, $status, 'aceptada', "Convertida en la reserva {$reservation->code}{$optionNote}.", $user->id);

                return $reservation;
            });
        } catch (UniqueConstraintViolationException) {
            // Dos conversiones simultáneas: la segunda choca con el índice único.
            throw new RequestRejected('QUOTE_ALREADY_CONVERTED', 409, 'Esta cotización ya tiene una reserva.');
        }
    }

    /**
     * Calcula una alternativa con los precios de la base: paquete (o precio
     * a medida) + extras − descuento, con su adelanto.
     *
     * @throws RequestRejected
     */
    private function buildOption(array $input, int $index): array
    {
        $wanted = collect($input['extras'] ?? [])->filter(fn ($q) => (int) $q > 0);
        $extras = Extra::query()->whereIn('id', $wanted->keys())->where('active', true)->orderBy('sort_order')->get()
            ->map(fn (Extra $e) => [
                'id' => $e->id, 'name' => $e->name, 'unitPriceCents' => $e->unit_price_cents,
                'quantity' => $e->allows_quantity ? min(99, (int) $wanted[$e->id]) : 1,
            ])->values()->all();
        $label = $input['label'];

        if ($input['packageId'] === WebContentService::CUSTOM_PACKAGE_ID) {
            $base = [
                'packageId' => null, 'packageName' => $input['customName'], 'categoryName' => null,
                'priceCents' => $input['customPriceCents'], 'regularPriceCents' => null, 'duration' => null, 'delivery' => null,
                'deliverables' => $input['customDeliverables'] ?? [], 'depositPercent' => self::DEFAULT_DEPOSIT_PERCENT,
            ];
        } else {
            // El equipo puede cotizar también paquetes ocultos en la web (p. ej. de temporada).
            $package = Package::query()->with('category')->find($input['packageId']);
            if (! $package) {
                throw new RequestRejected('VALIDATION_ERROR', 400, "La alternativa «{$label}» usa un paquete que no existe.", ["options.{$index}.packageId" => 'Paquete no válido']);
            }
            $base = [
                'packageId' => $package->id, 'packageName' => $package->name, 'categoryName' => $package->category?->name,
                'priceCents' => $package->price_cents, 'regularPriceCents' => $package->regular_price_cents,
                'duration' => $package->duration, 'delivery' => $package->delivery,
                'deliverables' => $package->deliverables ?? [], 'depositPercent' => $package->deposit_percent,
            ];
        }

        try {
            $price = $this->price($base['priceCents'], $extras, $input['discountCents'] ?? 0, 0, $base['depositPercent']);
        } catch (RequestRejected) {
            throw new RequestRejected('VALIDATION_ERROR', 400, "En «{$label}» el descuento supera el precio.", ["options.{$index}.discount" => 'Descuento mayor que el precio']);
        }

        return [
            'id' => 'op-'.($index + 1),
            'label' => $label,
            'packageId' => $base['packageId'],
            'packageName' => $base['packageName'],
            'categoryName' => $base['categoryName'],
            'packagePriceCents' => $base['priceCents'],
            'regularPriceCents' => $base['regularPriceCents'],
            'duration' => $base['duration'],
            'delivery' => $base['delivery'],
            'deliverables' => $base['deliverables'],
            'extras' => $extras,
            'discountCents' => $input['discountCents'] ?? 0,
            'totalCents' => $price['total']->cents,
            'depositPercent' => $base['depositPercent'],
            'depositCents' => $price['deposit']->cents,
            'note' => ($input['note'] ?? null) ?: null,
        ];
    }

    /**
     * Desglose con Domain\Pricing.
     *
     * @throws RequestRejected si el descuento supera el precio
     */
    private function price(int $base, array $extras, int $discount, int $surcharge, int $depositPercent): array
    {
        try {
            return Pricing::calculate(
                Money::of($base),
                array_map(fn ($e) => ['id' => $e['id'], 'unitPrice' => Money::of($e['unitPriceCents']), 'quantity' => $e['quantity']], $extras),
                Money::of($discount),
                Money::of($surcharge),
                $depositPercent,
            );
        } catch (InvalidArgumentException) {
            throw new RequestRejected('VALIDATION_ERROR', 400, 'El descuento no puede superar el precio.', ['discount' => 'Descuento mayor que el precio']);
        }
    }

    /** Datos de contacto: los de la ficha elegida o los escritos (crea o reutiliza la ficha). */
    private function resolveContact(array $data): array
    {
        if (! empty($data['clientId'])) {
            $client = Client::query()->find($data['clientId']);
            if (! $client) {
                throw new RequestRejected('NOT_FOUND', 404, 'El cliente ya no existe.', ['clientId' => 'Elige otro cliente']);
            }

            return ['clientId' => $client->id, 'fullName' => $client->full_name, 'phone' => $client->phone, 'email' => $client->email];
        }
        $contact = ['fullName' => $data['fullName'], 'phone' => $data['phone'], 'email' => ($data['email'] ?? null) ?: null];

        return $contact + ['clientId' => $this->clients->ensureForContact($contact)];
    }
}
