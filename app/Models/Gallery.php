<?php

/**
 * Galería privada de un cliente (de una reserva o creada sin reserva):
 * enlace secreto + clave de 6 dígitos (SPEC cap. 16-18).
 */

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

    /** Reserva de origen (opcional: hay galerías para clientes sin reserva). */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(ReservationRequest::class, 'reservation_id');
    }

    /** Ficha del cliente. */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /** Nombre del cliente: el de la reserva o, si no hay, el de su ficha. */
    public function clientName(): string
    {
        return (string) ($this->reservation?->client_name ?? $this->client?->full_name ?? '');
    }

    /** WhatsApp del cliente: el de la reserva o el de su ficha. */
    public function clientPhone(): string
    {
        return (string) ($this->reservation?->client_phone ?? $this->client?->phone ?? '');
    }

    /** Primer nombre, para los saludos. */
    public function clientFirstName(): string
    {
        return explode(' ', trim($this->clientName()))[0];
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
