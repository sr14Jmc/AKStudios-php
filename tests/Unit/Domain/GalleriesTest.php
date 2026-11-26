<?php

/** Pruebas de las reglas de galerías y selección (SPEC cap. 16-17). Mismos casos que `galleries.test.ts`. */

namespace Tests\Unit\Domain;

use App\Domain\Galleries;
use PHPUnit\Framework\TestCase;

class GalleriesTest extends TestCase
{
    public function test_solo_el_cliente_envia_y_el_estudio_reabre_con_motivo(): void
    {
        $this->assertFalse(Galleries::canChange('abierta', 'enviada'));
        $this->assertTrue(Galleries::canChange('enviada', 'en_edicion'));
        $this->assertTrue(Galleries::isReopening('enviada', 'abierta'));
        $this->assertFalse(Galleries::isReopening('borrador', 'abierta'));
        $this->assertFalse(Galleries::canChange('lista', 'abierta'));
    }

    public function test_cuando_ve_y_cuando_elige_el_cliente(): void
    {
        $this->assertFalse(Galleries::clientCanView('borrador'));
        $this->assertTrue(Galleries::clientCanView('lista'));
        $this->assertTrue(Galleries::clientCanPick('abierta'));
        $this->assertFalse(Galleries::clientCanPick('enviada'));
    }

    public function test_respeta_el_limite_del_paquete(): void
    {
        $this->assertTrue(Galleries::canPickMore(119, 120));
        $this->assertFalse(Galleries::canPickMore(120, 120));
        $this->assertTrue(Galleries::canPickMore(500, 0));
        $this->assertStringContainsString('al menos una', Galleries::selectionError(0, 10));
        $this->assertStringContainsString('quita 2', Galleries::selectionError(12, 10));
        $this->assertNull(Galleries::selectionError(10, 10));
    }

    public function test_la_clave_tiene_6_digitos(): void
    {
        $this->assertTrue(Galleries::isValidPin('042917'));
        $this->assertFalse(Galleries::isValidPin('4291'));
        $this->assertFalse(Galleries::isValidPin('12a456'));
    }
}
