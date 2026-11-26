<?php

/**
 * Ayudas de presentación compartidas por las vistas de la web y del panel:
 * clases de botones, montos en soles y fechas para personas. Así todas las
 * pantallas se ven y escriben igual.
 */

namespace App\Support;

use App\Domain\CalendarDate;
use App\Domain\Money;

final class Ui
{
    /** Estilo común de inputs, selects y textareas de los formularios de la web. */
    public const INPUT = 'w-full rounded-xl border border-border bg-background px-4 py-3 text-text placeholder:text-muted/60 focus:border-primary focus:outline-none [color-scheme:dark] disabled:opacity-50';

    private const BUTTON_BASE = 'inline-flex items-center justify-center gap-2 rounded-full font-semibold transition-all duration-300 disabled:cursor-not-allowed disabled:opacity-50';

    private const BUTTON_VARIANTS = [
        // Dorado con texto negro: contraste AA garantizado.
        'primary' => 'bg-primary text-on-primary hover:bg-primary-hover shadow-[0_8px_30px_-8px_rgba(229,174,47,.6)] hover:-translate-y-0.5',
        'outline' => 'border border-primary/60 text-primary hover:bg-primary hover:text-on-primary',
        'ghost' => 'text-text hover:text-primary',
    ];

    private const BUTTON_SIZES = ['md' => 'px-5 py-2.5 text-sm', 'lg' => 'px-7 py-3.5 text-base'];

    /** Clases de un botón de la web ("primary", "outline" o "ghost"; "md" o "lg"). */
    public static function button(string $variant = 'primary', string $size = 'md', string $extra = ''): string
    {
        return trim(self::BUTTON_BASE.' '.self::BUTTON_VARIANTS[$variant].' '.self::BUTTON_SIZES[$size].' '.$extra);
    }

    /** Céntimos → "S/ 950" o "S/ 1,050.50". */
    public static function soles(?int $cents): string
    {
        return $cents === null ? '' : Money::of($cents)->format();
    }

    /** "2026-07-28" → "martes, 28 de julio de 2026". */
    public static function date(?string $date): string
    {
        return $date ? CalendarDate::format(substr($date, 0, 10)) : '';
    }
}
