<?php

/**
 * Solicitudes de reserva (SPEC cap. 10). Por ahora, lo que usa la web
 * (/reservar-sesion): registrar una solicitud y consultar su estado.
 *
 * Una solicitud web entra como "Recibida" (nueva). Solicitar NO confirma la
 * fecha: el equipo la revisa, contacta al cliente y la confirma.
 * Código público AK-AAMMDD-NNN (formato del sistema V4) con la fecha de
 * registro en Lima.
 *
 * En el panel: cambio de estado con historial.
 *
 * Traslado de `createReservationRequest`, `lookupReservation` y
 * `changeReservationStatus` de `reservations.service.ts`.
 */

namespace App\Services;

use App\Domain\Clients;
use App\Domain\RequestStatus;
use App\Domain\Vouchers;
use App\Exceptions\RequestRejected;
use App\Models\Category;
use App\Models\Package;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    public function __construct(
        private AvailabilityService $availability,
        private RequestService $requests,
        private ClientService $clients,
        private VoucherService $vouchers,
    ) {}

    /**
     * Registra una solicitud de reserva de la web.
     *
     * @param  array<string, mixed>  $data  datos ya validados (ReservationRequestForm)
     * @return array{code: string, status: string, duplicate: bool}
     *
     * @throws RequestRejected
     */
    public function createPublic(array $data): array
    {
        $key = $data['idempotencyKey'] ?? null;
        if ($key && ($existing = ReservationRequest::query()->where('idempotency_key', $key)->first())) {
            return ['code' => $existing->code, 'status' => $existing->status, 'duplicate' => true];
        }

        // Se guardan los nombres como copia: si luego cambian en el catálogo,
        // la solicitud sigue mostrando lo que el cliente eligió.
        $service = Category::query()->whereKey($data['serviceId'])->where('active', true)->first();
        if (! $service) {
            throw new RequestRejected('VALIDATION_ERROR', 422, 'Revisa los datos marcados.', ['serviceId' => 'Servicio no válido']);
        }
        // "Canjear vale" no es un paquete del catálogo: queda con su código aparte.
        $isVoucher = ($data['packageId'] ?? null) === Vouchers::PACKAGE_ID;
        $voucher = $isVoucher ? Vouchers::normalize((string) ($data['voucherCode'] ?? '')) : null;
        $package = empty($data['packageId']) || $isVoucher ? null : Package::query()
            ->whereKey($data['packageId'])->where('category_id', $service->id)->where('active', true)->first();
        $referral = $this->referral($data);
        $today = $this->availability->today();
        $date = $data['eventDate'];

        try {
            return DB::transaction(function () use ($data, $service, $package, $voucher, $referral, $today, $date, $key) {
                $this->requests->lockDay($date);
                $this->availability->assertDateBookable($date);
                if ($voucher) {
                    // El vale debe existir, estar activo, vigente, con usos libres y ser de este servicio.
                    // Se guarda el código exacto del vale (el cliente pudo escribirlo sin "AK-").
                    $voucher = $this->vouchers->assertRedeemable($voucher, $service->id, $today)->code;
                }

                $reservation = ReservationRequest::query()->create([
                    'code' => RequestStatus::reservationCode($today, $this->requests->nextSequence("RES-{$today}")),
                    'status' => 'nueva',
                    'service_id' => $service->id,
                    'service_name' => $service->name,
                    'package_id' => $package?->id,
                    'package_name' => $voucher ? Vouchers::PACKAGE_NAME : $package?->name,
                    'voucher_code' => $voucher,
                    'referral_code' => $referral,
                    'event_date' => $date,
                    'start_time' => $data['startTime'] ?? null,
                    'guests' => $data['guests'] ?? null,
                    'location' => $data['location'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'client_name' => $data['fullName'],
                    'client_phone' => $data['phone'],
                    'client_email' => ($data['email'] ?? null) ?: null,
                    'client_id' => $this->clients->ensureForContact($data),
                    'idempotency_key' => $key,
                ]);
                $this->requests->recordEvent('reservation', $reservation->id, null, 'nueva', 'Solicitud web'.($voucher ? " · canje de vale {$voucher}" : '').($referral ? " · recomendado por {$referral}" : ''));

                return ['code' => $reservation->code, 'status' => $reservation->status, 'duplicate' => false];
            });
        } catch (UniqueConstraintViolationException $e) {
            $existing = $key ? ReservationRequest::query()->where('idempotency_key', $key)->first() : null;
            if (! $existing) {
                throw $e;
            }

            return ['code' => $existing->code, 'status' => $existing->status, 'duplicate' => true];
        }
    }

    /**
     * Código Cliente AK de quien lo recomendó: debe existir y no ser el del
     * propio cliente (mismo WhatsApp). Devuelve el código normalizado o null.
     *
     * @throws RequestRejected
     */
    private function referral(array $data): ?string
    {
        $code = strtoupper(trim((string) ($data['referralCode'] ?? '')));
        if ($code === '') {
            return null;
        }
        $referrer = $this->clients->findByCode($code);
        if (! $referrer) {
            throw new RequestRejected('VALIDATION_ERROR', 422, 'Revisa los datos marcados.', ['referralCode' => 'No encontramos ese código Cliente AK. Revísalo con quien te recomendó.']);
        }
        if (\App\Domain\Clients::phoneKey((string) $referrer->phone) === \App\Domain\Clients::phoneKey((string) $data['phone'])) {
            throw new RequestRejected('VALIDATION_ERROR', 422, 'Revisa los datos marcados.', ['referralCode' => 'Ese es tu propio código: compártelo con quien quieras recomendar.']);
        }

        return $code;
    }

    /**
     * "Consulta tu reserva" (la reserva ya la encontró ClientPortalService con
     * código + WhatsApp). Devuelve solo estado, fecha, servicio y paquete:
     * nada de nombre, teléfono, lugar ni notas (SPEC cap. 15.3).
     *
     * @return array<string, mixed>
     */
    public function publicStatus(ReservationRequest $reservation): array
    {
        return [
            'code' => $reservation->code,
            'status' => $reservation->status,
            'statusLabel' => RequestStatus::RESERVATION_LABELS[$reservation->status] ?? $reservation->status,
            'eventDate' => substr((string) $reservation->event_date, 0, 10),
            'serviceName' => $reservation->service_name,
            'packageName' => $reservation->package_name,
            'updatedAt' => $reservation->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Cambia el estado de una reserva si la transición está permitida.
     *
     * @throws RequestRejected
     */
    public function changeStatus(ReservationRequest $reservation, string $to, User $user, ?string $note): void
    {
        DB::transaction(function () use ($reservation, $to, $user, $note) {
            $current = ReservationRequest::query()->lockForUpdate()->findOrFail($reservation->id);
            $from = $current->status;
            if (! RequestStatus::canChangeReservation($from, $to)) {
                throw new RequestRejected('INVALID_TRANSITION', 409, 'No se puede pasar de «'.RequestStatus::label($from).'» a «'.RequestStatus::label($to).'».');
            }
            $current->update(['status' => $to]);
            $this->requests->recordEvent('reservation', $current->id, $from, $to, $note, $user->id);
        });
    }
}
