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

    /** Inputs del panel (un poco más compactos que los de la web). */
    public const PANEL_INPUT = 'w-full rounded-xl border border-border bg-background px-3.5 py-2.5 text-text placeholder:text-muted/60 focus:border-primary focus:outline-none [color-scheme:dark] disabled:opacity-50 aria-[invalid=true]:border-danger';

    private const PANEL_BUTTON_BASE = 'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50';

    private const PANEL_BUTTON_VARIANTS = [
        'primary' => 'bg-primary text-on-primary hover:bg-primary-hover',
        'outline' => 'border border-border text-text hover:border-primary hover:text-primary',
        'ghost' => 'text-muted hover:bg-elevated hover:text-text',
        'danger' => 'border border-danger/50 text-danger hover:bg-danger/10',
    ];

    /** Colores de la pastilla de cada estado de cotización o reserva. */
    public const STATUS_TONES = [
        'en_revision' => 'bg-warning/15 text-warning',
        'nueva' => 'bg-warning/15 text-warning',
        'enviada' => 'bg-sky-400/15 text-sky-300',
        'contactada' => 'bg-sky-400/15 text-sky-300',
        'pendiente' => 'bg-primary/15 text-primary',
        'aceptada' => 'bg-success/15 text-success',
        'confirmada' => 'bg-success/15 text-success',
        'finalizada' => 'bg-text/10 text-text/80',
        'rechazada' => 'bg-danger/15 text-danger',
        'cancelada' => 'bg-danger/15 text-danger',
        'vencida' => 'bg-text/10 text-muted',
    ];

    /** Clases de un botón del panel ("primary", "outline", "ghost" o "danger"). */
    public static function panelButton(string $variant = 'primary', string $extra = ''): string
    {
        return trim(self::PANEL_BUTTON_BASE.' '.self::PANEL_BUTTON_VARIANTS[$variant].' '.$extra);
    }

    /** Fecha y hora cortas en Lima: "30 nov 2026, 14:05" (o solo la fecha). */
    public static function dateTime(?\DateTimeInterface $moment, bool $withTime = true): string
    {
        if (! $moment) {
            return '';
        }
        $months = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sept', 'oct', 'nov', 'dic'];
        $d = \DateTimeImmutable::createFromInterface($moment)->setTimezone(new \DateTimeZone('America/Lima'));
        $text = (int) $d->format('j').' '.$months[(int) $d->format('n') - 1].' '.$d->format('Y');

        return $withTime ? $text.', '.$d->format('H:i') : $text;
    }

    /** Fecha larga en Lima para artículos: "28 de julio de 2026". */
    public static function longDate(?\DateTimeInterface $moment): string
    {
        if (! $moment) {
            return '';
        }
        $months = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $d = \DateTimeImmutable::createFromInterface($moment)->setTimezone(new \DateTimeZone('America/Lima'));

        return (int) $d->format('j').' de '.$months[(int) $d->format('n') - 1].' de '.$d->format('Y');
    }

    /** Día y hora en Lima para plazos: "viernes 6 de diciembre, 6:00 p. m.". */
    public static function longDateTime(?\DateTimeInterface $moment): string
    {
        if (! $moment) {
            return '';
        }
        $days = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
        $months = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
        $d = \DateTimeImmutable::createFromInterface($moment)->setTimezone(new \DateTimeZone('America/Lima'));
        $hour = (int) $d->format('g');

        return $days[(int) $d->format('w')].' '.(int) $d->format('j').' de '.$months[(int) $d->format('n') - 1].', '.$hour.':'.$d->format('i').($d->format('A') === 'AM' ? ' a. m.' : ' p. m.');
    }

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
