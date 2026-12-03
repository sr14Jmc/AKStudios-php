<?php

/**
 * Campaña de temporada; se muestra si está publicada y vigente. Cada una
 * tiene su página para compartir en redes (/promociones/<id>/<titulo>).
 */

namespace App\Models;

use App\Domain\CalendarDate;
use App\Domain\Promotions;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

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

    /** Dirección pública para compartir: /promociones/<id>/sesiones-navidenas. */
    public function url(): string
    {
        return route('promotion', ['promotion' => $this->id, 'slug' => Str::slug($this->title) ?: 'promocion']);
    }

    /** ¿Se ve hoy en la web? (publicada y dentro de sus fechas, hora de Lima). */
    public function isLive(?string $today = null): bool
    {
        return Promotions::isActive((string) $this->status, substr((string) $this->starts_on, 0, 10), substr((string) $this->ends_on, 0, 10),
            $today ?? CalendarDate::today(now()));
    }
}
