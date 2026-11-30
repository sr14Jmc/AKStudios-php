<?php

/** Galería privada de una reserva: enlace secreto + clave de 6 dígitos (SPEC cap. 16-18). */

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Gallery extends Model
{
    use HasUuids;

    protected $table = 'galleries';

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /**
     * Cantidades calculadas (no es columna): fotos de prueba, finales y
     * elegidas. Las llena GalleryService::withCounts.
     *
     * @var array{prueba: int, final: int, picked: int}|null
     */
    public ?array $counts = null;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'selection_limit' => 'integer',
            'submitted_at' => 'datetime',
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(ReservationRequest::class, 'reservation_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(GalleryPhoto::class, 'gallery_id');
    }

    public function picks(): HasMany
    {
        return $this->hasMany(GalleryPick::class, 'gallery_id');
    }
}
