<?php

/**
 * Pagos, reembolsos y precio acordado de una reserva (SPEC cap. 13).
 *
 * - El precio acordado se guarda congelado en la reserva (pricing): cambiar
 *   el catálogo después no lo altera (cap. 12.8).
 * - Cada pago o reembolso es un movimiento con su fecha REAL (no la del
 *   evento), medio y n.º de operación.
 * - Los movimientos nunca se borran: un error se corrige anulándolo con
 *   motivo, y queda quién y cuándo lo anuló (cap. 13.4).
 * - Una clave de idempotencia evita registrar dos veces el mismo pago.
 * - El primer pago de un cliente le asigna su código Cliente AK (contrato).
 * Esto NO cobra dinero ni emite comprobantes SUNAT (cap. 13.6).
 *
 * Traslado de `payments.service.ts`.
 */

namespace App\Services;

use App\Domain\Money;
use App\Domain\Payments;
use App\Domain\Pricing;
use App\Exceptions\RequestRejected;
use App\Models\Client;
use App\Models\PaymentMovement;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PaymentService
{
    public function __construct(private RequestService $requests) {}

    /**
     * Movimientos de una reserva (con quién los registró) y su resumen:
     * acordado, adelanto, cobrado, saldo y estado de pago.
     *
     * @return array<string, mixed>
     */
    public function summary(ReservationRequest $reservation): array
    {
        $movements = PaymentMovement::query()->with('user:id,name')
            ->where('reservation_id', $reservation->id)
            ->orderBy('paid_on')->orderBy('created_at')->get();
        $total = $reservation->pricing['totalCents'] ?? null;
        $deposit = $reservation->pricing['depositCents'] ?? null;

        return [
            'movements' => $movements,
            'totalCents' => $total,
            'depositCents' => $deposit,
        ] + Payments::summarize($total, $deposit, $movements->map(fn (PaymentMovement $m) => [
            'kind' => $m->kind, 'amountCents' => $m->amount_cents, 'voided' => $m->voided_at !== null,
        ]));
    }

    /**
     * Registra un pago o reembolso. En una reserva cancelada solo se aceptan
     * reembolsos. Con la misma clave de idempotencia no se duplica.
     *
     * @param  array<string, mixed>  $input  datos validados (PaymentForm)
     *
     * @throws RequestRejected
     */
    public function create(ReservationRequest $reservation, array $input, User $user): void
    {
        if ($input['kind'] === 'pago' && $reservation->status === 'cancelada') {
            throw new RequestRejected('INVALID_TRANSITION', 409, 'La reserva está cancelada: solo se pueden registrar reembolsos.');
        }
        $key = $input['idempotencyKey'] ?? null;
        if ($key && PaymentMovement::query()->where('idempotency_key', $key)->exists()) {
            return; // mismo envío repetido: ya quedó registrado
        }
        try {
            DB::transaction(function () use ($reservation, $input, $user, $key) {
                PaymentMovement::query()->create([
                    'reservation_id' => $reservation->id,
                    'kind' => $input['kind'],
                    'amount_cents' => $input['amountCents'],
                    'paid_on' => $input['paidOn'],
                    'method' => $input['method'],
                    'operation_number' => ($input['operationNumber'] ?? null) ?: null,
                    'note' => ($input['note'] ?? null) ?: null,
                    'user_id' => $user->id,
                    'idempotency_key' => $key,
                ]);
                // Contrato, programa «Cliente AK»: el código se asigna al formalizar con el primer pago.
                if ($input['kind'] === 'pago' && $reservation->client_id && ($client = Client::query()->find($reservation->client_id)) && ! $client->client_code) {
                    $code = app(ClientService::class)->assignCode($client, (int) substr($input['paidOn'], 0, 4));
                    $this->requests->recordEvent('reservation', $reservation->id, $reservation->status, $reservation->status, "Código Cliente AK asignado: {$code}.", $user->id);
                }
                $label = Payments::KIND_LABELS[$input['kind']];
                $this->requests->recordEvent('reservation', $reservation->id, $reservation->status, $reservation->status,
                    "{$label} registrado: ".Money::of($input['amountCents'])->format()." ({$input['paidOn']}).", $user->id);
            });
        } catch (UniqueConstraintViolationException $e) {
            if (! $key) {
                throw $e;
            }
        }
    }

    /**
     * Anula un movimiento (no lo borra).
     *
     * @throws RequestRejected
     */
    public function void(PaymentMovement $movement, string $reason, User $user): void
    {
        DB::transaction(function () use ($movement, $reason, $user) {
            $m = PaymentMovement::query()->lockForUpdate()->findOrFail($movement->id);
            if ($m->voided_at) {
                throw new RequestRejected('CONFLICT', 409, 'Ese movimiento ya estaba anulado.');
            }
            $m->update(['voided_at' => now(), 'void_reason' => $reason, 'voided_by' => $user->id]);
            $reservation = $m->reservation;
            $this->requests->recordEvent('reservation', $reservation->id, $reservation->status, $reservation->status,
                'Movimiento anulado ('.Money::of($m->amount_cents)->format()."): {$reason}", $user->id);
        });
    }

    /**
     * Define o corrige el precio acordado (p. ej. una solicitud web que llegó
     * sin precio). Conserva los extras acordados y deja en el historial el
     * total anterior y el nuevo.
     *
     * @param  array<string, mixed>  $input  datos validados (PricingForm)
     *
     * @throws RequestRejected
     */
    public function setPricing(ReservationRequest $reservation, array $input, User $user): void
    {
        DB::transaction(function () use ($reservation, $input, $user) {
            $current = ReservationRequest::query()->lockForUpdate()->findOrFail($reservation->id);
            $extras = $current->pricing['extras'] ?? [];
            try {
                $price = Pricing::calculate(
                    Money::of($input['basePriceCents']),
                    array_map(fn ($e) => ['id' => $e['id'], 'unitPrice' => Money::of($e['unitPriceCents']), 'quantity' => $e['quantity']], $extras),
                    Money::of($input['discountCents']),
                    Money::of($input['surchargeCents']),
                    $input['depositPercent'],
                );
            } catch (InvalidArgumentException) {
                throw new RequestRejected('VALIDATION_ERROR', 400, 'El descuento no puede superar el precio.', ['discount' => 'Descuento mayor que el precio']);
            }
            $note = ($input['note'] ?? null) ?: null;
            $before = isset($current->pricing['totalCents']) ? Money::of($current->pricing['totalCents'])->format() : 'sin precio';
            $current->update(['pricing' => [
                'packageName' => $current->pricing['packageName'] ?? $current->package_name,
                'basePriceCents' => $input['basePriceCents'],
                'extras' => $extras,
                'discountCents' => $input['discountCents'],
                'surchargeCents' => $input['surchargeCents'],
                'totalCents' => $price['total']->cents,
                'depositPercent' => $input['depositPercent'],
                'depositCents' => $price['deposit']->cents,
                'note' => $note,
            ]]);
            $this->requests->recordEvent('reservation', $current->id, $current->status, $current->status,
                "Precio acordado: {$before} → ".$price['total']->format().'.'.($note ? " {$note}" : ''), $user->id);
        });
    }
}
