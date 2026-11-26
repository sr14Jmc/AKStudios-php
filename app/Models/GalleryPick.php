<?php

/** Foto que eligió el cliente (una fila por foto marcada). */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryPick extends Model
{
    protected $table = 'gallery_picks';

    protected $primaryKey = null;

    public $incrementing = false;

    public const UPDATED_AT = null;

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
        ];
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(GalleryPhoto::class, 'photo_id');
    }
}
