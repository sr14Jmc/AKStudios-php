<?php

/**
 * Mi Espacio AK (/mi-espacio-ak): el cliente entra con código + WhatsApp
 * (completo o últimos 4 dígitos), ve su reserva, pagos vigentes y galerías
 * visibles, entra a su galería sin otra clave, no ve lo de otros, el acceso
 * vence a las 24 horas y los intentos fallidos se limitan por IP y por código.
 */

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\PaymentMovement;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(new \DateTimeImmutable('2026-11-26 10:00:00', new \DateTimeZone('America/Lima')));
    }

    private function reservation(string $phone = '953 119 385', string $date = '2026-12-12'): ReservationRequest
    {
        $code = $this->postJson('/reservar-sesion', [
            'serviceId' => 'bodas', 'packageId' => 'boda-clasica', 'eventDate' => $date, 'fullName' => 'Rosa Huamán',
            'phone' => $phone, 'location' => 'Salón Real', 'acceptsTerms' => true,
        ])->assertCreated()->json('code');

        return ReservationRequest::query()->where('code', $code)->sole();
    }

    private function gallery(ReservationRequest $r, string $status, string $title = 'Boda de Rosa'): Gallery
    {
        return Gallery::query()->create([
            'reservation_id' => $r->id, 'client_id' => $r->client_id, 'title' => $title, 'selection_limit' => 0,
            'instructions' => '', 'delivery_url' => '', 'token' => Str::random(32), 'pin' => '123456', 'status' => $status,
        ]);
    }

    public function test_entra_con_ultimos_4_digitos_y_ve_su_espacio(): void
    {
        $r = $this->reservation();
        $r->update(['pricing' => ['totalCents' => 150000, 'depositCents' => 50000], 'status' => 'confirmada', 'client_message' => 'Nos vemos el sábado.']);
        PaymentMovement::query()->create(['reservation_id' => $r->id, 'kind' => 'pago', 'amount_cents' => 50000, 'paid_on' => '2026-11-20', 'method' => 'yape']);
        PaymentMovement::query()->create(['reservation_id' => $r->id, 'kind' => 'pago', 'amount_cents' => 99900, 'paid_on' => '2026-11-21', 'method' => 'plin', 'voided_at' => now()]);
        $open = $this->gallery($r, 'abierta');
        $this->gallery($r, 'borrador', 'Borrador oculto');

        $this->get('/mi-espacio-ak')->assertOk()->assertSee('Ingresa a tu espacio privado')->assertSee('noindex', false);
        $this->post('/mi-espacio-ak', ['code' => strtolower($r->code), 'phone' => '9385'])->assertRedirect('/mi-espacio-ak');

        $page = $this->get('/mi-espacio-ak')->assertOk();
        $page->assertSee('Hola, Rosa.')->assertSee('Nos vemos el sábado.')->assertSee($r->code)->assertSee('Boda Clásica')
            ->assertSee('Salón Real')->assertSee('Confirmada')
            ->assertSee('S/ 1,500')->assertSee('S/ 500')->assertSee('S/ 1,000')->assertSee('Yape')
            ->assertDontSee('Plin')->assertSee('Boda de Rosa')->assertSee('Elegir mis fotos')->assertDontSee('Borrador oculto');

        // Su galería se abre sin pedir la clave.
        $this->get("/mi-espacio-ak/galeria/{$open->id}")->assertRedirect("/galeria/{$open->token}");
        $this->get("/galeria/{$open->token}")->assertOk()->assertDontSee('Tu galería privada');

        // La galería de otra reserva no.
        $other = $this->gallery($this->reservation('988 777 666', '2026-12-13'), 'abierta', 'Ajena');
        $this->get("/mi-espacio-ak/galeria/{$other->id}")->assertNotFound();

        // Salir y vencer.
        $this->post('/mi-espacio-ak/salir')->assertRedirect('/mi-espacio-ak');
        $this->get('/mi-espacio-ak')->assertSee('Ingresa a tu espacio privado');
        $this->post('/mi-espacio-ak', ['code' => $r->code, 'phone' => '+51 953-119-385']);
        $this->get('/mi-espacio-ak')->assertSee('Hola, Rosa.');
        $this->travel(25)->hours();
        $this->get('/mi-espacio-ak')->assertSee('Ingresa a tu espacio privado');
    }

    public function test_datos_equivocados_y_limite_por_codigo(): void
    {
        $r = $this->reservation();
        $this->post('/mi-espacio-ak', ['code' => $r->code, 'phone' => '1111'])
            ->assertSessionHas('error', 'No encontramos una reserva con ese código y WhatsApp. Revisa los datos.');
        $this->post('/mi-espacio-ak', ['code' => 'AK-000000-999', 'phone' => '9385'])
            ->assertSessionHas('error', 'No encontramos una reserva con ese código y WhatsApp. Revisa los datos.');

        // 10 fallos sobre el mismo código desde IP distintas: el código se bloquea un rato.
        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$i}"])->post('/mi-espacio-ak', ['code' => $r->code, 'phone' => sprintf('%04d', $i)]);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])->post('/mi-espacio-ak', ['code' => $r->code, 'phone' => '9385'])
            ->assertSessionHas('error', 'Demasiados intentos. Espera unos minutos o escríbenos por WhatsApp.');
    }

    public function test_consulta_rapida_acepta_4_digitos_y_el_panel_guarda_el_mensaje(): void
    {
        $r = $this->reservation();
        $this->postJson('/reservar-sesion/consulta', ['code' => $r->code, 'phone' => '9385'])->assertOk()->assertJsonPath('reservation.code', $r->code);
        $this->postJson('/reservar-sesion/consulta', ['code' => $r->code, 'phone' => '93'])->assertStatus(422);
        $this->get('/reservar-sesion')->assertSee('WhatsApp o últimos 4 dígitos')->assertSee('Mi Espacio AK');

        $this->actingAs(User::factory()->create());
        $this->get("/panel/reservas/{$r->id}")->assertSee('Mi Espacio AK')->assertSee('Enviar acceso por WhatsApp');
        $this->put("/panel/reservas/{$r->id}/mensaje-cliente", ['clientMessage' => '  Tu sesión está confirmada.  '])->assertSessionHas('success');
        $this->assertSame('Tu sesión está confirmada.', $r->fresh()->client_message);
        $this->put("/panel/reservas/{$r->id}/mensaje-cliente", ['clientMessage' => ''])->assertSessionHas('success');
        $this->assertNull($r->fresh()->client_message);
    }
}
