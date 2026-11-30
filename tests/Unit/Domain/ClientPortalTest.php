<?php

/**
 * Reglas de Mi Espacio AK: el WhatsApp vale completo (con o sin +51,
 * espacios o guiones) o solo con sus últimos 4 dígitos; y las etapas que ve
 * el cliente.
 */

namespace Tests\Unit\Domain;

use App\Domain\ClientPortal;
use PHPUnit\Framework\TestCase;

class ClientPortalTest extends TestCase
{
    public function test_whatsapp_completo_o_ultimos_4_digitos(): void
    {
        $registered = '+51 953 119 385';
        foreach (['953119385', '+51 953-119-385', '51953119385', '9385', ' 9 3 8 5 '] as $typed) {
            $this->assertTrue(ClientPortal::phoneMatches($registered, $typed), $typed);
        }
        foreach (['9384', '385', '953119384', '', 'hola', '119385'] as $typed) {
            $this->assertFalse(ClientPortal::phoneMatches($registered, $typed), $typed);
        }
        $this->assertFalse(ClientPortal::phoneMatches('', '0000'));
    }

    public function test_etapas(): void
    {
        $this->assertSame(0, ClientPortal::stepIndex('nueva'));
        $this->assertSame(3, ClientPortal::stepIndex('confirmada'));
        $this->assertSame(-1, ClientPortal::stepIndex('cancelada'));
    }
}
