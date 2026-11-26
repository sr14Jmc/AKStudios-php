<?php

/**
 * Pruebas de reportes (rangos y agrupación) y de recordatorios del día.
 * Mismos casos que `reports.test.ts` y `reminders.test.ts` de la versión React.
 */

namespace Tests\Unit\Domain;

use App\Domain\CalendarDate;
use App\Domain\Reminders;
use App\Domain\Reports;
use PHPUnit\Framework\TestCase;

class ReportsRemindersTest extends TestCase
{
    private const TODAY = '2026-11-10';

    public function test_atajos_de_rango(): void
    {
        $t = '2026-03-15';
        $this->assertSame(['from' => '2026-03-01', 'to' => '2026-03-31'], Reports::presetRange('este-mes', $t));
        $this->assertSame(['from' => '2026-02-01', 'to' => '2026-02-28'], Reports::presetRange('mes-pasado', $t));
        $this->assertSame(['from' => '2026-02-14', 'to' => '2026-03-15'], Reports::presetRange('ultimos-30', $t));
        $this->assertSame(['from' => '2026-01-01', 'to' => '2026-12-31'], Reports::presetRange('este-anio', $t));
        $this->assertSame(['from' => '2025-01-01', 'to' => '2025-12-31'], Reports::presetRange('anio-pasado', $t));
        $this->assertSame(['from' => '2025-12-01', 'to' => '2025-12-31'], Reports::presetRange('mes-pasado', '2026-01-10'));
    }

    public function test_fin_de_mes_y_validacion(): void
    {
        $this->assertSame('2028-02-29', Reports::endOfMonth('2028-02-03'));
        $this->assertSame(30, Reports::daysInRange('2026-11-01', '2026-11-30'));
        $this->assertNull(Reports::rangeError('2026-11-01', '2026-11-30'));
        $this->assertStringContainsString('anterior', Reports::rangeError('2026-12-01', '2026-11-30'));
        $this->assertStringContainsString('3 años', Reports::rangeError('2020-01-01', '2026-11-30'));
        $this->assertStringContainsString('válidas', Reports::rangeError('hoy', '2026-11-30'));
    }

    public function test_agrupa_sin_huecos(): void
    {
        $this->assertSame('day', Reports::bucketFor('2026-11-01', '2026-11-30'));
        $this->assertCount(30, Reports::bucketKeys('2026-11-01', '2026-11-30', 'day'));
        $this->assertSame('month', Reports::bucketFor('2026-01-15', '2026-12-31'));
        $this->assertSame(array_map(fn ($i) => sprintf('2026-%02d', $i), range(1, 12)), Reports::bucketKeys('2026-01-15', '2026-12-31', 'month'));
        $this->assertSame(33, Reports::sharePercent(1, 3));
        $this->assertSame(0, Reports::sharePercent(5, 0));
    }

    /** Reserva de prueba (confirmada, con adelanto pagado). */
    private function res(array $over = []): array
    {
        return array_merge([
            'id' => 'r1', 'code' => 'AK-1', 'status' => 'confirmada', 'clientName' => 'Rosa Huamán', 'clientPhone' => '987111222',
            'serviceName' => 'Bodas', 'eventDate' => CalendarDate::addDays(self::TODAY, 20), 'startTime' => '16:00', 'location' => 'Hacienda',
            'totalCents' => 100_000, 'depositCents' => 50_000, 'movements' => [['kind' => 'pago', 'amountCents' => 50_000]],
        ], $over);
    }

    /** Cotización de prueba (enviada hace 3 días). */
    private function quote(array $over = []): array
    {
        return array_merge([
            'id' => 'q1', 'code' => 'AK-COT-1', 'status' => 'enviada', 'clientName' => 'Lucía Rojas', 'clientPhone' => '976000111',
            'eventType' => 'Boda', 'eventDate' => CalendarDate::addDays(self::TODAY, 60), 'validUntil' => null,
            'createdOn' => CalendarDate::addDays(self::TODAY, -5), 'updatedOn' => CalendarDate::addDays(self::TODAY, -3), 'converted' => false,
        ], $over);
    }

