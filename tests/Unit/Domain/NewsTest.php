<?php

/**
 * Reglas de Actualidad AK: estado por fecha, video de YouTube/Vimeo,
 * tiempo de lectura, resumen automático y revisión de comentarios.
 */

namespace Tests\Unit\Domain;

use App\Domain\News;
use PHPUnit\Framework\TestCase;

class NewsTest extends TestCase
{
    public function test_estado_segun_la_fecha_de_publicacion(): void
    {
        $now = '2026-12-01 10:00:00';
        $this->assertSame('borrador', News::status(null, $now));
        $this->assertSame('borrador', News::status('', $now));
        $this->assertSame('programada', News::status('2026-12-01 10:00:01', $now));
        $this->assertSame('publicada', News::status('2026-12-01 10:00:00', $now));
        $this->assertSame('publicada', News::status('2026-11-01 08:00:00', $now));
    }

    public function test_video_de_youtube_y_vimeo(): void
    {
        $id = 'dQw4w9WgXcQ';
        foreach ([
            "https://www.youtube.com/watch?v={$id}&t=30s",
            "https://youtu.be/{$id}?si=abc",
            "https://m.youtube.com/watch?v={$id}",
            "https://www.youtube.com/shorts/{$id}",
            "https://youtube.com/embed/{$id}",
            "https://www.youtube.com/live/{$id}",
        ] as $url) {
            $v = News::videoEmbed($url);
            $this->assertSame('youtube', $v['provider'] ?? null, $url);
            $this->assertSame("https://www.youtube-nocookie.com/embed/{$id}?rel=0", $v['embed']);
        }
        $vimeo = News::videoEmbed('https://vimeo.com/76979871');
        $this->assertSame(['vimeo', 'https://player.vimeo.com/video/76979871?dnt=1'], [$vimeo['provider'], $vimeo['embed']]);
        $this->assertSame('76979871', News::videoEmbed('https://player.vimeo.com/video/76979871')['id']);

        foreach (['', 'hola', 'https://www.youtube.com/watch?v=corto', 'https://evil.com/watch?v=dQw4w9WgXcQ',
            'javascript:alert(1)', 'https://youtube.com.evil.com/watch?v=dQw4w9WgXcQ', 'https://www.tiktok.com/@ak/video/123'] as $bad) {
            $this->assertNull(News::videoEmbed($bad), $bad);
        }
    }

    public function test_lectura_y_resumen(): void
    {
        $html = '<p>'.str_repeat('palabra ', 450).'</p><h2>Fin</h2>';
        $this->assertSame(2, News::readingMinutes($html));
        $this->assertSame(1, News::readingMinutes('<p>Hola</p>'));
        $this->assertSame(1, News::readingMinutes(''));

        $this->assertSame('Uno dos tres', News::plainText('<p>Uno<br>dos</p><p>tres &nbsp;</p>'));
        $this->assertSame('Mi entradilla', News::excerpt(' Mi entradilla ', '<p>Otro texto</p>'));
        $this->assertSame('Texto corto', News::excerpt(null, '<p>Texto <strong>corto</strong></p>'));
        $long = News::excerpt('', '<p>'.str_repeat('fotografía ', 40).'</p>', 50);
        $this->assertLessThanOrEqual(51, mb_strlen($long));
        $this->assertStringEndsWith('fotografía…', $long, 'corta en una palabra');
    }

    public function test_revision_de_comentarios(): void
    {
        $this->assertNull(News::commentProblem('Ana', '¡Qué lindas fotos!'));
        $this->assertSame('Escribe tu nombre', News::commentProblem(' A ', 'Hola, buen trabajo'));
        $this->assertSame('Escribe tu comentario', News::commentProblem('Ana', ' '));
        $this->assertNull(News::commentProblem('Ana', 'Mira https://a.com y https://b.com'));
        $this->assertSame('El comentario tiene demasiados enlaces', News::commentProblem('Ana', 'https://a.com www.b.com http://c.com'));
        $this->assertSame('Historias', News::categoryLabel('historias'));
    }
}
