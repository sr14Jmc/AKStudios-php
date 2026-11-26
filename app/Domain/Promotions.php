<?php

/**
 * Visibilidad de promociones (SPEC cap. 8.2 y 8.4): solo se muestran si
 * están PUBLICADAS y VIGENTES (inicio y fin inclusive). Sin ninguna, la
 * sección de promociones se oculta.
 *
 * Traslado de `codigo/packages/core/src/promotions.ts`.
 */

namespace App\Domain;

final class Promotions
{
    public const STATUSES = ['borrador', 'publicada', 'pausada', 'finalizada'];

    /** true si la promoción debe mostrarse hoy. */
    public static function isActive(string $status, string $startsOn, string $endsOn, ?string $today = null): bool
    {
        $today ??= CalendarDate::today();

        return $status === 'publicada'
            && CalendarDate::compare($today, $startsOn) >= 0
            && CalendarDate::compare($today, $endsOn) <= 0;
    }
}
