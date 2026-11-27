<?php

/**
 * Disponibilidad del calendario (SPEC cap. 11).
 *
 * - Reglas: Panel → Calendario (clave "availability" de los ajustes); si
 *   nunca se configuraron, las de Domain\Availability.
 * - Ocupación: reservas activas (todas menos las canceladas).
 * - Bloqueos: días completos cerrados por el estudio.
 *
 * El servidor es la autoridad: aunque el calendario muestre un día libre,
 * al registrar la reserva se vuelve a comprobar aquí (con el candado del día).
 *
 * Traslado de `availability.service.ts`.
 */

namespace App\Services;

use App\Domain\Availability;
use App\Domain\CalendarDate;
use App\Exceptions\RequestRejected;
use App\Models\CalendarBlock;
use App\Models\ReservationRequest;

class AvailabilityService
{
    public function __construct(private SettingsService $settings) {}

    /** "Hoy" en Lima (respeta la hora simulada de las pruebas). */
    public function today(): string
    {
        return CalendarDate::today(now());
    }

    /** true si `$month` ("2026-12") se puede consultar: desde el mes actual hasta el último abierto. */
    public function isOpenMonth(string $month): bool
    {
        if (! Availability::isMonth($month)) {
            return false;
        }
        $today = $this->today();
        $last = Availability::lastBookableDate($this->settings->availabilityRules(), $today);

        return $month >= Availability::monthOf($today) && $month <= Availability::monthOf($last);
    }

    /**
     * Calendario público de un mes: estado y cupos de cada día, más los
     * datos que la pantalla necesita para los avisos y las flechas.
     *
     * @return array<string, mixed>
     */
    public function publicMonth(?string $month = null): array
    {
        $rules = $this->settings->availabilityRules();
        $today = $this->today();
        $month ??= Availability::monthOf($today);
        $dates = Availability::monthDates($month);
        [$booked, $blocked] = $this->occupancy($dates[0], end($dates));
        [$year, $monthNumber] = array_map('intval', explode('-', $month));

        return [
            'month' => $month,
            'title' => ucfirst(CalendarDate::monthName($monthNumber)).' '.$year,
            'today' => $today,
            'minDate' => Availability::firstBookableDate($rules, $today),
            'recommendedNoticeDays' => $rules['recommendedNoticeDays'],
            'recommendedFrom' => Availability::recommendedFromDate($rules, $today),
            'maxDate' => Availability::lastBookableDate($rules, $today),
            'days' => array_map(
                fn (string $date) => Availability::evaluateDay($date, $rules, $booked[$date] ?? 0, isset($blocked[$date]), $today),
                $dates,
            ),
            'startTimes' => Availability::startTimeOptions($rules),
        ];
    }

    /** Primera fecha que la web deja elegir (anticipación mínima). */
    public function minDate(): string
    {
        return Availability::firstBookableDate($this->settings->availabilityRules(), $this->today());
    }

    /**
     * Comprueba que una fecha se pueda solicitar. Se llama DENTRO de la
     * transacción que crea la reserva y después de RequestService::lockDay,
     * así dos solicitudes simultáneas no superan el cupo (cap. 8.4 y 11.4).
     *
     * @throws RequestRejected
     */
    public function assertDateBookable(string $date): void
    {
        $rules = $this->settings->availabilityRules();
        [$booked, $blocked] = $this->occupancy($date, $date);
        $day = Availability::evaluateDay($date, $rules, $booked[$date] ?? 0, isset($blocked[$date]), $this->today());

        match ($day['status']) {
            'fuera_de_plazo' => throw new RequestRejected('DATE_TOO_SOON', 400, $this->tooSoonMessage($rules), ['eventDate' => 'Fecha fuera del plazo de reservas']),
            'bloqueado', 'no_laborable' => throw new RequestRejected('DATE_BLOCKED', 409, 'El estudio no atiende ese día. Elige otra fecha.', ['eventDate' => 'Día no disponible']),
            'ocupado' => throw new RequestRejected('CAPACITY_UNAVAILABLE', 409, 'Ese día ya no tiene cupos. Elige otra fecha.', ['eventDate' => 'Día sin cupos']),
            default => null,
        };
    }

    /**
     * Versión para el equipo (al convertir una cotización): no exige la
     * anticipación ni el horizonte de meses de la web, pero sí que la fecha
     * no haya pasado, que el día no esté bloqueado ni sea no laborable y que
     * quede cupo. Si el equipo necesita saltarse esto, lo hace con motivo.
     *
     * @throws RequestRejected
     */
    public function assertDateForStaff(string $date): void
    {
        $today = $this->today();
        if (CalendarDate::compare($date, $today) < 0) {
            throw new RequestRejected('DATE_TOO_SOON', 400, 'La fecha del evento ya pasó.', ['eventDate' => 'Fecha pasada']);
        }
        $rules = ['minNoticeDays' => 0, 'monthsAhead' => 1200] + $this->settings->availabilityRules();
        [$booked, $blocked] = $this->occupancy($date, $date);
        $day = Availability::evaluateDay($date, $rules, $booked[$date] ?? 0, isset($blocked[$date]), $today);
        if ($day['status'] === 'bloqueado' || $day['status'] === 'no_laborable') {
            throw new RequestRejected('DATE_BLOCKED', 409, 'Ese día está bloqueado o no es laborable.', ['eventDate' => 'Día no disponible']);
        }
        if ($day['status'] === 'ocupado') {
            throw new RequestRejected('CAPACITY_UNAVAILABLE', 409, 'Ese día ya tiene el máximo de reservas.', ['eventDate' => 'Día sin cupos']);
        }
    }

    /**
     * Solo la anticipación mínima (para cotizaciones, que no ocupan cupo).
     *
     * @throws RequestRejected
     */
    public function assertMinimumNotice(string $date): void
    {
        $rules = $this->settings->availabilityRules();
        if (CalendarDate::compare($date, Availability::firstBookableDate($rules, $this->today())) < 0) {
            throw new RequestRejected('DATE_TOO_SOON', 400, $this->tooSoonMessage($rules), ['eventDate' => 'Elige otra fecha']);
        }
    }

    /**
     * Reservas activas por fecha y días bloqueados dentro de un rango.
     *
     * @return array{0: array<string, int>, 1: array<string, true>}
     */
    private function occupancy(string $from, string $to): array
    {
        $booked = ReservationRequest::query()
            ->whereBetween('event_date', [$from, $to])
            ->where('status', '!=', 'cancelada')
            ->selectRaw('event_date, COUNT(*) AS n')
            ->groupBy('event_date')
            ->pluck('n', 'event_date')
            ->map(fn ($n) => (int) $n)
            ->all();
        $blocked = CalendarBlock::query()->whereBetween('date', [$from, $to])->pluck('date')->flip()->map(fn () => true)->all();

        return [$booked, $blocked];
    }

    /**
     * Mensaje de "fecha demasiado cercana o fuera de plazo". Sin anticipación
     * obligatoria, la única fecha rechazada por plazo es una que ya pasó o
     * que está más allá de los meses abiertos.
     */
    private function tooSoonMessage(array $rules): string
    {
        return $rules['minNoticeDays'] > 0
            ? "Esa fecha no está disponible para solicitar. Elige una con al menos {$rules['minNoticeDays']} días de anticipación."
            : 'Esa fecha no está disponible para solicitar. Elige una fecha desde hoy dentro de los meses abiertos.';
    }
}
