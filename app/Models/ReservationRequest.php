<?php

/** Reserva: fecha del evento, cliente y precio acordado congelado (`pricing`). */

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReservationRequest extends Model
{
    use HasUuids;

    protected $table = 'reservation_requests';

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pricing' => 'array',
            'guests' => 'integer',
            'delivery_published_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class, 'quote_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PaymentMovement::class, 'reservation_id');
    }

    public function contract(): HasOne
    {
        return $this->hasOne(Contract::class, 'reservation_id');
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class, 'reservation_id');
    }
}
