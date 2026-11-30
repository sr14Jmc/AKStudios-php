<?php

/**
 * Vales del estudio: lista con sus usos, alta y edición, y comprobación al
 * reservar con "Canjear vale". Los usos son las reservas no canceladas que
 * llevan el código; así, cancelar una reserva devuelve el uso.
 */

namespace App\Services;

use App\Domain\Vouchers;
use App\Exceptions\RequestRejected;
use App\Models\ReservationRequest;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Support\Collection;

class VoucherService
{
    /**
     * Todos los vales con sus usos, los más recientes primero.
     *
     * @return Collection<int, Voucher>
     */
    public function list(): Collection
    {
        $vouchers = Voucher::query()->with('service:id,name')->orderByDesc('created_at')->get();
        $used = $this->usedCounts($vouchers->pluck('code')->all());
        $vouchers->each(function (Voucher $v) use ($used): void {
            $v->used = $used[$v->code] ?? 0;
        });

        return $vouchers;
    }

    /** Usos de un vale. */
    public function usedCount(string $code): int
    {
        return $this->usedCounts([$code])[$code] ?? 0;
    }

    /**
     * Reservas que usaron el vale (también las canceladas, para el historial).
     *
     * @return Collection<int, ReservationRequest>
     */
    public function reservations(Voucher $voucher): Collection
    {
        return ReservationRequest::query()->where('voucher_code', $voucher->code)->orderByDesc('created_at')->get();
    }

    /**
     * Crea o edita un vale. El código no se repite.
     *
     * @param  array{code: string, description: string, serviceId: ?string, expiresOn: ?string, maxUses: int, active: bool, notes: ?string}  $input
     *
     * @throws RequestRejected
     */
    public function save(?Voucher $voucher, array $input, User $user): Voucher
    {
        $code = Vouchers::normalize($input['code']);
        $taken = Voucher::query()->where('code', $code)->when($voucher, fn ($q) => $q->whereKeyNot($voucher->id))->exists();
        if ($taken) {
            throw new RequestRejected('VALIDATION_ERROR', 422, 'Revisa los datos marcados.', ['code' => 'Ya existe un vale con ese código']);
        }
        if ($voucher && $voucher->code !== $code && $this->usedCount($voucher->code) > 0) {
            throw new RequestRejected('VALIDATION_ERROR', 422, 'Revisa los datos marcados.', ['code' => 'Este vale ya se usó: su código no se puede cambiar']);
        }
        $data = [
            'code' => $code,
            'description' => $input['description'],
            'service_id' => $input['serviceId'],
            'expires_on' => $input['expiresOn'],
            'max_uses' => $input['maxUses'],
            'active' => $input['active'],
            'notes' => $input['notes'],
        ];
        if ($voucher) {
            $voucher->update($data);

            return $voucher;
        }

        return Voucher::query()->create($data + ['created_by' => $user->id]);
    }

    /**
     * Borra un vale que nunca se usó (si ya se usó, se desactiva).
     *
     * @throws RequestRejected
     */
    public function delete(Voucher $voucher): void
    {
        if ($this->reservations($voucher)->isNotEmpty()) {
            throw new RequestRejected('CONFLICT', 409, 'Este vale ya se usó en una reserva: desactívalo en vez de borrarlo.');
        }
        $voucher->delete();
    }

    /**
     * Comprueba que el vale se pueda canjear para el servicio elegido. Se
     * llama dentro de la transacción de la reserva: bloquea la fila del vale
     * para que dos reservas al mismo tiempo no usen el último cupo.
     *
     * @throws RequestRejected
     */
    public function assertRedeemable(string $code, string $serviceId, string $today): Voucher
    {
        $voucher = Voucher::query()->with('service:id,name')->where('code', Vouchers::normalize($code))->lockForUpdate()->first();
        $problem = Vouchers::problem($voucher ? [
            'active' => $voucher->active,
            'expiresOn' => $voucher->expires_on ? substr((string) $voucher->expires_on, 0, 10) : null,
            'maxUses' => $voucher->max_uses,
            'serviceId' => $voucher->service_id,
            'serviceName' => $voucher->service?->name,
        ] : null, $voucher ? $this->usedCount($voucher->code) : 0, $today, $serviceId);
        if ($problem) {
            throw new RequestRejected('VALIDATION_ERROR', 422, $problem, ['voucherCode' => $problem]);
        }

        return $voucher;
    }

    /** @return array<string, int> código → usos */
    private function usedCounts(array $codes): array
    {
        if (! $codes) {
            return [];
        }

        return ReservationRequest::query()->whereIn('voucher_code', $codes)->where('status', '!=', 'cancelada')
            ->selectRaw('voucher_code, COUNT(*) AS n')->groupBy('voucher_code')->pluck('n', 'voucher_code')
            ->map(fn ($n) => (int) $n)->all();
    }
}
