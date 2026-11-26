<?php

/**
 * Disponibilidad del calendario (SPEC cap. 11). Con las reglas que el
 * estudio configura en el panel se decide, para cada día, si se puede
 * solicitar:
 * - fuera_de_plazo: ya pasó, no cumple la anticipación mínima o está más
 *   allá de los meses abiertos;
 * - bloqueado: el estudio cerró ese día;
 * - no_laborable: no es día de trabajo;
 * - ocupado: se alcanzó el máximo de reservas del día;
 * - pocos_cupos / disponible.
 *
 * Funciones puras: el servidor las usa como autoridad con los datos reales
 * y las pantallas para dibujar el calendario.
 *
 * Traslado de `codigo/packages/core/src/availability.ts`.
 */

namespace App\Domain;

final class Availability
{
    /**
     * Reglas por defecto: las que el estudio tiene hoy (jornada 09:00–22:00,
     * 30/30 min, reserva provisional de 48 h, 3 por día). Los 7 días de
     * anticipación son solo una recomendación: se puede pedir el mismo día.
     */
    public const DEFAULT_RULES = [
        'dayStart' => '09:00',
        'dayEnd' => '22:00',
        'prepMinutes' => 30,
        'wrapUpMinutes' => 30,
        'holdHours' => 48,
        'maxPerDay' => 3,
        'minNoticeDays' => 0,
        'recommendedNoticeDays' => 7,
        'monthsAhead' => 6,
        'workingDays' => [0, 1, 2, 3, 4, 5, 6],
        'fewSpotsThreshold' => 1,
    ];

    public const DAY_STATUSES = ['disponible', 'pocos_cupos', 'ocupado', 'bloqueado', 'no_laborable', 'fuera_de_plazo'];

    /** Etiqueta visible de cada estado de día. */
    public const DAY_STATUS_LABELS = [
        'disponible' => 'Disponible',
        'pocos_cupos' => 'Pocos cupos',
        'ocupado' => 'Ocupado',
        'bloqueado' => 'No disponible',
        'no_laborable' => 'No disponible',
        'fuera_de_plazo' => 'No disponible',
    ];

    /** Nombres de los días, empezando en domingo. */
    public const WEEKDAY_NAMES = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];

    /**
     * Reglas guardadas completadas con las de por defecto.
     *
     * @param  array<string, mixed>|null  $saved
     * @return array<string, mixed>
     */
    public static function rules(?array $saved): array
    {
        return array_merge(self::DEFAULT_RULES, $saved ?? []);
    }

    /** Día de la semana: 0 = domingo … 6 = sábado. */
    public static function weekdayOf(string $date): int
    {
        [$y, $m, $d] = array_map('intval', explode('-', CalendarDate::parse($date)));

        return (int) gmdate('w', gmmktime(0, 0, 0, $m, $d, $y));
    }

    /** true si el texto es un mes "YYYY-MM" válido. */
    public static function isMonth(string $value): bool
    {
        return (bool) preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value);
    }

    /** Mes de una fecha: "2026-11-04" → "2026-11". */
    public static function monthOf(string $date): string
    {
        return substr($date, 0, 7);
    }

    /** Suma meses a un "YYYY-MM": ("2026-12", 1) → "2027-01". */
    public static function addMonths(string $month, int $count): string
    {
        [$y, $m] = array_map('intval', explode('-', $month));
        $total = $y * 12 + ($m - 1) + $count;

        return intdiv($total, 12).'-'.str_pad((string) ($total % 12 + 1), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Todas las fechas de un mes, en orden.
     *
     * @return list<string>
     */
    public static function monthDates(string $month): array
    {
        [$y, $m] = array_map('intval', explode('-', $month));
        // gmdate('t') no depende de la extensión "calendar" (puede faltar en el hosting).
        $days = (int) gmdate('t', gmmktime(0, 0, 0, $m, 1, $y));

        return array_map(fn (int $d) => sprintf('%s-%02d', $month, $d), range(1, $days));
    }

    /** Primera fecha que se puede solicitar según la anticipación mínima. */
    public static function firstBookableDate(array $rules, string $today): string
    {
        return CalendarDate::addDays($today, $rules['minNoticeDays']);
    }

    /** Desde cuándo se cumple la anticipación recomendada (solo para el aviso). */
    public static function recommendedFromDate(array $rules, string $today): string
    {
        return CalendarDate::addDays($today, max($rules['recommendedNoticeDays'], $rules['minNoticeDays']));
    }

    /** Última fecha que se puede solicitar (mismo día del mes, o el último si el mes es más corto). */
    public static function lastBookableDate(array $rules, string $today): string
    {
        $days = self::monthDates(self::addMonths(self::monthOf($today), $rules['monthsAhead']));
        $day = min((int) substr($today, 8, 2), count($days));

        return $days[$day - 1];
    }

    /**
     * Evalúa un día.
     *
     * @param  int  $booked  reservas activas que ya ocupan ese día
     * @param  bool  $blocked  true si el estudio bloqueó ese día
     * @return array{date: string, status: string, remaining: int}
     */
    public static function evaluateDay(string $date, array $rules, int $booked, bool $blocked, string $today): array
    {
        $remaining = max(0, $rules['maxPerDay'] - $booked);
        $closed = fn (string $status) => ['date' => $date, 'status' => $status, 'remaining' => 0];

        if (CalendarDate::compare($date, self::firstBookableDate($rules, $today)) < 0) {
            return $closed('fuera_de_plazo');
        }
        if (CalendarDate::compare($date, self::lastBookableDate($rules, $today)) > 0) {
            return $closed('fuera_de_plazo');
        }
        if ($blocked) {
            return $closed('bloqueado');
        }
        if (! in_array(self::weekdayOf($date), $rules['workingDays'], true)) {
            return $closed('no_laborable');
        }
        if ($remaining === 0) {
            return $closed('ocupado');
        }

        return ['date' => $date, 'status' => $remaining <= $rules['fewSpotsThreshold'] ? 'pocos_cupos' : 'disponible', 'remaining' => $remaining];
    }

    /** true si en un día con ese estado se puede enviar una solicitud. */
    public static function isBookable(string $status): bool
    {
        return $status === 'disponible' || $status === 'pocos_cupos';
    }

    /** "HH:MM" → minutos desde medianoche. */
    public static function timeToMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', $time));

        return $h * 60 + $m;
    }

    /** Minutos desde medianoche → "HH:MM". */
    public static function minutesToTime(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /**
     * Horas de inicio que se ofrecen: cada hora desde el inicio de jornada,
     * dejando al menos una hora antes del cierre (09:00–22:00 → 09:00 … 21:00).
     *
     * @return list<string>
     */
    public static function startTimeOptions(array $rules): array
    {
        $options = [];
        for ($t = self::timeToMinutes($rules['dayStart']); $t + 60 <= self::timeToMinutes($rules['dayEnd']); $t += 60) {
            $options[] = self::minutesToTime($t);
        }

        return $options;
    }
}
