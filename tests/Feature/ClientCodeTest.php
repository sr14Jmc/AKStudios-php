<?php

/**
 * Código Cliente AK (programa de beneficios del contrato): se asigna solo con
 * el primer pago (AK-2026-001, correlativo por año) o a mano desde la ficha,
 * se conserva, se ve en el panel y en Mi Espacio AK, y quien reserva puede
 * indicar el código de quien lo recomendó (debe existir y no ser el suyo).
 */

namespace Tests\Feature;

use App\Models\Client;
use App\Models\QuoteRequest;
use App\Models\RequestEvent;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(new \DateTimeImmutable('2026-11-26 10:00:00', new \DateTimeZone('America/Lima')));
    }

    private function book(string $name, string $phone, string $date, array $extra = [])
    {
        return $this->postJson('/reservar-sesion', $extra + [
            'serviceId' => 'bodas', 'eventDate' => $date, 'fullName' => $name, 'phone' => $phone, 'acceptsTerms' => true,
        ]);
    }

    private function pay(ReservationRequest $r, string $kind = 'pago'): void
    {
        $this->post("/panel/reservas/{$r->id}/pagos", ['kind' => $kind, 'amount' => '100', 'paidOn' => '2026-11-26', 'method' => 'yape'])
            ->assertSessionHasNoErrors();
    }

    public function test_primer_pago_asigna_el_codigo_y_se_conserva(): void
    {
        $rosa = ReservationRequest::query()->where('code', $this->book('Rosa Huamán', '953 119 385', '2026-12-12')->json('code'))->sole();
        $luis = ReservationRequest::query()->where('code', $this->book('Luis Paredes', '988 777 666', '2026-12-13')->json('code'))->sole();
        $this->actingAs(User::factory()->create());

        $this->get("/panel/clientes/{$rosa->client_id}")->assertSee('Aún no tiene código')->assertSee('Asignar código ahora');
        $this->pay($rosa);
        $this->assertSame('AK-2026-001', Client::query()->find($rosa->client_id)->client_code);
        $this->assertTrue(RequestEvent::query()->where('note', 'Código Cliente AK asignado: AK-2026-001.')->exists());
        $this->pay($rosa);
        $this->assertSame('AK-2026-001', Client::query()->find($rosa->client_id)->client_code, 'se conserva');

        // A mano desde la ficha: el siguiente correlativo.
        $this->post("/panel/clientes/{$luis->client_id}/codigo")->assertSessionHas('success', 'Código Cliente AK asignado: AK-2026-002.');
        $this->get('/panel/clientes')->assertSee('AK-2026-001')->assertSee('AK-2026-002');
        $this->get('/panel/clientes?q=ak-2026-002')->assertSee('Luis Paredes')->assertDontSee('Rosa Huamán');
        $this->get("/panel/clientes/{$rosa->client_id}")->assertSee('Recomendaciones · 0');

        // En Mi Espacio AK.
        auth()->logout();
        $this->post('/mi-espacio-ak', ['code' => $rosa->code, 'phone' => '9385']);
        $this->get('/mi-espacio-ak')->assertSee('Tu código de cliente')->assertSee('AK-2026-001');
    }

    public function test_reservar_con_codigo_de_quien_recomienda(): void
    {
        $rosa = ReservationRequest::query()->where('code', $this->book('Rosa Huamán', '953 119 385', '2026-12-12')->json('code'))->sole();
        $this->actingAs(User::factory()->create());
        $this->post("/panel/clientes/{$rosa->client_id}/codigo");
        auth()->logout();

        $this->get('/reservar-sesion')->assertSee('¿Te recomendó un Cliente AK?');
        $this->book('Ana Torres', '977 555 444', '2026-12-14', ['referralCode' => 'AK-2026-999'])
            ->assertStatus(422)->assertJsonPath('fields.referralCode', 'No encontramos ese código Cliente AK. Revísalo con quien te recomendó.');
        $this->book('Ana Torres', '977 555 444', '2026-12-14', ['referralCode' => 'hola'])->assertStatus(422);
        $this->book('Rosa Huamán', '953-119-385', '2026-12-14', ['referralCode' => 'AK-2026-001'])
            ->assertStatus(422)->assertJsonPath('fields.referralCode', 'Ese es tu propio código: compártelo con quien quieras recomendar.');

        $code = $this->book('Ana Torres', '977 555 444', '2026-12-14', ['referralCode' => ' ak-2026-001 '])->assertCreated()->json('code');
        $ana = ReservationRequest::query()->where('code', $code)->sole();
        $this->assertSame('AK-2026-001', $ana->referral_code);
        $this->assertTrue(RequestEvent::query()->where('note', 'Solicitud web · recomendado por AK-2026-001')->exists());

        $this->actingAs(User::factory()->create());
        $this->get("/panel/reservas/{$ana->id}")->assertSee('Recomendado por')->assertSee('Rosa Huamán · AK-2026-001');
        $this->get("/panel/clientes/{$rosa->client_id}")->assertSee('Recomendaciones · 1')->assertSee('Ana Torres');
    }

    public function test_cotizar_con_codigo_de_quien_recomienda_y_pasa_a_la_reserva(): void
    {
        $rosa = ReservationRequest::query()->where('code', $this->book('Rosa Huamán', '953 119 385', '2026-12-12')->json('code'))->sole();
        $this->actingAs(User::factory()->create());
        $this->post("/panel/clientes/{$rosa->client_id}/codigo");
        auth()->logout();

        $quote = fn (string $phone, array $extra = []) => $this->postJson('/cotizar', $extra + [
            'packageId' => 'personalizado', 'categoryId' => 'bodas', 'eventDate' => '2027-03-01', 'eventType' => 'Boda',
            'fullName' => 'Mario Quispe', 'phone' => $phone,
        ]);
        $quote('977 000 111', ['referralCode' => 'AK-2026-777'])->assertStatus(422)
            ->assertJsonPath('fields.referralCode', 'No encontramos ese código Cliente AK. Revísalo con quien te recomendó.');
        $quote('977 000 111', ['referralCode' => 'AK-26'])->assertStatus(422)
            ->assertJsonPath('fields.referralCode', 'El código Cliente AK tiene la forma AK-2026-001');
        $quote('953119385', ['referralCode' => 'AK-2026-001'])->assertStatus(422)
            ->assertJsonPath('fields.referralCode', 'Ese es tu propio código: compártelo con quien quieras recomendar.');
        $code = $quote('977 000 111', ['referralCode' => 'ak-2026-001'])->assertCreated()->json('code');
        $q = QuoteRequest::query()->where('code', $code)->sole();
        $this->assertSame('AK-2026-001', $q->referral_code);
        $this->assertTrue(RequestEvent::query()->where('note', 'Solicitud web · recomendado por AK-2026-001')->exists());

        $this->actingAs(User::factory()->create());
        $this->get("/panel/cotizaciones/{$q->id}")->assertSee('Recomendado por')->assertSee('Rosa Huamán · AK-2026-001');
        $this->get("/panel/clientes/{$rosa->client_id}")->assertSee('Recomendaciones · 1')->assertSee('Mario Quispe')->assertSee($code);

        // Al convertirla, la reserva hereda el código y no se cuenta dos veces.
        $this->post("/panel/cotizaciones/{$q->id}/reserva", ['basePrice' => '3000'])->assertSessionHasNoErrors();
        $res = ReservationRequest::query()->where('quote_id', $q->id)->sole();
        $this->assertSame('AK-2026-001', $res->referral_code);
        $this->get("/panel/clientes/{$rosa->client_id}")->assertSee('Recomendaciones · 1')->assertSee($res->code)->assertDontSee($code);
    }
}
