<?php

/**
 * Pruebas del cotizador (/cotizar) y de la reserva (/reservar-sesion):
 * el precio lo recalcula el servidor, los códigos son correlativos, no se
 * duplica con la misma clave, se respetan cupos, bloqueos y plazos, y la
 * consulta pública no revela datos personales.
 */

namespace Tests\Feature;

use App\Models\CalendarBlock;
use App\Models\Client;
use App\Models\Package;
use App\Models\QuoteRequest;
use App\Models\RequestEvent;
use App\Models\ReservationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PublicRequestsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        // Jueves 26 de noviembre de 2026, 10:00 en Lima.
        $this->travelTo(new \DateTimeImmutable('2026-11-26 10:00:00', new \DateTimeZone('America/Lima')));
    }

    /** @return array<string, mixed> */
    private function quote(array $overrides = []): array
    {
        return $overrides + [
            'packageId' => 'estudio-mini',
            'categoryId' => 'estudio',
            'extras' => [['extraId' => 'extra-usb', 'quantity' => 2], ['extraId' => 'extra-reel', 'quantity' => 9], ['extraId' => 'no-existe', 'quantity' => 1]],
            'eventDate' => '2026-12-20',
            'eventType' => 'Sesión familiar',
            'fullName' => 'Persona de Prueba',
            'phone' => '+51 999 111 222',
            'email' => 'prueba@example.com',
            'website' => '',
        ];
    }

    /** @return array<string, mixed> */
    private function reservation(array $overrides = []): array
    {
        return $overrides + [
            'serviceId' => 'bodas',
            'packageId' => null,
            'eventDate' => '2026-12-12',
            'startTime' => '16:00',
            'fullName' => 'Persona de Prueba',
            'phone' => '999 111 222',
            'acceptsTerms' => true,
        ];
    }

    public function test_las_paginas_se_muestran_con_la_seleccion_de_la_url(): void
    {
        $this->get('/cotizar?paquete=estudio-esencia')->assertOk()
            ->assertSee('Arma tu cobertura')
            // @js codifica las comillas como barra + u0022.
            ->assertSee(str_replace('"', chr(92).'u0022', 'packageId":"estudio-esencia'), false)
            ->assertSee('Propuesta a medida');
        $this->get('/reservar-sesion?servicio=bodas')->assertOk()
            ->assertSee('Encuentra tu fecha ideal')
            ->assertSee('Noviembre 2026')
            ->assertSee(str_replace('"', chr(92).'u0022', 'serviceId":"bodas'), false)
            ->assertSee('Consulta tu reserva');
    }

    public function test_cotizacion_recalcula_el_precio_en_el_servidor(): void
    {
        $this->postJson('/cotizar', $this->quote(['totalCents' => 1]))
            ->assertCreated()
            ->assertJson(['status' => 'saved', 'code' => 'AK-COT-2026-0001', 'duplicate' => false]);

        $quote = QuoteRequest::query()->sole();
        // 150 + 2 USB (25 c/u) + reel (80, sin cantidad: vale 1) = 280; adelanto 50 %.
        $this->assertSame(28000, $quote->snapshot['totalCents']);
        $this->assertSame(14000, $quote->snapshot['depositCents']);
        $this->assertSame(['extra-reel', 'extra-usb'], collect($quote->snapshot['extras'])->pluck('id')->sort()->values()->all());
        $this->assertSame('en_revision', $quote->status);
        $this->assertSame('estudio', $quote->category_id);
        $this->assertSame('999111222', Client::query()->sole()->phone_key);
        $this->assertSame('Solicitud web', RequestEvent::query()->sole()->note);

        $this->postJson('/cotizar', $this->quote())->assertJson(['code' => 'AK-COT-2026-0002']);
    }

    public function test_la_misma_clave_no_duplica(): void
    {
        $key = (string) Str::uuid();
        $this->postJson('/cotizar', $this->quote(['idempotencyKey' => $key]))->assertCreated();
        $this->postJson('/cotizar', $this->quote(['idempotencyKey' => $key]))->assertOk()->assertJson(['duplicate' => true, 'code' => 'AK-COT-2026-0001']);
        $this->assertSame(1, QuoteRequest::query()->count());
    }

    public function test_propuesta_a_medida_sin_precio(): void
    {
        $this->postJson('/cotizar', $this->quote(['packageId' => 'personalizado', 'categoryId' => 'bodas', 'extras' => []]))->assertCreated();
        $quote = QuoteRequest::query()->sole();
        $this->assertNull($quote->package_id);
        $this->assertNull($quote->snapshot['totalCents']);
        $this->assertSame('Bodas', $quote->snapshot['categoryName']);
    }

    public function test_cotizacion_con_errores(): void
    {
        $this->postJson('/cotizar', $this->quote(['fullName' => 'A', 'phone' => 'abc', 'eventDate' => '2026-02-30']))
            ->assertStatus(422)
            ->assertJsonPath('status', 'invalid')
            ->assertJsonPath('fields.fullName', 'Escribe tu nombre completo')
            ->assertJsonPath('fields.phone', 'Escribe un número de WhatsApp válido')
            ->assertJsonPath('fields.eventDate', 'Elige una fecha válida');
        // Campo trampa lleno: es un robot.
        $this->postJson('/cotizar', $this->quote(['website' => 'http://spam']))->assertStatus(422);
        // Fecha pasada.
        $this->postJson('/cotizar', $this->quote(['eventDate' => '2026-11-25']))->assertStatus(400)->assertJsonPath('fields.eventDate', 'Elige otra fecha');
        // Paquete que ya no se ofrece.
        Package::query()->whereKey('estudio-mini')->update(['active' => false]);
        $this->postJson('/cotizar', $this->quote())->assertStatus(400)->assertJsonPath('fields.packageId', 'Paquete no disponible');
        $this->assertSame(0, QuoteRequest::query()->count());
    }

    public function test_reserva_registrada_con_codigo_del_dia(): void
    {
        $this->postJson('/reservar-sesion', $this->reservation(['packageId' => 'estudio-mini']))
            ->assertCreated()
            ->assertJson(['status' => 'saved', 'code' => 'AK-261126-001']);
        $reservation = ReservationRequest::query()->sole();
        $this->assertSame('nueva', $reservation->status);
        $this->assertSame('Bodas', $reservation->service_name);
        // Un paquete de otro servicio no se guarda.
        $this->assertNull($reservation->package_id);

        $this->postJson('/reservar-sesion', $this->reservation(['eventDate' => '2026-12-13']))->assertJson(['code' => 'AK-261126-002']);
        // Misma persona (mismo teléfono con otro formato): una sola ficha.
        $this->assertSame(1, Client::query()->count());
    }

    public function test_reserva_respeta_cupos_bloqueos_y_plazos(): void
    {
        foreach (range(1, 3) as $i) {
            $this->postJson('/reservar-sesion', $this->reservation())->assertCreated();
        }
        $this->postJson('/reservar-sesion', $this->reservation())
            ->assertStatus(409)->assertJsonPath('fields.eventDate', 'Día sin cupos');
        // Una cancelada libera el cupo.
        ReservationRequest::query()->first()->update(['status' => 'cancelada']);
        $this->postJson('/reservar-sesion', $this->reservation())->assertCreated();

        CalendarBlock::query()->create(['date' => '2026-12-24', 'reason' => 'Feriado']);
        $this->postJson('/reservar-sesion', $this->reservation(['eventDate' => '2026-12-24']))->assertStatus(409)->assertJsonPath('fields.eventDate', 'Día no disponible');
        $this->postJson('/reservar-sesion', $this->reservation(['eventDate' => '2026-11-20']))->assertStatus(400);
        $this->postJson('/reservar-sesion', $this->reservation(['eventDate' => '2027-08-01']))->assertStatus(400);
        $this->postJson('/reservar-sesion', $this->reservation(['acceptsTerms' => false, 'serviceId' => 'no-existe']))
            ->assertStatus(422)->assertJsonPath('fields.acceptsTerms', 'Debes aceptar las condiciones para enviar');

        $month = $this->getJson('/reservar-sesion/disponibilidad?mes=2026-12')->assertOk()->json('days');
        $this->assertSame('ocupado', collect($month)->firstWhere('date', '2026-12-12')['status']);
        $this->assertSame('bloqueado', collect($month)->firstWhere('date', '2026-12-24')['status']);
        $this->getJson('/reservar-sesion/disponibilidad?mes=2026-10')->assertStatus(422);
        $this->getJson('/reservar-sesion/disponibilidad?mes=hola')->assertStatus(422);
    }

    public function test_reserva_con_canje_de_vale(): void
    {
        $this->get('/reservar-sesion')->assertSee('Canjear vale')->assertSee('Código del vale');

        // Sin código (o con un código raro) no se registra.
        $this->postJson('/reservar-sesion', $this->reservation(['packageId' => 'canje-vale']))
            ->assertStatus(422)->assertJsonPath('fields.voucherCode', 'Escribe el código de tu vale (letras y números)');
        $this->postJson('/reservar-sesion', $this->reservation(['packageId' => 'canje-vale', 'voucherCode' => '<script>']))
            ->assertStatus(422);

        \App\Models\Voucher::query()->create(['code' => 'AK 2026-015', 'description' => 'Sorteo', 'max_uses' => 1]);
        $code = $this->postJson('/reservar-sesion', $this->reservation(['packageId' => 'canje-vale', 'voucherCode' => '  ak  2026-015 ']))
            ->assertCreated()->json('code');
        $r = ReservationRequest::query()->sole();
        $this->assertSame([null, 'Canje de vale', 'AK 2026-015'], [$r->package_id, $r->package_name, $r->voucher_code]);
        $this->assertTrue(RequestEvent::query()->where('note', 'Solicitud web · canje de vale AK 2026-015')->exists());
        $this->postJson('/reservar-sesion/consulta', ['code' => $code, 'phone' => '999111222'])->assertJsonPath('reservation.packageName', 'Canje de vale');

        // Con un paquete normal el código del vale se ignora.
        $this->postJson('/reservar-sesion', $this->reservation(['packageId' => 'boda-clasica', 'voucherCode' => 'X1X', 'eventDate' => '2026-12-13']))->assertCreated();
        $this->assertNull(ReservationRequest::query()->where('event_date', '2026-12-13')->value('voucher_code'));
    }

    public function test_consulta_de_reserva_sin_datos_personales(): void
    {
        $code = $this->postJson('/reservar-sesion', $this->reservation(['location' => 'Salón privado']))->json('code');

        $found = $this->postJson('/reservar-sesion/consulta', ['code' => strtolower($code), 'phone' => '+51 999-111-222'])
            ->assertOk()
            ->assertJsonPath('reservation.statusLabel', 'Recibida')
            ->assertJsonPath('reservation.eventDate', '2026-12-12')
            ->json('reservation');
        $this->assertSame(['code', 'status', 'statusLabel', 'eventDate', 'serviceName', 'packageName', 'updatedAt'], array_keys($found));

        $this->postJson('/reservar-sesion/consulta', ['code' => $code, 'phone' => '988 777 666'])
            ->assertNotFound()->assertJsonPath('message', 'No encontramos una reserva con ese código y WhatsApp. Revisa los datos.');
        $this->postJson('/reservar-sesion/consulta', ['code' => 'XX-1', 'phone' => '999111222'])
            ->assertStatus(422)->assertJsonPath('fields.code', 'El código tiene la forma AK-261030-001');
    }
}
