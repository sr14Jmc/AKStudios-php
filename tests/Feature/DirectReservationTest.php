<?php

/**
 * Pruebas de la contratación directa (Panel → Reservas → Registrar
 * contratación): cliente nuevo o existente, precio acordado, adelanto con
 * su pago, saldo, cupos del calendario y doble envío.
 */

namespace Tests\Feature;

use App\Models\Client;
use App\Models\PaymentMovement;
use App\Models\ReservationRequest;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DirectReservationTest extends TestCase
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

    /** @return array<string, mixed> */
    private function form(array $overrides = []): array
    {
        return $overrides + [
            'clientMode' => 'nuevo',
            'fullName' => 'Rosa Directa',
            'phone' => '+51 977 555 444',
            'serviceId' => 'estudio',
            'packageId' => 'estudio-mini',
            'eventDate' => '2027-01-20',
            'total' => '1,800',
            'deposit' => '500',
            'paidOn' => '2026-11-25',
            'method' => 'yape',
            'operationNumber' => '12345',
            'status' => 'confirmada',
            'idempotencyKey' => (string) Str::uuid(),
        ];
    }

    public function test_pantalla_abre_con_el_cliente_elegido(): void
    {
        $client = Client::query()->create(['full_name' => 'Ana Existente', 'phone' => '+51 966 000 111', 'phone_key' => '966000111']);
        $this->get("/panel/reservas/nueva?cliente={$client->id}")->assertOk()->assertSee('Registrar contratación')->assertSee('Ana Existente');
        $this->get('/panel/reservas')->assertSee('Registrar contratación');
        $this->get("/panel/clientes/{$client->id}")->assertSee('/panel/reservas/nueva?cliente='.$client->id, false);
    }

    public function test_registra_reserva_cliente_y_adelanto_en_un_paso(): void
    {
        $response = $this->post('/panel/reservas', $this->form());
        $r = ReservationRequest::query()->sole();
        $response->assertRedirect("/panel/reservas/{$r->id}");

        $this->assertSame('confirmada', $r->status);
        $this->assertSame('Mini Estudio', $r->package_name);
        $this->assertSame(180000, $r->pricing['totalCents']);
        $this->assertSame(50000, $r->pricing['depositCents']);
        $client = Client::query()->where('full_name', 'Rosa Directa')->sole();
        $this->assertSame($client->id, $r->client_id);
        $this->assertNotNull($client->fresh()->client_code); // primer pago → código Cliente AK

        $payment = PaymentMovement::query()->sole();
        $this->assertSame([50000, 'yape', '12345'], [$payment->amount_cents, $payment->method, $payment->operation_number]);
        $summary = app(PaymentService::class)->summary($r);
        $this->assertSame(130000, $summary['balanceCents']);

        $this->get("/panel/reservas/{$r->id}")->assertOk()->assertSee('S/ 1,300', false);

        // Doble clic: mismo envío, no se duplica nada.
        $this->post('/panel/reservas', $this->form(['idempotencyKey' => $r->idempotency_key]))->assertRedirect("/panel/reservas/{$r->id}");
        $this->assertSame(1, ReservationRequest::query()->count());
        $this->assertSame(1, PaymentMovement::query()->count());
    }

    public function test_cliente_existente_sin_adelanto_y_a_medida(): void
    {
        $client = Client::query()->create(['full_name' => 'Ana Existente', 'phone' => '+51 966 000 111', 'phone_key' => '966000111']);
        $this->post('/panel/reservas', $this->form([
            'clientMode' => 'buscar', 'clientId' => $client->id, 'fullName' => '', 'phone' => '',
            'packageId' => '', 'detail' => 'Sesión de pareja en exteriores', 'deposit' => '', 'paidOn' => '', 'method' => '', 'status' => 'pendiente',
        ]))->assertSessionHasNoErrors();

        $r = ReservationRequest::query()->sole();
        $this->assertSame(['pendiente', $client->id, 'Ana Existente', 'Sesión de pareja en exteriores'], [$r->status, $r->client_id, $r->client_name, $r->package_name]);
        $this->assertSame(90000, $r->pricing['depositCents']); // 50 % esperado
        $this->assertSame(0, PaymentMovement::query()->count());
    }

    public function test_errores_vuelven_al_formulario(): void
    {
        $this->post('/panel/reservas', $this->form(['deposit' => '2000']))->assertSessionHasErrors('deposit');
        $this->post('/panel/reservas', $this->form(['total' => '']))->assertSessionHasErrors('total');
        $this->post('/panel/reservas', $this->form(['paidOn' => '2026-12-01']))->assertSessionHasErrors('paidOn');
        $this->post('/panel/reservas', $this->form(['packageId' => 'estudio-mini', 'serviceId' => 'bodas']))->assertSessionHasErrors('packageId');
        $this->post('/panel/reservas', $this->form(['clientMode' => 'buscar']))->assertSessionHasErrors('clientId');
        $this->assertSame(0, ReservationRequest::query()->count());
    }

    public function test_fecha_pasada_o_llena_solo_con_registrar_igual(): void
    {
        $this->post('/panel/reservas', $this->form(['eventDate' => '2026-10-10']))->assertSessionHas('error', 'La fecha del evento ya pasó.');
        $this->assertSame(0, ReservationRequest::query()->count());

        $this->post('/panel/reservas', $this->form(['eventDate' => '2026-10-10', 'override' => '1']))->assertSessionHasNoErrors();
        $this->assertSame('2026-10-10', substr((string) ReservationRequest::query()->sole()->event_date, 0, 10));
    }
}
