<?php

/**
 * Galerías públicas del portafolio: cada trabajo tiene su página
 * /portafolio/<slug> con su historia y sus fotos.
 *
 * Cada foto se guarda en dos tamaños para que la página sea liviana:
 * - grande: 1920 px, WebP calidad 78 (solo se descarga al abrir el visor);
 * - miniatura: 800 px, WebP calidad 72 (la que se ve en la cuadrícula).
 * Ambas sin datos ocultos (EXIF/GPS) y giradas según la cámara.
 * Archivos en public/uploads/portfolio/<trabajo>/<foto>.webp y <foto>-sm.webp.
 */

namespace App\Services;

use App\Exceptions\RequestRejected;
use App\Models\PortfolioItem;
use App\Models\PortfolioPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PortfolioService
{
    public const FULL_SIDE = 1920;

    public const FULL_QUALITY = 78;

    public const THUMB_SIDE = 800;

    public const THUMB_QUALITY = 72;

    public const MAX_UPLOAD_MB = 40;

    public const PUBLIC_DIR = 'uploads/portfolio';

    /** Dirección web de una foto (o de su miniatura). */
    public static function url(string $itemId, string $photoId, bool $thumb = false): string
    {
        return '/'.self::PUBLIC_DIR.'/'.$itemId.'/'.$photoId.($thumb ? '-sm' : '').'.webp';
    }

    /** Carpeta de un trabajo. */
    public function dir(string $itemId): string
    {
        $base = config('ak.portfolio_dir') ?: public_path(str_replace('/', DIRECTORY_SEPARATOR, self::PUBLIC_DIR));

        return $base.DIRECTORY_SEPARATOR.$itemId;
    }

    /** Slug libre para un título ("Pre boda en el mirador" → "pre-boda-en-el-mirador"). */
    public function slugFor(string $title, ?string $ignoreId = null): string
    {
        $base = substr(Str::slug(Str::ascii($title)) ?: 'trabajo', 0, 100);
        for ($i = 1; ; $i++) {
            $slug = $i === 1 ? $base : "{$base}-{$i}";
            $taken = PortfolioItem::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists();
            if (! $taken) {
                return $slug;
            }
        }
    }

    /**
     * Sube una foto a la galería del trabajo (al final).
     *
     * @throws RequestRejected
     */
    public function upload(PortfolioItem $item, UploadedFile $file): PortfolioPhoto
    {
        if ($file->getSize() > self::MAX_UPLOAD_MB * 1024 * 1024) {
            throw new RequestRejected('FILE_TOO_LARGE', 413, 'La foto pesa más de '.self::MAX_UPLOAD_MB.' MB.');
        }

        return $this->store($item, (string) file_get_contents($file->getRealPath()), $file->getClientOriginalName());
    }

    /**
     * Guarda una foto (bytes de cualquier formato admitido) en la galería.
     *
     * @throws RequestRejected
     */
    public function store(PortfolioItem $item, string $bytes, string $originalName): PortfolioPhoto
    {
        $full = MediaService::toWebp($bytes, self::FULL_SIDE, self::FULL_QUALITY);
        $thumb = MediaService::toWebp($bytes, self::THUMB_SIDE, self::THUMB_QUALITY);
        $id = (string) Str::uuid();
        $dir = $this->dir($item->id);
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($dir.DIRECTORY_SEPARATOR.$id.'.webp', $full['data']);
        file_put_contents($dir.DIRECTORY_SEPARATOR.$id.'-sm.webp', $thumb['data']);

        try {
            return PortfolioPhoto::query()->create([
                'id' => $id,
                'portfolio_item_id' => $item->id,
                'original_name' => mb_substr($originalName, 0, 200) ?: 'foto',
                'width' => $full['width'],
                'height' => $full['height'],
                'size_bytes' => strlen($full['data']),
                'sort_order' => ((int) PortfolioPhoto::query()->where('portfolio_item_id', $item->id)->max('sort_order')) + 1,
            ]);
        } catch (\Throwable $e) {
            $this->unlinkFiles($item->id, $id);
            throw $e;
        }
    }

    /** Mueve una foto un lugar antes (-1) o después (+1). */
    public function move(PortfolioPhoto $photo, int $direction): void
    {
        DB::transaction(function () use ($photo, $direction) {
            $photos = PortfolioPhoto::query()->where('portfolio_item_id', $photo->portfolio_item_id)
                ->orderBy('sort_order')->orderBy('created_at')->lockForUpdate()->get()->values();
            $from = $photos->search(fn ($p) => $p->id === $photo->id);
            $to = $from + $direction;
            if ($from === false || $to < 0 || $to >= $photos->count()) {
                return;
            }
            $ordered = $photos->all();
            [$ordered[$from], $ordered[$to]] = [$ordered[$to], $ordered[$from]];
            foreach ($ordered as $i => $p) {
                $p->update(['sort_order' => $i + 1]);
            }
        });
    }

    /** Quita una foto de la galería (y sus archivos). */
    public function deletePhoto(PortfolioPhoto $photo): void
    {
        $photo->delete();
        $this->unlinkFiles($photo->portfolio_item_id, $photo->id);
    }

    /** Elimina un trabajo con su galería. */
    public function deleteItem(PortfolioItem $item): void
    {
        $dir = $this->dir($item->id);
        $item->delete();
        foreach (glob($dir.DIRECTORY_SEPARATOR.'*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    }

    /**
     * Trabajo visible por su slug, con sus fotos.
     */
    public function published(string $slug): ?PortfolioItem
    {
        return PortfolioItem::query()->with('photos')->where('slug', $slug)->where('active', true)->first();
    }

    /**
     * Otros trabajos visibles para "Más historias" (primero los del mismo tipo).
     *
     * @return Collection<int, PortfolioItem>
     */
    public function related(PortfolioItem $item, int $limit = 3): Collection
    {
        return PortfolioItem::query()->with('photos')->where('active', true)->whereKeyNot($item->id)
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$item->category])
            ->orderBy('sort_order')->limit($limit)->get();
    }

    private function unlinkFiles(string $itemId, string $photoId): void
    {
        $dir = $this->dir($itemId);
        @unlink($dir.DIRECTORY_SEPARATOR.$photoId.'.webp');
        @unlink($dir.DIRECTORY_SEPARATOR.$photoId.'-sm.webp');
        @unlink($dir.DIRECTORY_SEPARATOR.$photoId.'-og.jpg');
    }
}
