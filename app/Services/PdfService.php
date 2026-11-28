<?php

/**
 * Genera PDF en el servidor con dompdf a partir de vistas Blade
 * (resources/views/pdf). Las tipografías (Inter y Playfair Display, licencia
 * OFL) y los logos viven en resources/pdf, así el documento se ve igual en
 * cualquier servidor y sin internet. dompdf no puede leer nada fuera de esa
 * carpeta ni de internet.
 *
 * Equivale a `documents.service.tsx` + @react-pdf de la versión React.
 */

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PdfService
{
    /**
     * Dibuja una vista como PDF y devuelve el archivo.
     *
     * @param  array<string, mixed>  $data
     * @param  string  $paper  "A4", "A5"…
     * @param  string  $orientation  "portrait" o "landscape"
     * @param  array{text: string, right: float, bottom: float, size: float}|null  $pageFooter
     *         texto alineado a la derecha en el pie de cada hoja, con {PAGE_NUM} y {PAGE_COUNT}
     */
    public function render(string $view, array $data, string $paper = 'A4', string $orientation = 'portrait', ?array $pageFooter = null): string
    {
        $cache = storage_path('fonts');
        if (! is_dir($cache)) {
            mkdir($cache, 0775, true);
        }
        $options = new Options;
        $options->setChroot([resource_path('pdf')]);
        $options->setFontDir($cache);
        $options->setFontCache($cache);
        $options->setIsRemoteEnabled(false);
        $options->setDefaultFont('Inter');
        $options->setIsFontSubsettingEnabled(true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(view($view, $data)->render(), 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        if ($pageFooter) {
            // Se dibuja al final porque recién ahí se conoce el total de hojas.
            $canvas = $dompdf->getCanvas();
            $font = $dompdf->getFontMetrics()->getFont('Inter');
            $sample = str_replace(['{PAGE_NUM}', '{PAGE_COUNT}'], '88', $pageFooter['text']);
            $width = $dompdf->getFontMetrics()->getTextWidth($sample, $font, $pageFooter['size']);
            $canvas->page_text($canvas->get_width() - $pageFooter['right'] - $width, $canvas->get_height() - $pageFooter['bottom'],
                $pageFooter['text'], $font, $pageFooter['size'], [0.43, 0.42, 0.39]);
        }

        return (string) $dompdf->output();
    }

    /** Respuesta HTTP que abre el PDF en el navegador (se puede descargar). */
    public static function response(string $pdf, string $fileName): Response
    {
        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$fileName.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Ruta de un archivo de resources/pdf con barras normales (dompdf en Windows y Linux). */
    public static function asset(string $path): string
    {
        return str_replace('\\', '/', resource_path('pdf/'.$path));
    }

    /** Texto apto para un nombre de archivo: sin tildes ni signos ("Rosa Huamán" → "Rosa-Huaman"). */
    public static function fileSafe(string $text, int $words = 2): string
    {
        $words = array_slice(array_filter(explode(' ', preg_replace('/[^A-Za-z0-9 ]/', '', Str::ascii($text)))), 0, $words);

        return implode('-', $words);
    }

    /**
     * Dibujo de aros con hojas de diafragma (como la portada de los
     * catálogos), en SVG listo para <img src="…">. Medidas en puntos de una
     * hoja A4 horizontal.
     */
    public static function aperture(float $cx, float $cy, float $scale = 1.0): string
    {
        $outer = 245 * $scale;
        $blade = 150 * $scale;
        $inner = 48 * $scale;
        $reach = sqrt($blade * $blade - $inner * $inner);
        $ring = '#4A3F27';
        $faint = '#2C2D2B';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="842" height="595" viewBox="0 0 842 595">';
        foreach ([$outer + 50 * $scale, $outer + 22 * $scale] as $r) {
            $svg .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" stroke="%s" stroke-width="0.6" fill="none"/>', $cx, $cy, $r, $faint);
        }
        $svg .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" stroke="%s" stroke-width="1" fill="none"/>', $cx, $cy, $outer, $ring);
        $svg .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" stroke="%s" stroke-width="2.2" fill="none"/>', $cx, $cy, $blade, $ring);
        $svg .= sprintf('<circle cx="%.1f" cy="%.1f" r="%.1f" stroke="%s" stroke-width="1.6" fill="none"/>', $cx, $cy, $inner, $ring);
        for ($k = 0; $k < 6; $k++) {
            $a = $k * M_PI / 3 + 0.35;
            $tx = $cx + $inner * cos($a);
            $ty = $cy + $inner * sin($a);
            $svg .= sprintf('<line x1="%.1f" y1="%.1f" x2="%.1f" y2="%.1f" stroke="%s" stroke-width="1.6"/>', $tx, $ty, $tx - $reach * sin($a), $ty + $reach * cos($a), $ring);
        }

        return 'data:image/svg+xml;base64,'.base64_encode($svg.'</svg>');
    }
}
