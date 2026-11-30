<?php

/** Vale del estudio que el cliente canjea al reservar (código, usos, vencimiento). */

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Voucher extends Model
{
    use HasUuids;

    protected $table = 'vouchers';

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** Usos ya hechos (no es columna): reservas no canceladas con este código. Lo llena VoucherService. */
    public ?int $used = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'max_uses' => 'integer',
            'active' => 'boolean',
        ];
    }

    /** Servicio al que se limita (null = cualquiera). */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'service_id');
    }
}
