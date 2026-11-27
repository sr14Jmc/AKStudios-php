<?php

/**
 * Resumen de la pantalla principal del panel (SPEC cap. 36.1):
 * cotizaciones por revisar, reservas nuevas, eventos confirmados próximos,
 * paquetes publicados y las últimas solicitudes.
 *
 * Traslado de `summary.service.ts`.
 */

namespace App\Services;

use App\Domain\CalendarDate;
use App\Models\Package;
use App\Models\QuoteRequest;
use App\Models\ReservationRequest;

class SummaryService
{
    public function __construct(private TeamService $team) {}

    /**
     * Cifras y últimas solicitudes.
     *
     * @param  bool  $includeTeam  true para administradores: cuenta las solicitudes de cuenta pendientes
     * @return array<string, mixed>
     */
    public function get(bool $includeTeam): array
    {
        return [
            'pendingMembers' => $includeTeam ? $this->team->countPending() : 0,
            'quotesInReview' => QuoteRequest::query()->where('status', 'en_revision')->count(),
            'reservationsNew' => ReservationRequest::query()->where('status', 'nueva')->count(),
            'upcomingConfirmed' => ReservationRequest::query()->where('status', 'confirmada')
                ->where('event_date', '>=', CalendarDate::today(now()))->count(),
            'activePackages' => Package::query()->where('active', true)->count(),
            'latestQuotes' => QuoteRequest::query()->latest()->limit(5)->get(),
            'latestReservations' => ReservationRequest::query()->latest()->limit(5)->get(),
        ];
    }
}
