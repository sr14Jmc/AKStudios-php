<?php

/**
 * Pruebas de disponibilidad (SPEC cap. 11, HU-03 "No sobrecontratar fechas")
 * y de estados y códigos de solicitudes. Mismos casos que
 * `availability.test.ts` y `requests.test.ts` de la versión React.
 */

namespace Tests\Unit\Domain;

use App\Domain\Availability;
use App\Domain\RequestStatus;
use PHPUnit\Framework\TestCase;

class AvailabilityTest extends TestCase
{
    private const TODAY = '2026-10-30';

    /** Evalúa un día con las reglas por defecto (o las indicadas). */
    private function day(string $date, int $booked = 0, bool $blocked = false, array $changes = []): array
    {
        return Availability::evaluateDay($date, Availability::rules($changes), $booked, $blocked, self::TODAY);
    }

    public function test_dia_de_la_semana_sin_desfase(): void
    {
        $this->assertSame(5, Availability::weekdayOf('2026-10-30')); // viernes
        $this->assertSame(0, Availability::weekdayOf('2026-11-01')); // domingo
    }

    public function test_dias_del_mes_y_suma_de_meses(): void
    {
        $this->assertCount(30, Availability::monthDates('2026-11'));
        $this->assertCount(29, Availability::monthDates('2028-02'));
        $this->assertSame('2027-01', Availability::addMonths('2026-12', 1));
        $this->assertTrue(Availability::isMonth('2026-11'));
        $this->assertFalse(Availability::isMonth('2026-13'));
    }

    public function test_el_horizonte_no_rompe_en_meses_cortos(): void
    {
        $this->assertSame('2026-02-28', Availability::lastBookableDate(Availability::rules(['monthsAhead' => 1]), '2026-01-31'));
    }

    public function test_por_defecto_se_puede_pedir_el_mismo_dia(): void
    {
        $this->assertSame('disponible', $this->day('2026-10-30')['status']);
        $this->assertSame('fuera_de_plazo', $this->day('2026-10-29')['status']);
        $this->assertSame('2026-11-06', Availability::recommendedFromDate(Availability::rules(null), self::TODAY));
    }

    public function test_respeta_una_anticipacion_obligatoria(): void
    {
        $this->assertSame('fuera_de_plazo', $this->day('2026-11-05', 0, false, ['minNoticeDays' => 7])['status']);
        $this->assertSame('disponible', $this->day('2026-11-06', 0, false, ['minNoticeDays' => 7])['status']);
    }

    public function test_no_ofrece_fechas_fuera_de_los_meses_abiertos(): void
    {
        $this->assertSame('fuera_de_plazo', $this->day('2027-05-01')['status']);
    }

    public function test_bloqueado_y_no_laborable(): void
    {
        $this->assertSame('bloqueado', $this->day('2026-11-10', 0, true)['status']);
        $this->assertSame('no_laborable', $this->day('2026-11-08', 0, false, ['workingDays' => [1, 2, 3, 4, 5, 6]])['status']);
    }

    public function test_pocos_cupos_y_ocupado(): void
    {
        $this->assertSame(['date' => '2026-11-10', 'status' => 'disponible', 'remaining' => 2], $this->day('2026-11-10', 1));
        $this->assertSame('pocos_cupos', $this->day('2026-11-10', 2)['status']);
        $this->assertSame(['date' => '2026-11-10', 'status' => 'ocupado', 'remaining' => 0], $this->day('2026-11-10', 3));
    }

    public function test_horas_de_inicio(): void
    {
        $options = Availability::startTimeOptions(Availability::rules(null));
        $this->assertSame('09:00', $options[0]);
        $this->assertSame('21:00', end($options));
    }

    public function test_estados_de_cotizacion_y_reserva(): void
    {
        $this->assertTrue(RequestStatus::canChangeQuote('en_revision', 'enviada'));
        $this->assertFalse(RequestStatus::canChangeQuote('en_revision', 'aceptada'));
        $this->assertFalse(RequestStatus::canChangeQuote('cancelada', 'en_revision'));
        $this->assertFalse(RequestStatus::canChangeReservation('nueva', 'finalizada'));
        $this->assertTrue(RequestStatus::canChangeReservation('confirmada', 'finalizada'));
        $this->assertSame('Pendiente de confirmación', RequestStatus::label('pendiente'));
    }

    public function test_codigos_publicos(): void
    {
        $this->assertSame('AK-COT-2026-0007', RequestStatus::quoteCode(2026, 7));
        $this->assertSame('AK-260727-001', RequestStatus::reservationCode('2026-07-27', 1));
    }
}
