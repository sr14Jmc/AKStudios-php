<?php

/**
 * Fechas de calendario sin desfases de zona horaria (SPEC cap. 11.2): un
 * evento del 28 de julio aparecía como 27 por convertirse a UTC. Una fecha
 * de evento es siempre el texto "YYYY-MM-DD"; la zona del estudio es
 * America/Lima. Los nombres de días y meses están aquí mismo para no
 * depender de la extensión intl del hosting.
 *
 * Traslado de `codigo/packages/core/src/dates.ts`.
 */

namespace App\Domain;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use InvalidArgumentException;

final class CalendarDate
{
    /** Zona horaria operativa del estudio. */
    public const STUDIO_TIME_ZONE = 'America/Lima';

    private const DAYS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];

    private const MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /** Valida "YYYY-MM-DD" (rechaza fechas imposibles como 2027-02-30) y la devuelve. */
    public static function parse(string $value): string
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw new InvalidArgumentException("Fecha inválida (se espera YYYY-MM-DD real): {$value}");
        }

        return $value;
    }

    /** true si el texto es una fecha de calendario válida. */
    public static function isValid(string $value): bool
    {
        try {
            self::parse($value);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /** "Hoy" según el reloj de Lima, aunque el servidor esté en otra zona. */
    public static function today(?DateTimeInterface $now = null): string
    {
        $now = DateTimeImmutable::createFromInterface($now ?? new DateTimeImmutable);

        return $now->setTimezone(new DateTimeZone(self::STUDIO_TIME_ZONE))->format('Y-m-d');
    }

    /** Suma (o resta) días, cruzando meses y años. */
    public static function addDays(string $date, int $days): string
    {
        return self::utc($date)->modify(($days >= 0 ? '+' : '').$days.' days')->format('Y-m-d');
    }

    /** Negativo si a < b, 0 si iguales, positivo si a > b. */
    public static function compare(string $a, string $b): int
    {
        // El formato YYYY-MM-DD se puede comparar como texto.
        return $a <=> $b;
    }

    /** Días de diferencia (b − a). */
    public static function diffDays(string $a, string $b): int
    {
        return (int) self::utc($a)->diff(self::utc($b))->format('%r%a');
    }

    /** Para personas: "martes, 28 de julio de 2026". */
    public static function format(string $date): string
    {
        $d = self::utc($date);

        return self::DAYS[(int) $d->format('w')].', '.(int) $d->format('j').' de '.self::MONTHS[(int) $d->format('n') - 1].' de '.$d->format('Y');
    }

    /** Igual que format(), con mayúscula inicial: "Martes, 28 de julio de 2026". */
    public static function formatTitle(string $date): string
    {
        return mb_strtoupper(mb_substr(self::format($date), 0, 1)).mb_substr(self::format($date), 1);
    }

    /** Nombre del mes (1-12) en español. */
    public static function monthName(int $month): string
    {
        return self::MONTHS[$month - 1];
    }

    /** Anticipación mínima: con 2 días, hoy 10 → la primera fecha permitida es el 12. */
    public static function meetsMinimumNotice(string $eventDate, int $minDays, ?string $today = null): bool
    {
        return self::compare($eventDate, self::addDays($today ?? self::today(), $minDays)) >= 0;
    }

    /** La fecha a medianoche UTC, solo para calcular (nunca para guardar). */
    private static function utc(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable(self::parse($date), new DateTimeZone('UTC'));
    }
}
