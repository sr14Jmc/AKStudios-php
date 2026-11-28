<?php

/**
 * Pruebas de los documentos del panel: PDF de cotización y de constancia,
 * y contratos (borrador, código Cliente AK, aceptar con huella, anular y
 * rehacer con nueva versión, Ajustes → Contrato solo para administradores).
 */

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\PaymentMovement;
use App\Models\QuoteRequest;
use App\Models\ReservationRequest;
use App\Models\User;
use App\Services\ContractService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(new \DateTimeImmutable('2026-11-26 10:00:00', new \DateTimeZone('America/Lima')));
        $this->actingAs(User::factory()->create());
    }

    private function reservation(): ReservationRequest
    {
        $code = $this->postJson('/reservar-sesion', ['serviceId' => 'bodas', 'packageId' => 'boda-clasica', 'eventDate' => '2027-02-13', 'startTime' => '15:00', 'fullName' => 'Rosa Elena Huamán', 'phone' => '999 111 222', 'acceptsTerms' => true])->json('code');
        $r = ReservationRequest::query()->where('code', $code)->sole();
        $this->put("/panel/reservas/{$r->id}/precio", ['basePrice' => '1800', 'depositPercent' => '50']);

        return $r->fresh();
    }

    /** @return array<string, mixed> */
    private function contractInput(array $overrides = []): array
    {
        return $overrides + [
            'contractDate' => '2026-11-26', 'clientName' => 'Rosa Elena Huamán Torres', 'clientDocument' => '71 234.567', 'treatment' => 'la',
            'protagonists' => 'los novios', 'occasion' => 'su matrimonio', 'eventTitle' => 'BODA – PAQUETE BODA CLÁSICA',
            'eventDetails' => "Ceremonia: La Catedral\nRecepción: Salón", 'coverage' => '8 horas', 'startTime' => '15:00', 'endTime' => '23:00',
            'packageLabel' => 'Paquete Boda Clásica', 'services' => "Fotografía\nVideo", 'deliverables' => "Fotos editadas\nUSB",
            'videoFormat' => 'Online por enlace privado.', 'photoFormat' => 'Galería privada en jpg.', 'deadlines' => 'Fotos: 30 días hábiles.',
            'balanceMoment' => 'al terminar el evento', 'meal' => '1', 'referralProgram' => '1', 'extraClauses' => '',
        ];
    }

    public function test_pdf_de_cotizacion_y_constancia(): void
    {
        $code = $this->postJson('/cotizar', ['packageId' => 'boda-clasica', 'eventDate' => '2027-01-20', 'eventType' => 'Boda', 'fullName' => 'Rosa Huamán', 'phone' => '999 111 222'])->json('code');
        $quote = QuoteRequest::query()->where('code', $code)->sole();
        $this->get("/panel/cotizaciones/{$quote->id}")->assertSee('Ver PDF');
        $pdf = $this->get("/panel/cotizaciones/{$quote->id}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString("Cotizacion-{$code}.pdf", $pdf->headers->get('Content-Disposition'));

        $r = $this->reservation();
        $this->post("/panel/reservas/{$r->id}/pagos", ['kind' => 'pago', 'amount' => '900', 'paidOn' => '2026-11-26', 'method' => 'yape']);
        $m = PaymentMovement::query()->sole();
        $this->get("/panel/reservas/{$r->id}")->assertSee('Constancia PDF');
        $receipt = $this->get("/panel/pagos/{$m->id}/constancia")->assertOk();
        $this->assertStringContainsString("Constancia-{$r->code}-P1.pdf", $receipt->headers->get('Content-Disposition'));
    }

    public function test_contrato_borrador_aceptado_anulado_y_rehecho(): void
    {
        $r = $this->reservation();
        $this->get("/panel/reservas/{$r->id}")->assertSee('Preparar contrato');
        $this->get("/panel/reservas/{$r->id}/contrato")->assertOk()->assertSee('Falta el DNI del cliente.')->assertSee('PAQUETE BODA CLÁSICA');

        $this->put("/panel/reservas/{$r->id}/contrato", $this->contractInput(['services' => '', 'clientDocument' => '??']))
            ->assertSessionHasErrors(['services', 'clientDocument']);
        $this->put("/panel/reservas/{$r->id}/contrato", $this->contractInput())->assertSessionHas('contractSaved');

        $contract = Contract::query()->sole();
        $this->assertSame('AK-CTR-2026-0001', $contract->code);
        $this->assertSame('AK-2026-001', $contract->data['client']['code']);
        $this->assertSame(['Fotografía', 'Video'], $contract->data['services']);
        $this->assertSame(180000, $contract->data['payment']['totalCents']);
        // El nombre y el DNI oficiales pasan a la ficha.
        $this->assertSame('71234567', $r->client->fresh()->document_id);
        $this->assertSame('Rosa Elena Huamán Torres', $r->client->fresh()->full_name);

        $pdf = $this->get("/panel/contratos/{$contract->id}/pdf")->assertOk();
        $this->assertStringContainsString('Contrato-AK-CTR-2026-0001-Rosa-Elena.pdf', $pdf->headers->get('Content-Disposition'));

        $this->put("/panel/contratos/{$contract->id}/estado", ['status' => 'aceptado', 'note' => 'Adelanto por Yape'])->assertSessionHas('success');
        $contract->refresh();
        $this->assertSame(ContractService::hash($contract->data), $contract->data_hash);
        // Aceptado: bloqueado.
        $this->get("/panel/reservas/{$r->id}/contrato")->assertRedirect("/panel/reservas/{$r->id}");
        $this->put("/panel/reservas/{$r->id}/contrato", $this->contractInput())->assertSessionHas('error', 'El contrato ya fue aceptado. Anúlalo para rehacerlo.');

        $this->put("/panel/contratos/{$contract->id}/estado", ['status' => 'anulado'])->assertSessionHasErrors('note');
        $this->put("/panel/contratos/{$contract->id}/estado", ['status' => 'anulado', 'note' => 'Cambió el horario'])->assertSessionHas('success');
        $this->put("/panel/reservas/{$r->id}/contrato", $this->contractInput(['startTime' => '14:00']));
        $contract->refresh();
        $this->assertSame('borrador', $contract->status);
        $this->assertSame(2, $contract->version);
        $this->assertSame('AK-2026-001', $contract->data['client']['code']);
        $this->get("/panel/reservas/{$r->id}")->assertSee('AK-CTR-2026-0001')->assertSee('v2');
    }

    public function test_contrato_exige_precio_acordado(): void
    {
        $code = $this->postJson('/reservar-sesion', ['serviceId' => 'bodas', 'eventDate' => '2027-02-20', 'fullName' => 'Luis Paz', 'phone' => '988 111 222', 'acceptsTerms' => true])->json('code');
        $r = ReservationRequest::query()->where('code', $code)->sole();
        $this->get("/panel/reservas/{$r->id}/contrato")->assertSee('Ir a la reserva a definir el precio acordado');
        $this->put("/panel/reservas/{$r->id}/contrato", $this->contractInput())->assertSessionHas('error', 'Primero define el precio acordado de la reserva.');
    }

    public function test_ajustes_del_contrato_solo_administradores(): void
    {
        $this->get('/panel/contrato')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());
        $this->get('/panel/contrato')->assertOk()->assertSee('Jhamil Saul Mendoza Cotrina');
        $this->put('/panel/contrato', [
            'place' => 'Perú', 'representative' => 'Representante Prueba', 'representativeDocument' => '12345678', 'address' => 'Calle 1',
            'phone' => '+51 900 000 000', 'email' => '', 'contacts' => [['name' => 'Ana', 'phone' => '900', 'email' => ''], ['name' => '', 'phone' => '', 'email' => '']],
            'videoFormat' => 'Enlace privado de descarga.', 'photoFormat' => 'Galería privada en jpg.', 'deadlines' => "Fotos: 30 días.\nVideo: 30 días.",
            'balanceMoment' => 'al terminar el evento',
        ])->assertSessionHas('success');
        $s = app(ContractService::class)->settings();
        $this->assertSame('12345678', $s['representativeDocument']);
        $this->assertCount(1, $s['contacts']);
        $this->assertSame(['Fotos: 30 días.', 'Video: 30 días.'], $s['deadlines']);
    }
}
