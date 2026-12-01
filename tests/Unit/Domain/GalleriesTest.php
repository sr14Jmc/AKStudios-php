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

    public function test_lee_la_lista_que_escribe_el_cliente(): void
    {
        $this->assertSame(['3', '8', '12', '30', '31', '32', 'IMG_2045', 'DSC-0045.jpg'],
            Galleries::parseSelection("3, 8; 12\n30-32 IMG_2045, DSC-0045.jpg"));
        // Rangos escritos con palabras, ceros a la izquierda, "N°", repetidos y palabras sueltas.
        $this->assertSame(['10', '11', '12', '20', '21', '7', '5'], Galleries::parseSelection('Las fotos 10 a 12, la 20 al 21, N°7, #0005 y 12 otra vez.'));
        $this->assertSame(['40', '41'], Galleries::parseSelection('40–41'));
        $this->assertSame([], Galleries::parseSelection('  ninguna  '));
        $this->assertSame([], Galleries::parseSelection(null));
        // Un rango absurdo no explota: queda como texto.
        $this->assertSame(['1-99999'], Galleries::parseSelection('1-99999'));
        $this->assertCount(Galleries::MAX_WRITTEN_ITEMS, Galleries::parseSelection(implode(',', range(1, 5000))));
    }

    public function test_la_clave_tiene_6_digitos(): void
    {
        $this->assertTrue(Galleries::isValidPin('042917'));
        $this->assertFalse(Galleries::isValidPin('4291'));
        $this->assertFalse(Galleries::isValidPin('12a456'));
    }
}
