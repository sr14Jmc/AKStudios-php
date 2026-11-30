<?php

/** Foto de la galería pública de un trabajo del portafolio (miniatura + grande). */

namespace App\Models;

use App\Services\PortfolioService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PortfolioPhoto extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'portfolio_photos';

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['width' => 'integer', 'height' => 'integer', 'size_bytes' => 'integer', 'sort_order' => 'integer'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PortfolioItem::class, 'portfolio_item_id');
    }

    /** Dirección web de la foto grande (visor). */
    public function url(): string
    {
        return PortfolioService::url($this->portfolio_item_id, $this->id);
    }

    /** Dirección web de la miniatura (cuadrícula). */
    public function thumbUrl(): string
    {
        return PortfolioService::url($this->portfolio_item_id, $this->id, true);
    }
}
