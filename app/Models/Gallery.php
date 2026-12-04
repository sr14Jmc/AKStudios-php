<?php

/**
 * Galería privada de un cliente (de una reserva o creada sin reserva):
 * enlace secreto + clave de 6 dígitos (SPEC cap. 16-18).
 */

namespace App\Models;

use App\Domain\Galleries;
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
            'photos_purged_at' => 'datetime',
            'selection_deadline' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    /** ¿Las fotos de prueba se ven en un enlace externo (y el cliente escribe sus números)? */
    public function isExternal(): bool
    {
        return trim((string) $this->external_url) !== '';
    }

    /**
     * Fotos que el cliente escribió (galería con enlace externo).
     *
     * @return list<string>
     */
    public function writtenSelection(): array
    {
        return Galleries::parseSelection($this->selection_text);
    }

    /**
     * Fecha en que se borrarán (o se borraron) las fotos que no se eligieron:
     * al enviar la selección se borran en el acto; una galería cerrada sin
     * selección espera PROOF_KEEP_DAYS días por si se reactiva.
     */
    public function proofsPurgeDate(): ?\DateTimeInterface
    {
        if ($this->photos_purged_at) {
            return $this->photos_purged_at;
        }
        if ($this->status !== 'cerrada') {
            return null;
        }

        return ($this->expired_at ?? $this->updated_at)?->copy()->addDays(Galleries::PROOF_KEEP_DAYS);
    }

    /** ¿Está abierta pero ya pasó su plazo para elegir (aún sin cerrarse)? */
    public function selectionOverdue(): bool
    {
        return $this->status === 'abierta' && $this->selection_deadline !== null && $this->selection_deadline->lessThanOrEqualTo(now());
    }

    /** ¿Se puede dar más plazo? (abierta, o cerrada por plazo vencido con sus fotos aún en el servidor). */
    public function canExtend(): bool
    {
        return $this->status === 'abierta'
            || ($this->status === 'cerrada' && $this->expired_at !== null && $this->photos_purged_at === null);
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
