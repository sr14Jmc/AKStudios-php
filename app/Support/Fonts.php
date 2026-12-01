<?php

/**
 * Precarga de las tipografías de la portada (Inter y Playfair Display, solo
 * el juego latino). Sin esto el navegador las descubre recién al leer el CSS
 * y el título principal aparece tarde o "salta" al cambiar de letra.
 * Las rutas salen del manifiesto de Vite (los nombres llevan un código que
 * cambia en cada compilación).
 */

namespace App\Support;

final class Fonts
{
    /** Archivos a precargar (final del nombre original en node_modules). */
    private const CRITICAL = [
        'inter-latin-wght-normal.woff2',
        'playfair-display-latin-700-normal.woff2',
    ];

    /** @var list<string>|null */
    private static ?array $urls = null;

    /**
     * URLs públicas de las fuentes a precargar (vacío si aún no se compiló).
     *
     * @return list<string>
     */
    public static function preloads(): array
    {
        if (self::$urls !== null) {
            return self::$urls;
        }
        $manifest = public_path('build/manifest.json');
        $entries = is_file($manifest) ? json_decode((string) file_get_contents($manifest), true) : null;
        $urls = [];
        foreach (is_array($entries) ? $entries : [] as $key => $entry) {
            foreach (self::CRITICAL as $name) {
                if (str_ends_with((string) $key, '/'.$name) && isset($entry['file'])) {
                    $urls[] = asset('build/'.$entry['file']);
                }
            }
        }

        return self::$urls = $urls;
    }
}
