<?php

/**
 * Pruebas de clientes (CRM), pagos y teléfonos de WhatsApp. Mismos casos que
 * `commercial.test.ts` y `contact.test.ts` de la versión React.
 */

namespace Tests\Unit\Domain;

use App\Domain\Clients;
use App\Domain\Contact;
use App\Domain\Payments;
use PHPUnit\Framework\TestCase;

class CommercialTest extends TestCase
{
    private const FIELDS = ['María José Pérez Ñaupa', '+51 953-119-385', 'maria@correo.com', '71234567'];

    public function test_busqueda_ignora_mayusculas_y_tildes(): void
    {
        $this->assertSame('jose perez', Clients::normalizeText('  José  PÉREZ '));
        $this->assertTrue(Clients::matchesSearch(self::FIELDS, 'jose perez'));
        $this->assertTrue(Clients::matchesSearch(self::FIELDS, 'ÑAUPA'));
    }

    public function test_busqueda_por_palabra_dni_telefono_o_correo(): void
    {
        $this->assertTrue(Clients::matchesSearch(self::FIELDS, 'maria'));
        $this->assertTrue(Clients::matchesSearch(self::FIELDS, '4567'));
        $this->assertTrue(Clients::matchesSearch(self::FIELDS, '953 119'));
        $this->assertTrue(Clients::matchesSearch(self::FIELDS, 'correo.com'));
        $this->assertFalse(Clients::matchesSearch(self::FIELDS, 'gonzales'));
    }

    public function test_clave_de_telefono(): void
    {
        $this->assertSame(Clients::phoneKey('953119385'), Clients::phoneKey('+51 953 119 385'));
    }

    public function test_segmentos_de_cliente(): void
    {
        $today = '2026-10-30';
        $this->assertSame('nuevo', Clients::segment(1, $today, $today));
        $this->assertSame('recurrente', Clients::segment(2, $today, $today));
        $this->assertSame('frecuente', Clients::segment(4, $today, $today));
        $this->assertSame('inactivo', Clients::segment(4, '2025-09-01', $today));
    }

    public function test_ejemplo_historico_de_pago(): void
    {
        $s = Payments::summarize(87_000, 43_500, [['kind' => 'pago', 'amountCents' => 43_500, 'voided' => false]]);
        $this->assertSame([43_500, 43_500, true, 'parcial'], [$s['netCents'], $s['balanceCents'], $s['depositMet'], $s['status']]);
    }

    public function test_anulados_no_cuentan_y_reembolsos_restan(): void
    {
        $s = Payments::summarize(50_000, null, [
            ['kind' => 'pago', 'amountCents' => 50_000, 'voided' => false],
            ['kind' => 'pago', 'amountCents' => 10_000, 'voided' => true],
            ['kind' => 'reembolso', 'amountCents' => 5_000, 'voided' => false],
        ]);
        $this->assertSame([50_000, 5_000, 5_000, 'parcial'], [$s['paidCents'], $s['refundedCents'], $s['balanceCents'], $s['status']]);
    }

    public function test_estados_de_pago(): void
    {
        $pago = fn (int $c) => [['kind' => 'pago', 'amountCents' => $c, 'voided' => false]];
        $this->assertSame('pagado', Payments::summarize(100, null, $pago(100))['status']);
        $this->assertSame('saldo_a_favor', Payments::summarize(100, null, $pago(150))['status']);
        $this->assertSame('sin_precio', Payments::summarize(null, null, $pago(150))['status']);
        $this->assertSame('pendiente', Payments::summarize(100, 50, [])['status']);
    }

    public function test_numeros_de_whatsapp(): void
    {
        $this->assertSame('51953119385', Contact::toWhatsappNumber('+51 953 119 385'));
        $this->assertSame('51953119385', Contact::toWhatsappNumber('953 119 385'));
        $this->assertSame('51953119385', Contact::toWhatsappNumber('953-119-385'));
        $this->assertSame('13055550100', Contact::toWhatsappNumber('+1 305 555 0100'));
        $this->assertSame('https://wa.me/51953119385?text=Hola%20AK', Contact::whatsappUrl('953119385', 'Hola AK'));
    }
}