    private function build(array $reservations, array $quotes = [], array $dismissed = []): array
    {
        return Reminders::build(self::TODAY, 'AK', $reservations, $quotes, $dismissed);
    }

    public function test_pide_el_adelanto_con_mensaje_listo(): void
    {
        $r = $this->build([$this->res(['movements' => [['kind' => 'pago', 'amountCents' => 20_000]]])])[0];
        $this->assertSame(['adelanto', 30_000, 'media', 'adelanto:r1'], [$r['kind'], $r['amountCents'], $r['priority'], $r['key']]);
        $this->assertStringContainsString('S/ 300', $r['message']);
    }

    public function test_saldo_solo_en_la_ultima_semana(): void
    {
        $this->assertCount(0, $this->build([$this->res()]));
        $r = $this->build([$this->res(['eventDate' => CalendarDate::addDays(self::TODAY, 6)])])[0];
        $this->assertSame(['saldo', 'media', 50_000], [$r['kind'], $r['priority'], $r['amountCents']]);
        $this->assertSame('alta', $this->build([$this->res(['eventDate' => CalendarDate::addDays(self::TODAY, 2)])])[0]['priority']);
    }

    public function test_saldo_vencido(): void
    {
        $r = $this->build([$this->res(['eventDate' => CalendarDate::addDays(self::TODAY, -3)])])[0];
        $this->assertSame(['saldo_vencido', -3], [$r['kind'], $r['daysLeft']]);
        $this->assertCount(0, $this->build([$this->res(['eventDate' => CalendarDate::addDays(self::TODAY, -3), 'movements' => [['kind' => 'pago', 'amountCents' => 100_000]]])]));
    }

    public function test_evento_proximo_pide_lo_que_falta(): void
    {
        $date = CalendarDate::addDays(self::TODAY, 4);
        $r = $this->build([$this->res(['eventDate' => $date, 'location' => null, 'movements' => [['kind' => 'pago', 'amountCents' => 100_000]]])])[0];
        $this->assertSame(['evento', "evento:r1:{$date}"], [$r['kind'], $r['key']]);
        $this->assertStringContainsString('Falta el lugar', $r['detail']);
    }

    public function test_solicitudes_nuevas_piden_respuesta(): void
    {
        $list = $this->build(
            [$this->res(['status' => 'nueva', 'totalCents' => null, 'depositCents' => null, 'movements' => []])],
            [$this->quote(['status' => 'en_revision', 'createdOn' => self::TODAY])],
        );
        $this->assertSame(['sin_atender', 'sin_atender'], array_column($list, 'kind'));
    }

    public function test_seguimiento_y_vencimiento_de_cotizaciones(): void
    {
        $this->assertSame('seguimiento', $this->build([], [$this->quote()])[0]['kind']);
        $this->assertCount(0, $this->build([], [$this->quote(['updatedOn' => self::TODAY])]));
        $r = $this->build([], [$this->quote(['validUntil' => CalendarDate::addDays(self::TODAY, 1)])])[0];
        $this->assertSame(['cotizacion_vence', 'alta'], [$r['kind'], $r['priority']]);
        $this->assertCount(0, $this->build([], [$this->quote(['validUntil' => CalendarDate::addDays(self::TODAY, -1)])]));
        $this->assertCount(0, $this->build([], [$this->quote(['converted' => true])]));
    }

    public function test_ignora_canceladas_oculta_atendidas_y_ordena(): void
    {
        $this->assertCount(0, $this->build([$this->res(['status' => 'cancelada', 'movements' => []])]));
        $list = $this->build([$this->res(['id' => 'a', 'movements' => []]), $this->res(['id' => 'b', 'eventDate' => CalendarDate::addDays(self::TODAY, -1)])], [], ['adelanto:a']);
        $this->assertSame(['saldo_vencido:b'], array_column($list, 'key'));
        $this->assertSame(CalendarDate::addDays(self::TODAY, 2), Reminders::snoozeUntil('adelanto', self::TODAY));
        $this->assertSame(self::TODAY, Reminders::snoozeUntil('sin_atender', self::TODAY));
    }
}
