<?php

/**
 * Reglas de los vales: por qué no se puede canjear (no existe, inactivo,
 * vencido, agotado, de otro servicio), su estado en la lista y el código
 * sugerido.
 */

namespace Tests\Unit\Domain;

use App\Domain\Vouchers;
use PHPUnit\Framework\TestCase;

class VouchersTest extends TestCase
{
    private const TODAY = '2026-11-30';

    private function voucher(array $overrides = []): array
    {
        return $overrides + ['active' => true, 'expiresOn' => null, 'maxUses' => 1, 'serviceId' => null, 'serviceName' => null];
    }

    public function test_motivos_para_no_canjear(): void
    {
        $this->assertNull(Vouchers::problem($this->voucher(), 0, self::TODAY, 'bodas'));
        $this->assertNull(Vouchers::problem($this->voucher(['expiresOn' => '2026-11-30']), 0, self::TODAY, 'bodas'), 'vence hoy: aún vale');
        $this->assertStringContainsString('no existe', Vouchers::problem(null, 0, self::TODAY, 'bodas'));
        $this->assertStringContainsString('no está activo', Vouchers::problem($this->voucher(['active' => false]), 0, self::TODAY, 'bodas'));
        $this->assertSame('Ese vale venció el domingo, 29 de noviembre de 2026.', Vouchers::problem($this->voucher(['expiresOn' => '2026-11-29']), 0, self::TODAY, 'bodas'));
        $this->assertSame('Ese vale ya fue canjeado.', Vouchers::problem($this->voucher(), 1, self::TODAY, 'bodas'));
        $this->assertNull(Vouchers::problem($this->voucher(['maxUses' => 3]), 2, self::TODAY, 'bodas'));
        $this->assertSame('Ese vale es para Infantil. Elige ese servicio.', Vouchers::problem($this->voucher(['serviceId' => 'infantil', 'serviceName' => 'Infantil']), 0, self::TODAY, 'bodas'));
    }

    public function test_estado_en_la_lista(): void
    {
        $this->assertSame('Disponible', Vouchers::status(true, null, 0, 1, self::TODAY));
        $this->assertSame('Canjeado', Vouchers::status(true, null, 1, 1, self::TODAY));
        $this->assertSame('Agotado', Vouchers::status(true, null, 5, 5, self::TODAY));
        $this->assertSame('Vencido', Vouchers::status(true, '2026-11-01', 0, 1, self::TODAY));
        $this->assertSame('Desactivado', Vouchers::status(false, null, 0, 1, self::TODAY));
    }

    public function test_codigo_sugerido_y_formato(): void
    {
        $code = Vouchers::suggestCode();
        $this->assertMatchesRegularExpression('/^AK-[A-HJ-KM-NP-Z2-9]{6}$/', $code);
        $this->assertMatchesRegularExpression(Vouchers::PATTERN, $code);
        $this->assertSame('AK 2026-15', Vouchers::normalize('  ak   2026-15 '));
    }
}
