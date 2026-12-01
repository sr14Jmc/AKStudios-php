<?php

/**
 * Publicación de Actualidad AK: artículo con portada, contenido, video,
 * galería, "Me gusta" y comentarios. `published_at` null = borrador; fecha
 * futura = programada (aparece sola al llegar). Ver App\Domain\News.
 */

namespace App\Models;

use App\Domain\News;
use App\Services\NewsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Post extends Model
{
    use HasUuids;

    protected $table = 'posts';

    /** Todo se asigna desde los servicios, que validan antes. */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'featured' => 'boolean',
            'allow_comments' => 'boolean',
            'published_at' => 'datetime',
            'views_count' => 'integer',
            'likes_count' => 'integer',
            'comments_count' => 'integer',
        ];
    }

    /** Toda publicación nueva recibe su dirección (/actualidad/<slug>) a partir del título. */
    protected static function booted(): void
    {
        static::creating(function (Post $post): void {
            if (! $post->slug) {
                $post->slug = app(NewsService::class)->slugFor((string) $post->title);
            }
        });
    }

    /** Solo las publicadas (fecha de publicación ya cumplida). */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function photos(): HasMany
    {
        return $this->hasMany(PostPhoto::class, 'post_id')->orderBy('sort_order')->orderBy('created_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(PostComment::class, 'post_id');
    }

    /** Servicio del botón "Reservar" (opcional). */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'service_id');
    }

    /** Borrador, programada o publicada. */
    public function status(): string
    {
        return News::status($this->published_at?->format('Y-m-d H:i:s'), now()->format('Y-m-d H:i:s'));
    }

    public function isPublished(): bool
    {
        return $this->status() === 'publicada';
    }

    /** Nombre de la categoría. */
    public function categoryLabel(): string
    {
        return News::categoryLabel($this->category);
    }

    /**
     * Portada: la elegida o, si no hay, la primera foto de la galería.
     * $thumb: para tarjetas, la versión de 800 px de esa primera foto.
     */
    public function coverUrl(bool $thumb = false): ?string
    {
        $first = $this->photos->first();

        return $this->cover ?: ($thumb ? $first?->thumbUrl() : $first?->url());
    }

    /** Resumen para tarjetas y buscadores. */
    public function summary(int $max = 180): string
    {
        return News::excerpt($this->excerpt, (string) $this->body, $max);
    }

    public function readingMinutes(): int
    {
        return News::readingMinutes((string) $this->body);
    }

    /** Reproductor del video (YouTube o Vimeo), si tiene. */
    public function video(): ?array
    {
        return News::videoEmbed($this->video_url);
    }

    /** Dirección pública. */
    public function url(): string
    {
        return route('news.show', $this->slug);
    }
}
