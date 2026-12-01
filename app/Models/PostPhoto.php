<?php

/** Foto de la galería de una publicación de Actualidad AK (miniatura + grande). */

namespace App\Models;

use App\Services\NewsService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PostPhoto extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'post_photos';

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['width' => 'integer', 'height' => 'integer', 'size_bytes' => 'integer', 'sort_order' => 'integer'];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    /** Dirección web de la foto grande (visor). */
    public function url(): string
    {
        return NewsService::photoUrl($this->post_id, $this->id);
    }

    /** Dirección web de la miniatura (cuadrícula). */
    public function thumbUrl(): string
    {
        return NewsService::photoUrl($this->post_id, $this->id, true);
    }
}
