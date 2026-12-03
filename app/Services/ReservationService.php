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
 * En el panel: cambio de estado con historial y la contratación directa
 * (reserva + precio + adelanto en un paso, sin cotización).
 *
 * Traslado de `createReservationRequest`, `lookupReservation` y
 * `changeReservationStatus` de `reservations.service.ts`.
 */

namespace App\Services;

use App\Domain\Money;
use App\Domain\RequestStatus;
use App\Domain\Vouchers;
use App\Exceptions\RequestRejected;
use App\Models\Category;
use App\Models\Client;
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
        private PaymentService $payments,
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
        $referral = $this->clients->referrerCode($data['referralCode'] ?? null, (string) $data['phone']);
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
     * Contratación directa desde el panel: crea la ficha del cliente si es
     * nuevo, la reserva con su precio acordado y, si hubo adelanto, su pago;
     * todo en una sola operación (si algo falla, no queda nada a medias).
     *
     * - El precio lo escribe el equipo (es lo que se pactó con el cliente).
     * - El adelanto esperado es lo que pagó; si aún no pagó, el % del paquete
     *   (o 50 %).
     * - La fecha respeta los cupos del calendario, salvo que el equipo marque
     *   "registrar igual" (p. ej. un contrato de un evento ya realizado).
     *
     * @param  array<string, mixed>  $data  datos validados (DirectReservationForm)
     *
     * @throws RequestRejected
     */
    public function createDirect(array $data, User $user): ReservationRequest
    {
        $key = $data['idempotencyKey'] ?? null;
        if ($key && ($existing = ReservationRequest::query()->where('idempotency_key', $key)->first())) {
            return $existing; // mismo envío repetido (doble clic)
        }
        $service = Category::query()->find($data['serviceId']);
        if (! $service) {
            throw new RequestRejected('VALIDATION_ERROR', 422, 'Revisa los datos marcados.', ['serviceId' => 'Servicio no válido']);
        }
        // El equipo también puede registrar paquetes ocultos en la web.
        $package = $data['packageId'] ? Package::query()->whereKey($data['packageId'])->where('category_id', $service->id)->first() : null;
        if ($data['packageId'] && ! $package) {
            throw new RequestRejected('VALIDATION_ERROR', 422, 'Revisa los datos marcados.', ['packageId' => 'Ese paquete no es de este servicio']);
        }
        $total = $data['totalCents'];
        $paid = $data['depositCents'];
        if ($paid > $total) {
            throw new RequestRejected('VALIDATION_ERROR', 422, 'El adelanto no puede ser mayor que el precio acordado.', ['deposit' => 'Mayor que el precio acordado']);
        }
        $percent = $paid > 0 ? (int) round($paid * 100 / $total) : ($package?->deposit_percent ?? 50);
        $deposit = $paid > 0 ? $paid : Money::of($total)->percentOf($percent)->cents;
        $date = $data['eventDate'];
        $override = (bool) $data['overrideAvailability'];

        return DB::transaction(function () use ($data, $user, $service, $package, $total, $paid, $percent, $deposit, $date, $override, $key) {
            $this->requests->lockDay($date);
            if (! $override) {
                $this->availability->assertDateForStaff($date);
            }
            $contact = $this->directContact($data);
            $today = $this->availability->today();
            $packageName = $package?->name ?? $data['detail'];
            $reservation = ReservationRequest::query()->create([
                'code' => RequestStatus::reservationCode($today, $this->requests->nextSequence("RES-{$today}")),
                'status' => $data['status'],
                'service_id' => $service->id,
                'service_name' => $service->name,
                'package_id' => $package?->id,
                'package_name' => $packageName,
                'event_date' => $date,
                'start_time' => $data['startTime'],
                'location' => $data['location'],
                'notes' => $data['notes'],
                'client_name' => $contact['fullName'],
                'client_phone' => $contact['phone'],
                'client_email' => $contact['email'],
                'client_id' => $contact['clientId'],
                'idempotency_key' => $key,
                'pricing' => [
                    'packageName' => $packageName,
                    'basePriceCents' => $total,
                    'extras' => [],
                    'discountCents' => 0,
                    'surchargeCents' => 0,
                    'totalCents' => $total,
                    'depositPercent' => $percent,
                    'depositCents' => $deposit,
                    'note' => $package && $data['detail'] ? $data['detail'] : null,
                ],
            ]);
            $this->requests->recordEvent('reservation', $reservation->id, null, $data['status'],
                'Contratación registrada en el panel. Precio acordado: '.Money::of($total)->format().'.'.($override ? ' Fecha registrada sin revisar cupos.' : ''), $user->id);

            if ($paid > 0) {
                $this->payments->create($reservation, [
                    'kind' => 'pago',
                    'amountCents' => $paid,
                    'paidOn' => $data['paidOn'],
                    'method' => $data['method'],
                    'operationNumber' => $data['operationNumber'],
                    'note' => $paid >= $total ? 'Pago total' : 'Adelanto',
                    'idempotencyKey' => null,
                ], $user);
            }

            return $reservation;
        });
    }

    /**
     * Contacto de una contratación directa: el de la ficha elegida o el
     * escrito (reutiliza la ficha si ese WhatsApp ya existe).
     *
     * @return array{clientId: string, fullName: string, phone: string, email: ?string}
     *
     * @throws RequestRejected
     */
    private function directContact(array $data): array
    {
        if ($data['clientId']) {
            $client = Client::query()->find($data['clientId']);
            if (! $client) {
                throw new RequestRejected('NOT_FOUND', 404, 'El cliente ya no existe.', ['clientId' => 'Elige otro cliente']);
            }

            return ['clientId' => $client->id, 'fullName' => $client->full_name, 'phone' => $client->phone, 'email' => $client->email];
        }
        $contact = ['fullName' => $data['fullName'], 'phone' => $data['phone'], 'email' => $data['email']];

        return $contact + ['clientId' => $this->clients->ensureForContact($contact)];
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
