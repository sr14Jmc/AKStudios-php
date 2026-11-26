<?php

/**
 * Reglas puras de los reportes (SPEC cap. 21):
 * - atajos de rango ("este mes", "mes pasado"…) en hora de Lima;
 * - agrupación por día o por mes según el largo del rango;
 * - validación del rango (desde ≤ hasta, máximo ~3 años).
 * Lo cobrado se agrupa por la FECHA REAL DE PAGO, no por la del registro
 * ni por la del evento.
 *
 * Traslado de `codigo/packages/core/src/reports.ts`.
 */

namespace App\Domain;

final class Reports
{
    /** Largo máximo de un rango, en días (≈ 3 años). */
    public const MAX_DAYS = 1100;

    /** Con más de estos días el gráfico se agrupa por mes. */
    public const DAILY_UP_TO = 62;

    public const PRESET_LABELS = [
        'este-mes' => 'Este mes',
        'mes-pasado' => 'Mes pasado',
        'ultimos-30' => 'Últimos 30 días',
        'este-anio' => 'Este año',
        'anio-pasado' => 'Año pasado',
    ];

    /** Último día del mes ("2026-02-10" → "2026-02-28"). */
    public static function endOfMonth(string $date): string
    {
        [$y, $m] = array_map('intval', explode('-', $date));

        return sprintf('%04d-%02d-%02d', $y, $m, (int) gmdate('t', gmmktime(0, 0, 0, $m, 1, $y)));
    }

    /** Primer día del mes. */
    public static function startOfMonth(string $date): string
    {
        return substr($date, 0, 7).'-01';
    }

    /** @return array{from: string, to: string} Rango de un atajo tomando `today` en Lima. */
    public static function presetRange(string $preset, string $today): array
    {
        $year = (int) substr($today, 0, 4);

        return match ($preset) {
            'mes-pasado' => (function () use ($today) {
                $last = CalendarDate::addDays(self::startOfMonth($today), -1);

                return ['from' => self::startOfMonth($last), 'to' => $last];
            })(),
            'ultimos-30' => ['from' => CalendarDate::addDays($today, -29), 'to' => $today],
            'este-anio' => ['from' => "{$year}-01-01", 'to' => "{$year}-12-31"],
            'anio-pasado' => ['from' => ($year - 1).'-01-01', 'to' => ($year - 1).'-12-31'],
            default => ['from' => self::startOfMonth($today), 'to' => self::endOfMonth($today)],
        };
    }

    /** Días entre dos fechas contando ambas ("2026-11-01".."2026-11-30" → 30). */
    public static function daysInRange(string $from, string $to): int
    {
        return CalendarDate::diffDays($from, $to) + 1;
    }

    /** Mensaje de error del rango, o null si está bien. */
    public static function rangeError(string $from, string $to): ?string
    {
        if (! CalendarDate::isValid($from) || ! CalendarDate::isValid($to)) {
            return 'Elige fechas válidas.';
        }
        if ($from > $to) {
            return 'La fecha inicial debe ser anterior a la final.';
        }
        if (self::daysInRange($from, $to) > self::MAX_DAYS) {
            return 'El rango máximo es de 3 años.';
        }

        return null;
    }

    /** "day" hasta 2 meses; si no, "month". */
    public static function bucketFor(string $from, string $to): string
    {
        return self::daysInRange($from, $to) <= self::DAILY_UP_TO ? 'day' : 'month';
    }

    /** Clave del grupo: "2026-11-03" (día) o "2026-11" (mes). */
    public static function bucketKey(string $date, string $bucket): string
    {
        return $bucket === 'day' ? substr($date, 0, 10) : substr($date, 0, 7);
    }

    /**
     * Todas las claves del rango en orden, incluso sin datos.
     *
     * @return list<string>
     */
    public static function bucketKeys(string $from, string $to, string $bucket): array
    {
        $keys = [];
        if ($bucket === 'day') {
            for ($d = $from; $d <= $to; $d = CalendarDate::addDays($d, 1)) {
                $keys[] = $d;
            }

            return $keys;
        }
        for ($d = self::startOfMonth($from); $d <= $to; $d = CalendarDate::addDays(self::endOfMonth($d), 1)) {
            $keys[] = substr($d, 0, 7);
        }

        return $keys;
    }

    /** Porcentaje entero seguro (0 si el total es 0). */
    public static function sharePercent(int $part, int $total): int
    {
        return $total > 0 ? (int) round($part / $total * 100) : 0;
    }
}
