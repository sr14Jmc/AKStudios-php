<?php

/**
 * Trabajo del portafolio público (con autorización del cliente): portada,
 * historia y galería de fotos en su página /portafolio/<slug>.
 */

namespace App\Models;

use App\Services\PortfolioService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    /** Todo trabajo nuevo recibe su dirección (/portafolio/<slug>) a partir del título. */
    protected static function booted(): void
    {
        static::creating(function (PortfolioItem $item): void {
            if (! $item->slug) {
                $item->slug = app(PortfolioService::class)->slugFor((string) $item->title);
            }
        });
    }

    /** Fotos de su galería, en orden. */
    public function photos(): HasMany
    {
        return $this->hasMany(PortfolioPhoto::class, 'portfolio_item_id')->orderBy('sort_order')->orderBy('created_at');
    }

    /**
     * Portada: la foto elegida o, si no hay, la primera de su galería.
     * $thumb: para tarjetas, la versión de 800 px de esa primera foto.
     */
    public function coverUrl(bool $thumb = false): ?string
    {
        if ($this->image) {
            return $this->image;
        }
        $first = $this->relationLoaded('photos') ? $this->photos->first() : $this->photos()->first();

        return $thumb ? $first?->thumbUrl() : $first?->url();
    }
}
