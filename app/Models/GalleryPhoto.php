<?php

/** Foto de una galería: de prueba (con marca de agua) o final. */

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryPhoto extends Model
{
    use HasUuids;

    protected $table = 'gallery_photos';

    public const UPDATED_AT = null;

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** true si el cliente la eligió (calculado por GalleryService::photos, no es columna). */
    public bool $picked = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'size_bytes' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function gallery(): BelongsTo
    {
        return $this->belongsTo(Gallery::class, 'gallery_id');
    }
}
