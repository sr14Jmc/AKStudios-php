<?php

/** Servicio de la web ("bodas", "quinceanos"…); el id es legible. */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $table = 'categories';

    protected $primaryKey = 'id';

    protected $keyType = 'string';

    public $incrementing = false;

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class, 'category_id');
    }
}
