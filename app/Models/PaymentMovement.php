<?php

/** Pago o reembolso. Nunca se borra: se anula con motivo (auditoría). */

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentMovement extends Model
{
    use HasUuids;

    protected $table = 'payment_movements';

    public const UPDATED_AT = null;

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'voided_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(ReservationRequest::class, 'reservation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
