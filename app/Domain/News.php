<?php

/**
 * Actualidad AK (SPEC cap. 23): reglas puras de las publicaciones, sin base
 * de datos ni HTTP.
 *
 * - Categorías editoriales (cap. 23.2) con su nombre en pantalla.
 * - Estado de una publicación: borrador, programada (fecha futura) o
 *   publicada. Programar = publicar con fecha futura: aparece sola al llegar.
 * - Video: un enlace de YouTube o Vimeo se convierte en su reproductor
 *   insertable (solo esos dos sitios, para no insertar páginas ajenas).
 * - Tiempo de lectura y resumen automático a partir del texto.
 * - Comentarios: estados y una revisión mínima antispam.
 */

namespace App\Domain;

final class News
{
    /** Categorías editoriales: clave en la URL (?categoria=) → nombre. */
    public const CATEGORIES = [
        'historias' => 'Historias',
        'consejos' => 'Consejos',
        'tutoriales' => 'Tutoriales',
        'detras-de-camaras' => 'Detrás de cámaras',
        'fotografia' => 'Fotografía',
        'video' => 'Video',
        'inspiracion' => 'Inspiración',
        'novedades' => 'Novedades',
        'equipos' => 'Equipos y técnica',
    ];

    /** Estados que ve el estudio en el panel. */
    public const STATUS_LABELS = [
        'borrador' => 'Borrador',
        'programada' => 'Programada',
        'publicada' => 'Publicada',
    ];

    /** Comentarios: por revisar, publicado u oculto. */
    public const COMMENT_LABELS = [
        'pendiente' => 'Por revisar',
        'aprobado' => 'Publicado',
        'oculto' => 'Oculto',
    ];

    /** Palabras por minuto para el tiempo de lectura. */
    public const WORDS_PER_MINUTE = 200;

    /** Más enlaces que esto en un comentario = casi siempre spam. */
    public const MAX_COMMENT_LINKS = 2;

    /** Nombre de una categoría (o la clave si ya no existe). */
    public static function categoryLabel(?string $key): string
    {
        return self::CATEGORIES[$key] ?? (string) $key;
    }

    /**
     * Estado según la fecha de publicación: sin fecha = borrador; con fecha
     * futura = programada; con fecha pasada o actual = publicada.
     *
     * @param  string|null  $publishedAt  fecha y hora ISO (o null)
     * @param  string  $now  fecha y hora ISO de "ahora"
     */
    public static function status(?string $publishedAt, string $now): string
    {
        if ($publishedAt === null || $publishedAt === '') {
            return 'borrador';
        }

        return strtotime($publishedAt) > strtotime($now) ? 'programada' : 'publicada';
    }

    /**
     * Reproductor insertable de un enlace de YouTube o Vimeo.
     * Admite youtube.com/watch?v=, youtu.be/, /shorts/, /embed/, /live/ y
     * vimeo.com/<número>. Devuelve null si el enlace no es de esos sitios.
     *
     * @return array{provider: string, id: string, embed: string, thumb: ?string}|null
     */
    public static function videoEmbed(?string $url): ?array
    {
        $url = trim((string) $url);
        if ($url === '' || ! preg_match('#^https?://#i', $url)) {
            return null;
        }
        $parts = parse_url($url);
        $host = strtolower(preg_replace('/^(www\.|m\.)/i', '', $parts['host'] ?? ''));
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $query);

        $youtube = null;
        if ($host === 'youtu.be') {
            $youtube = trim($path, '/');
        } elseif (in_array($host, ['youtube.com', 'youtube-nocookie.com', 'music.youtube.com'], true)) {
            if (preg_match('#^/(?:shorts|embed|live)/([^/?]+)#', $path, $m)) {
                $youtube = $m[1];
            } elseif ($path === '/watch') {
                $youtube = is_string($query['v'] ?? null) ? $query['v'] : null;
            }
        }
        if ($youtube !== null && preg_match('/^[A-Za-z0-9_-]{11}$/', $youtube)) {
            return [
                'provider' => 'youtube',
                'id' => $youtube,
                // Versión "sin cookies" de YouTube: no rastrea hasta que se reproduce.
                'embed' => "https://www.youtube-nocookie.com/embed/{$youtube}?rel=0",
                'thumb' => "https://i.ytimg.com/vi/{$youtube}/hqdefault.jpg",
            ];
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true) && preg_match('#/(?:video/)?(\d{6,12})(?:/|$)#', $path, $m)) {
            return [
                'provider' => 'vimeo',
                'id' => $m[1],
                'embed' => "https://player.vimeo.com/video/{$m[1]}?dnt=1",
                'thumb' => null,
            ];
        }

        return null;
    }

    /** Texto plano de un HTML (para contar palabras y resumir). */
    public static function plainText(string $html): string
    {
        // Los bloques y saltos separan palabras antes de quitar las etiquetas.
        $text = preg_replace('#<(br|/p|/div|/h[1-6]|/li|/blockquote|/pre)\b[^>]*>#i', ' ', $html);
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /** Minutos de lectura (mínimo 1). */
    public static function readingMinutes(string $html): int
    {
        $words = preg_match_all('/[\p{L}\p{N}]+/u', self::plainText($html));

        return max(1, (int) round($words / self::WORDS_PER_MINUTE));
    }

    /** Resumen: el extracto escrito, o el inicio del texto cortado en una palabra. */
    public static function excerpt(?string $excerpt, string $html, int $max = 180): string
    {
        $text = trim((string) $excerpt) !== '' ? trim((string) $excerpt) : self::plainText($html);
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space > $max * 0.6 ? mb_substr($cut, 0, $space) : $cut, ' ,.;:-').'…';
    }

    /**
     * Revisión de un comentario antes de guardarlo. Devuelve el problema (para
     * mostrarlo) o null si se puede guardar para revisión del estudio.
     */
    public static function commentProblem(string $name, string $body): ?string
    {
        if (mb_strlen(trim($name)) < 2) {
            return 'Escribe tu nombre';
        }
        if (mb_strlen(trim($body)) < 3) {
            return 'Escribe tu comentario';
        }
        if (preg_match_all('#(https?://|www\.)#i', $body) > self::MAX_COMMENT_LINKS) {
            return 'El comentario tiene demasiados enlaces';
        }

        return null;
    }
}
