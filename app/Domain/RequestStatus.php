<?php

/**
 * Estados y códigos de cotizaciones y reservas:
 * - Cotización (SPEC cap. 12.6): En revisión → Enviada → Aceptada /
 *   Rechazada / Vencida / Cancelada.
 * - Reserva (SPEC cap. 10.2, estados del sistema V4): Recibida → Contactada →
 *   Pendiente de confirmación → Confirmada → Finalizada, o Cancelada.
 *
 * Las transiciones viven aquí para que el panel y el servidor apliquen las
 * mismas reglas.
 *
 * Traslado de `codigo/packages/core/src/requests.ts`.
 */

namespace App\Domain;

final class RequestStatus
{
    public const QUOTE_LABELS = [
        'en_revision' => 'En revisión',
        'enviada' => 'Enviada',
        'aceptada' => 'Aceptada',
        'rechazada' => 'Rechazada',
        'vencida' => 'Vencida',
        'cancelada' => 'Cancelada',
    ];

    private const QUOTE_TRANSITIONS = [
        'en_revision' => ['enviada', 'rechazada', 'cancelada'],
        'enviada' => ['aceptada', 'rechazada', 'vencida', 'cancelada', 'en_revision'],
        'aceptada' => ['cancelada'],
        'rechazada' => ['en_revision'],
        'vencida' => ['en_revision'],
        'cancelada' => [],
    ];

    public const RESERVATION_LABELS = [
        'nueva' => 'Recibida',
        'contactada' => 'Contactada',
        'pendiente' => 'Pendiente de confirmación',
        'confirmada' => 'Confirmada',
        'finalizada' => 'Finalizada',
        'cancelada' => 'Cancelada',
    ];

    private const RESERVATION_TRANSITIONS = [
        'nueva' => ['contactada', 'pendiente', 'cancelada'],
        'contactada' => ['pendiente', 'confirmada', 'cancelada'],
        'pendiente' => ['confirmada', 'contactada', 'cancelada'],
        'confirmada' => ['finalizada', 'cancelada'],
        'finalizada' => [],
        'cancelada' => [],
    ];

    /** Estados desde los que una cotización se convierte en reserva (SPEC cap. 12.7). */
    public const CONVERTIBLE_QUOTE_STATUSES = ['en_revision', 'enviada', 'aceptada'];

    /** true si una cotización puede pasar de `from` a `to`. */
    public static function canChangeQuote(string $from, string $to): bool
    {
        return in_array($to, self::QUOTE_TRANSITIONS[$from] ?? [], true);
    }

    /** true si una reserva puede pasar de `from` a `to`. */
    public static function canChangeReservation(string $from, string $to): bool
    {
        return in_array($to, self::RESERVATION_TRANSITIONS[$from] ?? [], true);
    }

    /** @return list<string> Estados siguientes de una cotización (para los botones). */
    public static function nextQuote(string $from): array
    {
        return self::QUOTE_TRANSITIONS[$from] ?? [];
    }

    /** @return list<string> Estados siguientes de una reserva (para los botones). */
    public static function nextReservation(string $from): array
    {
        return self::RESERVATION_TRANSITIONS[$from] ?? [];
    }

    /** true si una cotización en ese estado se puede convertir en reserva. */
    public static function canConvertQuote(string $status): bool
    {
        return in_array($status, self::CONVERTIBLE_QUOTE_STATUSES, true);
    }

    /** Etiqueta de cualquier estado (cotización o reserva). */
    public static function label(string $status): string
    {
        return self::QUOTE_LABELS[$status] ?? self::RESERVATION_LABELS[$status] ?? $status;
    }

    /** Código de cotización: (2026, 7) → "AK-COT-2026-0007" (SPEC cap. 12.3). */
    public static function quoteCode(int $year, int $sequence): string
    {
        return sprintf('AK-COT-%d-%04d', $year, $sequence);
    }

    /** Código de reserva con la fecha de registro: ("2026-07-27", 1) → "AK-260727-001" (cap. 10.3). */
    public static function reservationCode(string $date, int $sequence): string
    {
        [$y, $m, $d] = explode('-', CalendarDate::parse($date));

        return sprintf('AK-%s%s%s-%03d', substr($y, 2), $m, $d, $sequence);
    }
}
