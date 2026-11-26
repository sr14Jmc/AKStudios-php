<?php

/** Adicional del cotizador (con o sin cantidad). */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Extra extends Model
{
    protected $table = 'extras';

    protected $primaryKey = 'id';

    protected $keyType = 'string';

    public $incrementing = false;

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'unit_price_cents' => 'integer',
            'allows_quantity' => 'boolean',
            'active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
