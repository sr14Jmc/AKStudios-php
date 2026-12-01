<?php

/**
 * Limpia el texto con formato que llega del editor del panel (Trix) antes
 * de guardarlo, con HTMLPurifier y una lista cerrada de etiquetas:
 * párrafos, subtítulos, negrita, cursiva, tachado, enlaces, listas, citas y
 * bloques de texto fijo. Todo lo demás (scripts, estilos, iframes, eventos
 * onclick…) se elimina. Así el contenido se puede mostrar tal cual en la web.
 *
 * Además:
 * - los bloques <div> de Trix pasan a <p> y un doble salto de línea parte
 *   el párrafo; el título grande del editor (<h1>) se guarda como <h2>
 *   (en la página, el <h1> es el título del artículo);
 * - los enlaces externos abren en otra pestaña con rel="nofollow noopener";
 * - una dirección escrita sin enlace (https://…) se convierte en enlace.
 */

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

final class RichText
{
    private static ?HTMLPurifier $purifier = null;

    /** HTML seguro a partir de lo que mandó el editor. */
    public static function clean(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }
        $html = preg_replace(['#<div\b[^>]*>#i', '#</div>#i', '#<h1\b[^>]*>#i', '#</h1>#i'], ['<p>', '</p>', '<h2>', '</h2>'], $html);
        // Doble salto dentro de un párrafo = párrafo nuevo.
        $html = preg_replace('#(?:<br\s*/?>\s*){2,}#i', '</p><p>', (string) $html);
        $clean = self::purifier()->purify((string) $html);
        // Saltos sueltos al principio o al final de un párrafo no aportan nada.
        $clean = preg_replace(['#<p>(?:\s|<br\s*/?>)+#i', '#(?:\s|<br\s*/?>)+</p>#i', '#<p>\s*</p>#i'], ['<p>', '</p>', ''], $clean);

        return trim((string) $clean);
    }

    private static function purifier(): HTMLPurifier
    {
        if (self::$purifier) {
            return self::$purifier;
        }
        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
        $config->set('HTML.Allowed', 'p,br,h2,h3,strong,b,em,i,del,s,a[href],ul,ol,li,blockquote,pre');
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
        $config->set('HTML.TargetBlank', true);
        $config->set('HTML.Nofollow', true);
        $config->set('AutoFormat.Linkify', true);
        $config->set('AutoFormat.RemoveEmpty', true);
        $cache = storage_path('framework'.DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR.'htmlpurifier');
        if (! is_dir($cache)) {
            @mkdir($cache, 0775, true);
        }
        $config->set('Cache.SerializerPath', is_dir($cache) && is_writable($cache) ? $cache : null);
        if (! is_dir($cache) || ! is_writable($cache)) {
            $config->set('Cache.DefinitionImpl', null);
        }

        return self::$purifier = new HTMLPurifier($config);
    }
}
