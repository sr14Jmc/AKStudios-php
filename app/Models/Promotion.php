<?php

/** Campaña de temporada; se muestra si está publicada y vigente. */

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    use HasUuids;

    protected $table = 'promotions';

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'dates_confirmed' => 'boolean',
            'price_cents' => 'integer',
            'regular_price_cents' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
