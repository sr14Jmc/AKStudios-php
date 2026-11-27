<?php

/**
 * Pruebas de cotizaciones, reservas y pagos en el panel: cotización con
 * alternativas (precios del catálogo), cambio de estado, conversión en UNA
 * reserva, precio acordado, pagos con idempotencia y anulación.
 */

namespace Tests\Feature;

use App\Models\Client;
use App\Models\PaymentMovement;
use App\Models\QuoteRequest;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PanelCommercialTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(new \DateTimeImmutable('2026-11-26 10:00:00', new \DateTimeZone('America/Lima')));
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /** @return array<string, mixed> */
    private function staffQuote(array $overrides = []): array
    {
        return $overrides + [
            'clientMode' => 'nuevo',
            'fullName' => 'María Prueba',
            'phone' => '+51 988 111 222',
            'eventType' => 'Boda',
            'eventDate' => '2027-02-14',
            'validUntil' => '2026-12-11',
            'idempotencyKey' => (string) Str::uuid(),
            'options' => [
                ['label' => 'Básico', 'packageId' => 'estudio-mini', 'extras' => ['extra-usb' => '2', 'extra-reel' => '5'], 'discount' => '10'],
                ['label' => 'A medida', 'packageId' => 'personalizado', 'customName' => 'Cobertura total', 'customPrice' => '2,500', 'customDeliverables' => "Álbum\nVideo", 'discount' => ''],
            ],
        ];
    }

    private function webReservation(string $date = '2026-12-12'): ReservationRequest
    {
        $code = $this->postJson('/reservar-sesion', [
            'serviceId' => 'bodas', 'eventDate' => $date, 'fullName' => 'Cliente Web', 'phone' => '999 111 222', 'acceptsTerms' => true,
        ])->json('code');

        return ReservationRequest::query()->where('code', $code)->sole();
    }

    public function test_listas_y_pantallas_abren(): void
    {
        $this->webReservation();
        $this->get('/panel/cotizaciones')->assertOk()->assertSee('Nueva cotización');
        $this->get('/panel/cotizaciones/nueva')->assertOk()->assertSee('Cliente del directorio');
        $this->get('/panel/reservas?estado=nueva')->assertOk()->assertSee('AK-261126-001');
        $this->get('/panel')->assertSee('Reservas nuevas');
    }

    public function test_cotizacion_del_panel_con_alternativas(): void
    {
        $response = $this->post('/panel/cotizaciones', $this->staffQuote());
        $quote = QuoteRequest::query()->sole();
        $response->assertRedirect("/panel/cotizaciones/{$quote->id}");

        $this->assertSame('panel', $quote->source);
        $this->assertSame('AK-COT-2026-0001', $quote->code);
        [$basic, $custom] = $quote->options;
        // 150 + 2 USB (25) + reel (80, sin cantidad: 1) − 10 = 270; adelanto 50 %.
        $this->assertSame(27000, $basic['totalCents']);
        $this->assertSame(13500, $basic['depositCents']);
        $this->assertSame(250000, $custom['totalCents']);
        $this->assertSame(['Álbum', 'Video'], $custom['deliverables']);
        $this->assertSame(27000, $quote->snapshot['totalCents']);
        $this->assertSame('María Prueba', Client::query()->sole()->full_name);

        $this->get("/panel/cotizaciones/{$quote->id}")->assertOk()->assertSee('Alternativas (2)')->assertSee('S/ 2,500')->assertSee('wa.me/51988111222', false);
    }

    public function test_cotizacion_con_errores_vuelve_al_formulario(): void
    {
        $this->from('/panel/cotizaciones/nueva')->post('/panel/cotizaciones', $this->staffQuote([
            'fullName' => '', 'eventDate' => '2026-02-30',
            'options' => [['label' => 'X', 'packageId' => 'personalizado', 'customName' => '', 'customPrice' => 'abc']],
        ]))->assertRedirect('/panel/cotizaciones/nueva')
            ->assertSessionHasErrors(['fullName', 'eventDate', 'options.0.customName', 'options.0.customPrice']);

        // Descuento mayor que el precio.
        $this->post('/panel/cotizaciones', $this->staffQuote(['options' => [['label' => 'X', 'packageId' => 'estudio-mini', 'discount' => '999']]]))
            ->assertSessionHasErrors('options.0.discount');
        $this->assertSame(0, QuoteRequest::query()->count());
    }

    public function test_estado_y_conversion_en_una_sola_reserva(): void
    {
        $this->post('/panel/cotizaciones', $this->staffQuote());
        $quote = QuoteRequest::query()->sole();

        $this->put("/panel/cotizaciones/{$quote->id}/estado", ['status' => 'enviada', 'note' => 'Por WhatsApp'])->assertSessionHas('success');
        $this->put("/panel/cotizaciones/{$quote->id}/estado", ['status' => 'en_revision'])->assertSessionHas('success');
        $quote->update(['status' => 'cancelada']);
        $this->put("/panel/cotizaciones/{$quote->id}/estado", ['status' => 'enviada'])->assertSessionHas('error', fn ($m) => str_contains($m, 'No se puede pasar'));
        $quote->update(['status' => 'enviada']);

        // Solicitud web a medida (sin precio): al convertir lo pide.
        $code = $this->postJson('/cotizar', [
            'packageId' => 'personalizado', 'categoryId' => 'bodas', 'eventDate' => '2027-03-01', 'eventType' => 'Boda',
            'fullName' => 'Cliente Web', 'phone' => '999 111 222',
        ])->json('code');
        $web = QuoteRequest::query()->where('code', $code)->sole();
        $this->post("/panel/cotizaciones/{$web->id}/reserva", [])->assertSessionHasErrors('basePrice');
        $this->post("/panel/cotizaciones/{$web->id}/reserva", ['basePrice' => '3000'])->assertSessionHasNoErrors();
        $this->assertSame(300000, ReservationRequest::query()->sole()->pricing['totalCents']);
        ReservationRequest::query()->delete();

        $response = $this->post("/panel/cotizaciones/{$quote->id}/reserva", [
            'optionId' => 'op-1', 'keepExtrasSent' => '1', 'keepExtra' => ['extra-usb'], 'discount' => '5', 'surcharge' => '20', 'depositPercent' => '30', 'startTime' => '16:00',
        ]);
        $reservation = ReservationRequest::query()->sole();
        $response->assertRedirect("/panel/reservas/{$reservation->id}");
        // 150 + 2 USB = 200 − (10 + 5) + 20 = 205; adelanto 30 %.
        $this->assertSame(20500, $reservation->pricing['totalCents']);
        $this->assertSame(6150, $reservation->pricing['depositCents']);
        $this->assertSame('pendiente', $reservation->status);
        $this->assertSame('Sesiones en estudio', $reservation->service_name);
        $this->assertSame('aceptada', $quote->fresh()->status);
        $this->assertSame('op-1', $quote->fresh()->accepted_option_id);

        // Segunda conversión: rechazada.
        $this->post("/panel/cotizaciones/{$quote->id}/reserva", ['optionId' => 'op-1'])->assertSessionHas('error', 'Esta cotización ya tiene una reserva.');
        $this->assertSame(1, ReservationRequest::query()->count());
        $this->get("/panel/cotizaciones/{$quote->id}")->assertSee('Abrir la reserva');
    }

    public function test_conversion_respeta_cupos_salvo_excepcion_con_motivo(): void
    {
        foreach (range(1, 3) as $i) {
            $this->webReservation('2027-02-14');
        }
        $this->post('/panel/cotizaciones', $this->staffQuote());
        $quote = QuoteRequest::query()->sole();

        $this->post("/panel/cotizaciones/{$quote->id}/reserva", ['optionId' => 'op-1'])->assertSessionHas('error', 'Ese día ya tiene el máximo de reservas.');
        $this->post("/panel/cotizaciones/{$quote->id}/reserva", ['optionId' => 'op-1', 'override' => '1'])->assertSessionHasErrors('overrideReason');
        $this->post("/panel/cotizaciones/{$quote->id}/reserva", ['optionId' => 'op-1', 'override' => '1', 'overrideReason' => 'Boda de la familia, se atiende con dos equipos'])
            ->assertSessionHasNoErrors();
        $this->assertSame(4, ReservationRequest::query()->where('event_date', '2027-02-14')->count());
    }

    public function test_precio_pagos_y_anulacion(): void
    {
        $reservation = $this->webReservation();
        $this->get("/panel/reservas/{$reservation->id}")->assertOk()->assertSee('Esta solicitud llegó sin precio.')->assertSee('Sin precio acordado');

        $this->put("/panel/reservas/{$reservation->id}/precio", ['basePrice' => '1800', 'discount' => '100', 'surcharge' => '', 'depositPercent' => '50', 'note' => 'Cliente frecuente'])
            ->assertSessionHas('success');
        $reservation->refresh();
        $this->assertSame(170000, $reservation->pricing['totalCents']);
        $this->assertSame(85000, $reservation->pricing['depositCents']);

        $key = (string) Str::uuid();
        $payment = ['kind' => 'pago', 'amount' => '850', 'paidOn' => '2026-11-26', 'method' => 'yape', 'operationNumber' => '123', 'idempotencyKey' => $key];
        $this->post("/panel/reservas/{$reservation->id}/pagos", $payment)->assertSessionHas('success');
        $this->post("/panel/reservas/{$reservation->id}/pagos", $payment)->assertSessionHas('success'); // doble clic
        $this->assertSame(1, PaymentMovement::query()->count());

        $this->post("/panel/reservas/{$reservation->id}/pagos", ['kind' => 'pago', 'amount' => '0', 'paidOn' => '2026-12-01', 'method' => 'x'])
            ->assertSessionHasErrors(['amount', 'paidOn', 'method']);

        $this->get("/panel/reservas/{$reservation->id}")->assertSee('Pago parcial')->assertSee('S/ 850');

        $movement = PaymentMovement::query()->sole();
        $this->put("/panel/pagos/{$movement->id}/anular", ['reason' => 'x'])->assertSessionHasErrors('reason');
        $this->put("/panel/pagos/{$movement->id}/anular", ['reason' => 'Monto equivocado'])->assertSessionHas('success');
        $this->assertNotNull($movement->fresh()->voided_at);
        $this->put("/panel/pagos/{$movement->id}/anular", ['reason' => 'Otra vez'])->assertSessionHas('error', 'Ese movimiento ya estaba anulado.');

        // Reserva cancelada: solo reembolsos.
        $this->put("/panel/reservas/{$reservation->id}/estado", ['status' => 'cancelada'])->assertSessionHas('success');
        $this->post("/panel/reservas/{$reservation->id}/pagos", ['kind' => 'pago', 'amount' => '10', 'paidOn' => '2026-11-26', 'method' => 'yape'])
            ->assertSessionHas('error', 'La reserva está cancelada: solo se pueden registrar reembolsos.');
        $this->get("/panel/reservas/{$reservation->id}")->assertSee('Monto equivocado')->assertSee('Este estado es final');
    }

    public function test_busqueda_de_clientes(): void
    {
        Client::query()->create(['full_name' => 'José Ñúñez', 'phone' => '953 119 000', 'phone_key' => '953119000']);
        $this->getJson('/panel/clientes/buscar?q=jose nunez')->assertOk()->assertJsonPath('0.fullName', 'José Ñúñez');
        $this->getJson('/panel/clientes/buscar?q=953 119')->assertJsonCount(1);
        $this->getJson('/panel/clientes/buscar?q=x')->assertJsonCount(0);
    }
}
