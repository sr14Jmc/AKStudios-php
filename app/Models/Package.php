<?php

/** Paquete comercial: precio en céntimos, duración, entrega, entregables y % de adelanto. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Package extends Model
{
    protected $table = 'packages';

    protected $primaryKey = 'id';

    protected $keyType = 'string';

    public $incrementing = false;

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'regular_price_cents' => 'integer',
            'deliverables' => 'array',
            'deposit_percent' => 'integer',
            'active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
