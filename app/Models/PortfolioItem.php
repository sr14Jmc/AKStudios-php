<?php

/** Trabajo del portafolio público (con autorización del cliente). */

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PortfolioItem extends Model
{
    use HasUuids;

    protected $table = 'portfolio_items';

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'on_home' => 'boolean',
            'active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
