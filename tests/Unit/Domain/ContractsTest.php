<?php

/**
 * Pruebas de la plantilla de contrato: numeración, cláusulas opcionales,
 * trato "la/el cliente" y montos. Mismos casos que `contracts.test.ts`.
 */

namespace Tests\Unit\Domain;

use App\Domain\Contracts;
use PHPUnit\Framework\TestCase;

class ContractsTest extends TestCase
{
    /** Contrato de prueba (datos ficticios). */
    private function data(array $over = []): array
    {
        return array_replace_recursive([
            'contractDate' => '2026-10-30',
            'place' => 'Perú',
            'studio' => [
                'name' => 'AK JhamilMc Studios', 'tagline' => 'Fotografía que cuenta historias', 'representative' => 'Representante de Prueba',
                'representativeDocument' => '00000000', 'address' => 'Dirección de prueba', 'phone' => '+51 900 000 000', 'email' => 'estudio@correo.com', 'contacts' => [],
            ],
            'client' => ['name' => 'María Prueba', 'document' => '11111111', 'treatment' => 'la', 'code' => 'AK-2026-001'],
            'protagonists' => 'los novios',
            'occasion' => 'su matrimonio',
            'event' => ['title' => 'MATRIMONIO – PAQUETE BÁSICO DE BODA', 'date' => '2026-11-27', 'details' => ['Ceremonia religiosa: La Catedral'], 'coverage' => '5 horas', 'startTime' => null, 'endTime' => null],
            'packageLabel' => 'Paquete básico de boda',
            'services' => ['1 fotógrafo', '1 videógrafo'],
            'deliverables' => ['120 fotos digitales editadas'],
            'delivery' => ['videoFormat' => Contracts::DEFAULT_TEXTS['videoFormat'], 'photoFormat' => Contracts::DEFAULT_TEXTS['photoFormat'], 'deadlines' => Contracts::DEFAULT_TEXTS['deadlines']],
            'payment' => ['totalCents' => 90_000, 'depositPercent' => 50, 'depositCents' => 45_000, 'balanceCents' => 45_000, 'balanceMoment' => Contracts::DEFAULT_TEXTS['balanceMoment']],
            'options' => ['meal' => true, 'referralProgram' => true, 'extraClauses' => ''],
        ], $over);
    }

    private function text(array $data): string
    {
        return json_encode(Contracts::clauses($data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function test_mantiene_las_11_clausulas_en_orden(): void
    {
        $clauses = Contracts::clauses($this->data());
        $this->assertSame(['PRIMERO', 'SEGUNDO', 'TERCERO', 'CUARTO', 'QUINTO', 'SEXTO', 'SÉPTIMO', 'OCTAVO', 'NOVENO', 'DÉCIMO', 'UNDÉCIMO'], array_column($clauses, 'ordinal'));
        $this->assertSame('CLÁUSULAS DE INCUMPLIMIENTO POR PARTE DE LA CLIENTE:', $clauses[6]['title']);
        $this->assertSame('Cláusula sobre el uso de luces láser en eventos', $clauses[8]['title']);
    }

    public function test_pone_montos_codigo_y_datos(): void
    {
        $t = $this->text($this->data());
        $this->assertStringContainsString('la suma de **S/ 900**', $t);
        $this->assertStringContainsString('Un adelanto del 50% del total presupuestado (S/ 450)', $t);
        $this->assertStringContainsString('(S/ 90)', $t);
        $this->assertStringContainsString('equivalente a S/ 180', $t);
        $this->assertStringContainsString('**AK-2026-001**', $t);
        $this->assertStringContainsString('En Perú, con fecha 30 de octubre del 2026', Contracts::opening($this->data()));
        $this->assertSame('Horario de cobertura: 5 horas (de ________ a ________)', Contracts::coverageLine($this->data()['event']));
    }

    public function test_sin_comida_ni_programa_la_numeracion_se_corre(): void
    {
        $clauses = Contracts::clauses($this->data(['options' => ['meal' => false, 'referralProgram' => false, 'extraClauses' => 'Cláusula extra.']]));
        $this->assertCount(10, $clauses);
        $this->assertSame(['NOVENO', 'CLÁUSULAS ADICIONALES:'], [$clauses[8]['ordinal'], $clauses[8]['title']]);
        $this->assertSame('DÉCIMO', $clauses[9]['ordinal']);
        $this->assertStringNotContainsString('comida', json_encode($clauses, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function test_el_cliente_y_pago_total(): void
    {
        $t = $this->text($this->data(['client' => ['treatment' => 'el'], 'payment' => ['depositPercent' => 100, 'depositCents' => 90_000, 'balanceCents' => 0]]));
        $this->assertStringContainsString('POR PARTE DEL CLIENTE', $t);
        $this->assertStringContainsString('El cliente reconoce y acepta', $t);
        $this->assertStringContainsString('El pago total (S/ 900) se realiza al momento de formalizar', $t);
    }

    public function test_fechas_codigos_y_frases_por_defecto(): void
    {
        $this->assertSame('5 de enero del 2026', Contracts::longDate('2026-01-05'));
        $this->assertSame('AK-2026-007', Contracts::clientCode(2026, 7));
        $this->assertSame('AK-CTR-2026-0001', Contracts::contractCode(2026, 1));
        $this->assertSame(['protagonists' => 'los novios', 'occasion' => 'su matrimonio'], Contracts::defaultsFor('Boda', 'la'));
        $this->assertSame('su evento', Contracts::defaultsFor('Eventos', 'el')['occasion']);
        $this->assertSame('texto', Contracts::plainText('**texto**'));
    }
}
