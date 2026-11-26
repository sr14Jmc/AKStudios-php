<?php

/** Ficha de cliente (SPEC cap. 9): una persona, varias cotizaciones y reservas. */

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasUuids;

    protected $table = 'clients';

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
        ];
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(QuoteRequest::class, 'client_id');
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(ReservationRequest::class, 'client_id');
    }
}
