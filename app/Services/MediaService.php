<?php

/**
 * Biblioteca de fotos (SPEC cap. 39).
 *
 * Al subir una foto:
 * 1. Se comprueba que realmente sea una imagen (se lee su contenido, no se
 *    confía en el nombre ni en el tipo que dice el navegador).
 * 2. Se gira según la orientación de la cámara, se reduce a 1920 px como
 *    máximo y se convierte a WebP calidad 78 (liviana para celulares:
 *    ~40 % menos peso que 2400 px/82 sin diferencia visible en la web).
 * 3. Se eliminan los datos ocultos (EXIF), como la ubicación GPS: GD no los
 *    copia al archivo nuevo.
 * 4. El archivo va a public/uploads/media y sus datos a `media_assets`.
 *
 * Las fotos son para la web: se sirven tal cual desde /uploads/media/…
 * (las galerías privadas de clientes usan otra carpeta, no pública).
 *
 * Traslado de `media.service.ts` (sharp → GD).
 */

namespace App\Services;

use App\Exceptions\RequestRejected;
use App\Models\Category;
use App\Models\MediaAsset;
use App\Models\Package;
use App\Models\PortfolioItem;
use App\Models\Promotion;
use App\Models\Testimonial;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class MediaService
{
    /** Lado mayor máximo de una foto guardada. */
    public const MAX_SIDE = 1920;

    /** Calidad WebP de las fotos de la web (0-100). */
    public const QUALITY = 78;

    /** Peso máximo de una foto subida. */
    public const MAX_UPLOAD_MB = 25;

    /** Carpeta pública (dentro de public/) y ruta web de las fotos. */
    public const PUBLIC_DIR = 'uploads/media';

    /** Ruta web de una foto. */
    public static function url(string $fileName): string
    {
        return '/'.self::PUBLIC_DIR.'/'.$fileName;
    }

    /** Carpeta absoluta donde se guardan (se puede cambiar en pruebas). */
    public function dir(): string
    {
        return config('ak.media_dir') ?: public_path(self::PUBLIC_DIR);
    }

    /**
     * Fotos de la biblioteca, las más recientes primero.
     *
     * @return Collection<int, MediaAsset>
     */
    public function list(): Collection
    {
        return MediaAsset::query()->orderByDesc('created_at')->limit(500)->get();
    }

    /**
     * Procesa y guarda una foto subida desde el panel.
     *
     * @throws RequestRejected si no es una imagen válida o pesa demasiado
     */
    public function upload(UploadedFile $file, string $alt, ?string $userId): MediaAsset
    {
        if ($file->getSize() > self::MAX_UPLOAD_MB * 1024 * 1024) {
            throw new RequestRejected('FILE_TOO_LARGE', 413, 'La foto pesa más de '.self::MAX_UPLOAD_MB.' MB. Redúcela e inténtalo de nuevo.');
        }

        return $this->store((string) file_get_contents($file->getRealPath()), $file->getClientOriginalName(), $alt, $userId);
    }

    /**
     * Comprueba, convierte a WebP sin EXIF, guarda el archivo y lo registra.
     *
     * @throws RequestRejected
     */
    public function store(string $bytes, string $originalName, string $alt, ?string $userId): MediaAsset
    {
        ['data' => $data, 'width' => $width, 'height' => $height] = self::toWebp($bytes, self::MAX_SIDE, self::QUALITY);
        $fileName = Str::uuid().'.webp';
        $dir = $this->dir();
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents($dir.DIRECTORY_SEPARATOR.$fileName, $data);

        try {
            return MediaAsset::query()->create([
                'file_name' => $fileName,
                'original_name' => mb_substr($originalName, 0, 200) ?: 'foto',
                'mime_type' => 'image/webp',
                'size_bytes' => strlen($data),
                'width' => $width,
                'height' => $height,
                'alt' => mb_substr(trim($alt), 0, 200),
                'created_by' => $userId,
            ]);
        } catch (\Throwable $e) {
            // Si no se pudo registrar, no se deja el archivo huérfano.
            @unlink($dir.DIRECTORY_SEPARATOR.$fileName);
            throw $e;
        }
    }

    /**
     * Elimina una foto. Si algún servicio, paquete, promoción, testimonio o
     * trabajo del portafolio la usa, no se borra (para no dejar imágenes
     * rotas en la web).
     *
     * @throws RequestRejected
     */
    public function delete(MediaAsset $asset): void
    {
        $url = self::url($asset->file_name);
        $usedBy = collect()
            ->merge(Category::query()->where('image', $url)->pluck('name'))
            ->merge(Package::query()->where('image', $url)->pluck('name'))
            ->merge(Promotion::query()->where('image', $url)->pluck('title'))
            ->merge(Testimonial::query()->where('image', $url)->pluck('name'))
            ->merge(PortfolioItem::query()->where('image', $url)->pluck('title'));
        if ($usedBy->isNotEmpty()) {
            throw new RequestRejected('CONFLICT', 409, 'Esta foto está en uso ('.$usedBy->take(3)->join(', ').'). Cámbiala allí antes de eliminarla.');
        }
        $asset->delete();
        @unlink($this->dir().DIRECTORY_SEPARATOR.$asset->file_name);
    }

    /**
     * Convierte cualquier imagen admitida a WebP: orientación de la cámara,
     * lado mayor ≤ $maxSide, sin metadatos.
     *
     * @return array{data: string, width: int, height: int, image: GdImage}
     *
     * @throws RequestRejected
     */
    public static function toWebp(string $bytes, int $maxSide, int $quality = 82, bool $keepImage = false): array
    {
        $info = @getimagesizefromstring($bytes);
        $accepted = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF];
        if (defined('IMAGETYPE_AVIF')) {
            $accepted[] = IMAGETYPE_AVIF;
        }
        if (! $info || ! in_array($info[2], $accepted, true)) {
            throw new RequestRejected('UNSUPPORTED_FILE', 415, 'El archivo no es una imagen válida. Usa JPG, PNG, WebP o AVIF.');
        }
        $image = @imagecreatefromstring($bytes);
        if (! $image) {
            throw new RequestRejected('UNSUPPORTED_FILE', 415, 'No se pudo leer la imagen. Prueba con otro archivo.');
        }

        // Orientación EXIF de la cámara (solo JPEG la trae).
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $exif = @exif_read_data('data://image/jpeg;base64,'.base64_encode($bytes));
            $image = match ((int) ($exif['Orientation'] ?? 1)) {
                3 => imagerotate($image, 180, 0),
                6 => imagerotate($image, -90, 0),
                8 => imagerotate($image, 90, 0),
                default => $image,
            };
        }

        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, $maxSide / max($w, $h));
        if ($scale < 1) {
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $resized = imagecreatetruecolor($nw, $nh);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $image = $resized;
            [$w, $h] = [$nw, $nh];
        } elseif (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        ob_start();
        imagewebp($image, null, $quality);
        $data = (string) ob_get_clean();

        return ['data' => $data, 'width' => $w, 'height' => $h] + ($keepImage ? ['image' => $image] : []);
    }
}
