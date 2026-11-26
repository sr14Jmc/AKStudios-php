<?php

/**
 * Pruebas de las reglas base (dinero, precios, fechas y promociones). Son los
 * mismos casos de `codigo/packages/core/src/core.test.ts`: cada uno cita la
 * regla del SPEC que protege.
 */

namespace Tests\Unit\Domain;

use App\Domain\CalendarDate;
use App\Domain\Money;
use App\Domain\Pricing;
use App\Domain\Promotions;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CoreTest extends TestCase
{
    public function test_convierte_lo_que_escribe_una_persona_en_centimos(): void
    {
        $this->assertSame(180_050, Money::parseInput('1,800.50'));
        $this->assertSame(95_000, Money::parseInput('S/ 950'));
        $this->assertSame(10, Money::parseInput('0.1'));
        $this->assertSame(1_999, Money::parseInput('19.99'));
        $this->assertNull(Money::parseInput('abc'));
        $this->assertNull(Money::parseInput('1.234'));
        $this->assertSame('1800.50', Money::toInput(180_050));
        $this->assertSame('950', Money::toInput(95_000));
    }

    public function test_formatea_soles_sin_decimales_innecesarios(): void
    {
        $this->assertSame('S/ 950', Money::soles(950)->format());
        $this->assertSame('S/ 1,050.50', Money::soles(1050.5)->format());
        $this->assertSame('−S/ 20', Money::of(-2000)->format());
    }

    public function test_no_mezcla_monedas(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::of(100)->add(Money::of(100, 'USD'));
    }

    public function test_porcentaje_redondea_al_centimo_mas_cercano(): void
    {
        $this->assertSame(43_500, Money::soles(870)->percentOf(50)->cents);
        $this->assertSame(1, Money::of(1)->percentOf(50)->cents);
        $this->assertSame(0, Money::of(1)->percentOf(49)->cents);
    }

    public function test_reproduce_el_ejemplo_historico_de_precio(): void
    {
        // Cap. 13.1: 800 + 100 − 50 + 20 = 870, adelanto 435.
        $r = Pricing::calculate(
            Money::soles(800),
            [['id' => 'extra', 'unitPrice' => Money::soles(100), 'quantity' => 1]],
            Money::soles(50),
            Money::soles(20),
        );
        $this->assertTrue($r['total']->equals(Money::soles(870)));
        $this->assertTrue($r['deposit']->equals(Money::soles(435)));
        $this->assertTrue($r['balance']->equals(Money::soles(435)));
    }

    public function test_multiplica_extras_por_cantidad(): void
    {
        $r = Pricing::calculate(Money::soles(950), [['id' => 'impresion', 'unitPrice' => Money::soles(1), 'quantity' => 30]]);
        $this->assertTrue($r['extrasTotal']->equals(Money::soles(30)));
        $this->assertTrue($r['total']->equals(Money::soles(980)));
    }

    public function test_impide_que_el_descuento_supere_la_base(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Pricing::calculate(Money::soles(100), [], Money::soles(200));
    }

    public function test_el_28_de_julio_sigue_siendo_28_de_julio(): void
    {
        $this->assertSame('martes, 28 de julio de 2026', CalendarDate::format('2026-07-28'));
        $this->assertSame('Martes, 28 de julio de 2026', CalendarDate::formatTitle('2026-07-28'));
    }

    public function test_rechaza_fechas_imposibles(): void
    {
        $this->assertFalse(CalendarDate::isValid('2027-02-30'));
        $this->assertFalse(CalendarDate::isValid('2027-2-3'));
        $this->assertTrue(CalendarDate::isValid('2028-02-29'));
    }

    public function test_cruza_fin_de_mes_y_de_anio(): void
    {
        $this->assertSame('2027-01-01', CalendarDate::addDays('2026-12-31', 1));
        $this->assertSame('2028-02-29', CalendarDate::addDays('2028-03-01', -1));
        $this->assertSame(2, CalendarDate::diffDays('2026-12-31', '2027-01-02'));
    }

    public function test_hoy_se_calcula_en_lima(): void
    {
        // 02:00 UTC del día 15 es todavía el 14 en Lima.
        $this->assertSame('2027-01-14', CalendarDate::today(new DateTimeImmutable('2027-01-15T02:00:00Z')));
    }

    public function test_verifica_la_anticipacion_minima(): void
    {
        $this->assertFalse(CalendarDate::meetsMinimumNotice('2027-01-11', 2, '2027-01-10'));
        $this->assertTrue(CalendarDate::meetsMinimumNotice('2027-01-12', 2, '2027-01-10'));
    }

    public function test_promocion_visible_solo_publicada_y_vigente(): void
    {
        $this->assertTrue(Promotions::isActive('publicada', '2026-12-01', '2026-12-31', '2026-12-31'));
        $this->assertFalse(Promotions::isActive('publicada', '2026-12-01', '2026-12-31', '2027-01-01'));
        $this->assertFalse(Promotions::isActive('pausada', '2026-12-01', '2026-12-31', '2026-12-10'));
    }
}
