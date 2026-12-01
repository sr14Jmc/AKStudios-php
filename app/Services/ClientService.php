<?php

/**
 * Fichas de clientes (CRM, SPEC cap. 13). Por ahora solo lo que necesitan
 * las solicitudes de la web; el resto llega con el panel.
 *
 * Traslado de `clients.service.ts`.
 */

namespace App\Services;

use App\Domain\CalendarDate;
use App\Domain\Clients;
use App\Domain\Contracts;
use App\Domain\Payments;
use App\Exceptions\RequestRejected;
use App\Models\Client;
use App\Models\PaymentMovement;
use App\Models\QuoteRequest;
use App\Models\ReservationRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ClientService
{
    /**
     * Ficha del cliente para una solicitud: si ya hay una con el mismo
     * teléfono (últimos 9 dígitos) se usa la más antigua y se completa el
     * correo si faltaba; si no, se crea una nueva. Devuelve su id.
     *
     * @param  array{fullName: string, phone: string, email?: ?string}  $contact
     */
    public function ensureForContact(array $contact): string
    {
        $key = Clients::phoneKey($contact['phone']);
        $email = ($contact['email'] ?? null) ?: null;

        if ($key !== '') {
            $existing = Client::query()->where('phone_key', $key)->orderBy('created_at')->first();
            if ($existing) {
                if (! $existing->email && $email) {
                    $existing->update(['email' => $email]);
                }

                return $existing->id;
            }
        }

        return Client::query()->create([
            'full_name' => $contact['fullName'],
            'phone' => $contact['phone'],
            'phone_key' => $key,
            'email' => $email,
        ])->id;
    }

    /**
     * Código Cliente AK (programa de beneficios del contrato): "AK-2026-001",
     * correlativo por año. Se asigna una sola vez y se conserva; si ya lo
     * tiene, se devuelve el mismo.
     */
    public function assignCode(Client $client, ?int $year = null): string
    {
        return DB::transaction(function () use ($client, $year) {
            $fresh = Client::query()->lockForUpdate()->findOrFail($client->id);
            if (! $fresh->client_code) {
                $year ??= (int) substr(CalendarDate::today(now()), 0, 4);
                $fresh->update(['client_code' => Contracts::clientCode($year, app(RequestService::class)->nextSequence("CLI-{$year}"))]);
            }
            $client->client_code = $fresh->client_code;

            return $fresh->client_code;
        });
    }

    /**
     * Busca la ficha por su código Cliente AK (con o sin guiones/minúsculas).
     */
    public function findByCode(string $code): ?Client
    {
        $code = strtoupper(trim($code));

        return $code === '' ? null : Client::query()->where('client_code', $code)->first();
    }

    /**
     * Código Cliente AK de quien recomendó (formularios de cotizar y
     * reservar): debe existir y no ser el del propio cliente (mismo
     * WhatsApp). Devuelve el código normalizado, o null si vino vacío.
     *
     * @throws RequestRejected 422 con el mensaje en el campo referralCode
     */
    public function referrerCode(?string $code, string $phone): ?string
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return null;
        }
        $referrer = $this->findByCode($code);
        if (! $referrer) {
            throw new RequestRejected('VALIDATION_ERROR', 422, 'Revisa los datos marcados.', ['referralCode' => 'No encontramos ese código Cliente AK. Revísalo con quien te recomendó.']);
        }
        if (Clients::phoneKey((string) $referrer->phone) === Clients::phoneKey($phone)) {
            throw new RequestRejected('VALIDATION_ERROR', 422, 'Revisa los datos marcados.', ['referralCode' => 'Ese es tu propio código: compártelo con quien quieras recomendar.']);
        }

        return $code;
    }

    /** Máximo de fichas que muestra el directorio. */
    private const LIST_LIMIT = 300;

    /**
     * Directorio con búsqueda opcional, ordenado por actividad más reciente.
     * Cada ficha lleva sus estadísticas (ver withStats).
     *
     * @return Collection<int, Client>
     */
    public function directory(?string $query = null): Collection
    {
        $found = trim((string) $query) !== '' ? $this->search($query) : Client::query()->get();
        $this->withStats($found);

        return $found->sortByDesc(fn (Client $c) => $c->stats['lastActivity'] ?? $c->created_at->format('Y-m-d'))
            ->values()->take(self::LIST_LIMIT);
    }

    /**
     * Ficha 360°: datos, cotizaciones, reservas, totales económicos de las
     * reservas activas y posibles duplicados (mismo teléfono; nunca se
     * fusionan solos, cap. 9.4).
     *
     * @return array<string, mixed>
     */
    public function detail(Client $client): array
    {
        $quotes = $client->quotes()->latest()->get();
        $reservations = $client->reservations()->orderByDesc('event_date')->get();
        $twins = $client->phone_key
            ? Client::query()->where('phone_key', $client->phone_key)->whereKeyNot($client->id)->get()
            : collect();
        $this->withStats(collect([$client])->merge($twins));

        $active = $reservations->where('status', '!=', 'cancelada');
        $movements = PaymentMovement::query()->whereIn('reservation_id', $active->pluck('id'))->get()->groupBy('reservation_id');
        $contracted = $paid = $balance = 0;
        foreach ($active as $r) {
            $s = Payments::summarize($r->pricing['totalCents'] ?? null, $r->pricing['depositCents'] ?? null,
                ($movements[$r->id] ?? collect())->map(fn ($m) => ['kind' => $m->kind, 'amountCents' => $m->amount_cents, 'voided' => $m->voided_at !== null]));
            $contracted += $r->pricing['totalCents'] ?? 0;
            $paid += $s['netCents'];
            $balance += max($s['balanceCents'] ?? 0, 0);
        }

        return [
            'client' => $client,
            'quotes' => $quotes,
            'convertedQuoteIds' => $reservations->pluck('quote_id')->filter()->flip(),
            'reservations' => $reservations,
            'contractedCents' => $contracted,
            'paidCents' => $paid,
            'balanceCents' => $balance,
            'duplicates' => $twins,
        ];
    }

    /**
     * Crea o edita una ficha. Editar no cambia los datos de contacto
     * copiados en solicitudes ya recibidas.
     *
     * @param  array{fullName: string, phone: string, email: ?string, documentId: ?string, notes: ?string}  $input
     */
    public function save(?Client $client, array $input): Client
    {
        $row = [
            'full_name' => $input['fullName'],
            'phone' => $input['phone'],
            'phone_key' => Clients::phoneKey($input['phone']),
            'email' => $input['email'] ?: null,
            'document_id' => $input['documentId'] ?: null,
            'notes' => $input['notes'] ?: null,
        ];
        if ($client) {
            $client->update($row);

            return $client;
        }

        return Client::query()->create($row);
    }

    /**
     * Agrega a cada ficha `stats` = cotizaciones, reservas no canceladas,
     * última actividad (fecha de evento más reciente) y segmento, con dos
     * consultas agrupadas (no una por cliente). Compatible con MySQL 5.7.
     *
     * @param  Collection<int, Client>  $clients
     */
    public function withStats(Collection $clients): void
    {
        $ids = $clients->pluck('id')->all();
        $quotes = QuoteRequest::query()->whereIn('client_id', $ids)
            ->selectRaw('client_id, COUNT(*) AS n, MAX(event_date) AS last')->groupBy('client_id')->get()->keyBy('client_id');
        $reservations = ReservationRequest::query()->whereIn('client_id', $ids)
            ->selectRaw("client_id, SUM(CASE WHEN status <> 'cancelada' THEN 1 ELSE 0 END) AS n, MAX(event_date) AS last")
            ->groupBy('client_id')->get()->keyBy('client_id');
        $today = CalendarDate::today(now());

        foreach ($clients as $c) {
            $q = $quotes[$c->id] ?? null;
            $r = $reservations[$c->id] ?? null;
            $last = collect([$q?->last, $r?->last])->filter()->map(fn ($d) => substr((string) $d, 0, 10))->sort()->last();
            $count = (int) ($r?->n ?? 0);
            $c->stats = [
                'quotes' => (int) ($q?->n ?? 0),
                'reservations' => $count,
                'lastActivity' => $last,
                'segment' => Clients::segment($count, $last, $today),
            ];
        }
    }

    /**
     * Busca por nombre (sin importar tildes ni mayúsculas), WhatsApp, DNI o
     * correo. El directorio de un estudio es pequeño: se filtra en PHP con
     * la misma regla de la versión React (Domain\Clients::matchesSearch).
     *
     * @return Collection<int, Client>
     */
    public function search(string $query, ?int $limit = null): Collection
    {
        $found = Client::query()->orderBy('full_name')->get()
            ->filter(fn (Client $c) => Clients::matchesSearch([$c->full_name, $c->phone, $c->document_id, $c->email, $c->client_code], $query))
            ->values();

        return $limit ? $found->take($limit)->values() : $found;
    }
}
