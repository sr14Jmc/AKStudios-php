<?php

/**
 * Fotos adaptables: para cada foto de la biblioteca (/uploads/media/<id>.webp)
 * existen copias más chicas (<id>-400.webp, -800, -1200; las genera
 * MediaService). Las fotos fijas del portafolio inicial (/images/portafolio)
 * traen las suyas en el repositorio. Con `srcset` el navegador baja solo la que necesita según el
 * tamaño de la pantalla: una tarjeta en el celular pesa ~40 KB en vez de
 * ~300 KB. Si una foto aún no tiene copias (o no es de la biblioteca), se usa
 * la original tal cual: nada se rompe.
 */

namespace App\Support;

use App\Services\MediaService;

final class Img
{
    /**
     * Ancho real de una tarjeta: 3 columnas (computadora), 2 (tablet) o 1 con
     * márgenes (celular). Mientras más exacto, más liviana la copia elegida.
     */
    public const CARD_SIZES = '(min-width: 1280px) 392px, (min-width: 1024px) 31vw, (min-width: 640px) calc(50vw - 2.5rem), calc(100vw - 2rem)';

    /** @var array<string, array<int, int>> anchos disponibles por foto (memoria de la petición) */
    private static array $cache = [];

    /**
     * `srcset` de una foto de la biblioteca ("…-400.webp 400w, …"), o null si
     * no tiene copias.
     */
    public static function srcset(?string $url): ?string
    {
        $widths = self::widths($url);
        if (count($widths) < 2) {
            return null;
        }
        $parts = [];
        foreach ($widths as $width => $variantUrl) {
            $parts[] = "{$variantUrl} {$width}w";
        }

        return implode(', ', $parts);
    }

    /**
     * La copia más chica que mida al menos $width de ancho (o la original),
     * para miniaturas de tamaño fijo.
     */
    public static function src(?string $url, int $width): ?string
    {
        foreach (self::widths($url) as $w => $variantUrl) {
            if ($w >= $width) {
                return $variantUrl;
            }
        }

        return $url;
    }

    /** Olvida lo calculado (pruebas, o tras generar copias nuevas). */
    public static function flush(): void
    {
        self::$cache = [];
    }

    /**
     * Anchos disponibles de una foto → su URL, de menor a mayor (incluye la
     * original). Vacío si no es de la biblioteca.
     *
     * @return array<int, string>
     */
    private static function widths(?string $url): array
    {
        if (! $url) {
            return [];
        }
        if (isset(self::$cache[$url])) {
            return self::$cache[$url];
        }
        [$prefix, $dir] = self::folder($url);
        // Nombre sin "-<ancho>" al final (si ya es una copia, no tiene copias propias).
        if ($prefix === null || ! preg_match('/^([A-Za-z0-9-]+?)\.webp$/', substr($url, strlen($prefix)), $m) || preg_match('/-\d+$/', $m[1])) {
            return self::$cache[$url] = [];
        }
        $widths = [];
        foreach (MediaService::VARIANT_WIDTHS as $w) {
            $name = MediaService::variantName($m[1].'.webp', $w);
            if (is_file($dir.DIRECTORY_SEPARATOR.$name)) {
                $widths[$w] = $prefix.$name;
            }
        }
        if ($widths !== []) {
            $size = @getimagesize($dir.DIRECTORY_SEPARATOR.$m[1].'.webp');
            if ($size && ! isset($widths[$size[0]])) {
                $widths[(int) $size[0]] = $url;
            }
            ksort($widths);
        }

        return self::$cache[$url] = $widths;
    }

    /**
     * Carpeta con copias livianas a la que pertenece una URL: la biblioteca
     * de fotos o las fotos fijas del portafolio inicial.
     *
     * @return array{0: ?string, 1: ?string} [prefijo web, carpeta en disco]
     */
    private static function folder(string $url): array
    {
        $folders = [
            '/'.MediaService::PUBLIC_DIR.'/' => fn () => MediaService::diskDir(),
            '/images/portafolio/' => fn () => public_path('images/portafolio'),
        ];
        foreach ($folders as $prefix => $dir) {
            if (str_starts_with($url, $prefix)) {
                return [$prefix, $dir()];
            }
        }

        return [null, null];
    }
}
