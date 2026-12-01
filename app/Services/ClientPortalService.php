<?php

/**
 * Mi Espacio AK: acceso del cliente a su reserva y lo que ve en su espacio.
 *
 * Acceso: código de reserva + WhatsApp registrado (completo o últimos 4
 * dígitos). Con 4 dígitos hay 10 000 combinaciones, así que hay dos límites:
 * - por visitante (IP): 10 intentos fallidos cada 15 minutos;
 * - por código de reserva: 10 intentos fallidos por hora, vengan de donde
 *   vengan (nadie puede repartir los intentos entre muchas IP).
 * Si no coincide se responde lo mismo que si el código no existiera, para no
 * revelar qué códigos son reales.
 *
 * El espacio muestra la reserva, sus etapas, pagos (sin datos internos del
 * equipo), las galerías que el cliente ya puede ver, la entrega de videos y
 * archivos (Cloudflare R2, si el estudio la publicó) y su código Cliente AK.
 */

namespace App\Services;

use App\Domain\ClientPortal;
use App\Domain\Galleries;
use App\Domain\Payments;
use App\Exceptions\RequestRejected;
use App\Models\Client;
use App\Models\Gallery;
use App\Models\PaymentMovement;
use App\Models\ReservationRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;

class ClientPortalService
{
    private const IP_FAILS = 10;

    private const IP_WINDOW = 900;

    private const CODE_FAILS = 10;

    private const CODE_WINDOW = 3600;

    public function __construct(private GalleryService $galleries, private DeliveryService $deliveries) {}

    /**
     * Reserva que corresponde al código y WhatsApp escritos.
     *
     * @throws RequestRejected
     */
    public function find(string $code, string $phone, string $ip): ReservationRequest
    {
        $code = strtoupper(trim($code));
        $ipKey = 'portal-ip:'.$ip;
        $codeKey = 'portal-code:'.$code;
        if (RateLimiter::tooManyAttempts($ipKey, self::IP_FAILS) || RateLimiter::tooManyAttempts($codeKey, self::CODE_FAILS)) {
            throw new RequestRejected('RATE_LIMITED', 429, 'Demasiados intentos. Espera unos minutos o escríbenos por WhatsApp.');
        }
        $reservation = ReservationRequest::query()->where('code', $code)->first();
        if (! $reservation || ! ClientPortal::phoneMatches((string) $reservation->client_phone, $phone)) {
            RateLimiter::hit($ipKey, self::IP_WINDOW);
            RateLimiter::hit($codeKey, self::CODE_WINDOW);
            throw new RequestRejected('NOT_FOUND', 404, 'No encontramos una reserva con ese código y WhatsApp. Revisa los datos.');
        }

        return $reservation;
    }

    /**
     * Todo lo que ve el cliente en su espacio.
     *
     * @return array<string, mixed>
     */
    public function dashboard(ReservationRequest $r): array
    {
        $movements = PaymentMovement::query()->where('reservation_id', $r->id)
            ->orderBy('paid_on')->orderBy('created_at')->get();
        $total = $r->pricing['totalCents'] ?? null;
        $deposit = $r->pricing['depositCents'] ?? null;
        $summary = Payments::summarize($total, $deposit, $movements->map(fn (PaymentMovement $m) => [
            'kind' => $m->kind, 'amountCents' => $m->amount_cents, 'voided' => $m->voided_at !== null,
        ]));

        return [
            'reservation' => $r,
            'firstName' => explode(' ', trim((string) $r->client_name))[0],
            'step' => ClientPortal::stepIndex($r->status),
            'clientCode' => $r->client_id ? Client::query()->whereKey($r->client_id)->value('client_code') : null,
            'payments' => [
                'totalCents' => $total,
                'depositCents' => $deposit,
                'paidCents' => $summary['netCents'],
                'balanceCents' => $summary['balanceCents'],
                'status' => $summary['status'],
                'statusLabel' => ClientPortal::PAYMENT_LABELS[$summary['status']] ?? $summary['status'],
                // Solo pagos y reembolsos vigentes; sin notas internas ni quién los registró.
                'history' => $movements->whereNull('voided_at')->map(fn (PaymentMovement $m) => [
                    'kind' => $m->kind,
                    'date' => substr((string) $m->paid_on, 0, 10),
                    'method' => Payments::METHOD_LABELS[$m->method] ?? $m->method,
                    'amountCents' => $m->amount_cents,
                ])->values()->all(),
            ],
            'galleries' => $this->visibleGalleries($r),
            'delivery' => $this->deliveries->forClient($r),
        ];
    }

    /**
     * Galerías que el cliente ya puede ver: las de esta reserva y las que el
     * estudio creó para él sin reserva.
     *
     * @return Collection<int, Gallery>
     */
    public function visibleGalleries(ReservationRequest $r): Collection
    {
        $galleries = Gallery::query()
            ->where(fn ($q) => $q->where('reservation_id', $r->id)
                ->orWhere(fn ($q) => $q->whereNull('reservation_id')->whereNotNull('client_id')->where('client_id', $r->client_id)))
            ->orderByDesc('updated_at')->get()
            ->filter(fn (Gallery $g) => Galleries::clientCanView($g->status))->values();
        $this->galleries->withCounts($galleries);

        return $galleries;
    }
}
