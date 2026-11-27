<?php

/**
 * Pruebas de clientes y calendario en el panel: directorio con búsqueda y
 * segmentos, ficha 360° con totales y posibles duplicados, alta y edición;
 * calendario con cupos, bloqueo de días y reglas de disponibilidad que la
 * web usa enseguida.
 */

namespace Tests\Feature;

use App\Models\CalendarBlock;
use App\Models\Client;
use App\Models\ReservationRequest;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelClientsCalendarTest extends TestCase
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

    private function reserve(string $date, string $phone = '999 111 222', string $name = 'Ana Pérez'): ReservationRequest
    {
        $code = $this->postJson('/reservar-sesion', [
            'serviceId' => 'bodas', 'eventDate' => $date, 'fullName' => $name, 'phone' => $phone, 'acceptsTerms' => true,
        ])->json('code');

        return ReservationRequest::query()->where('code', $code)->sole();
    }

    public function test_directorio_busqueda_y_ficha(): void
    {
        $r1 = $this->reserve('2026-12-12');
        $this->reserve('2027-01-09', '+51 999-111-222');
        $client = Client::query()->sole();

        $this->get('/panel/clientes')->assertOk()->assertSee('Ana Pérez')->assertSee('Recurrente')->assertSee('0 cotiz. · 2 reservas');
        $this->get('/panel/clientes?q=ana perez')->assertSee('Ana Pérez');
        $this->get('/panel/clientes?q=nadie')->assertSee('Nadie coincide con esa búsqueda');

        $this->put("/panel/reservas/{$r1->id}/precio", ['basePrice' => '1000', 'depositPercent' => '50']);
        $this->post("/panel/reservas/{$r1->id}/pagos", ['kind' => 'pago', 'amount' => '400', 'paidOn' => '2026-11-26', 'method' => 'yape']);
        $this->get("/panel/clientes/{$client->id}")->assertOk()
            ->assertSeeInOrder(['Contratado', 'S/ 1,000', 'Cobrado', 'S/ 400', 'Saldo pendiente', 'S/ 600'])
            ->assertSee('Cotizar');

        // Ficha nueva con el mismo teléfono: aviso de posible duplicado (no se fusiona).
        $this->post('/panel/clientes', ['fullName' => 'Ana P. (otra)', 'phone' => '999111222'])->assertSessionHas('success');
        $this->assertSame(2, Client::query()->count());
        $this->get("/panel/clientes/{$client->id}")->assertSee('Posible duplicado')->assertSee('Ana P. (otra)');
    }

    public function test_alta_y_edicion_de_ficha(): void
    {
        $this->post('/panel/clientes', ['fullName' => 'A', 'phone' => 'abc', 'email' => 'no'])->assertSessionHasErrors(['fullName', 'phone', 'email']);
        $this->post('/panel/clientes', ['fullName' => 'Luis Quispe', 'phone' => '977 000 111', 'documentId' => '12345678', 'notes' => 'Prefiere llamadas']);
        $client = Client::query()->sole();
        $this->assertSame('977000111', $client->phone_key);

        $this->get("/panel/clientes/{$client->id}/editar")->assertOk()->assertSee('12345678');
        $this->put("/panel/clientes/{$client->id}", ['fullName' => 'Luis Quispe Ramos', 'phone' => '977 000 222'])
            ->assertRedirect("/panel/clientes/{$client->id}");
        $client->refresh();
        $this->assertSame('Luis Quispe Ramos', $client->full_name);
        $this->assertSame('977000222', $client->phone_key);
        $this->assertNull($client->document_id);
    }

    public function test_calendario_bloqueos_y_cupos(): void
    {
        $this->reserve('2026-12-12');
        $this->get('/panel/calendario?mes=2026-12')->assertOk()->assertSee('Diciembre 2026')->assertSee('1/3')->assertSee('Ana Pérez');
        $this->get('/panel/calendario?mes=hola')->assertOk()->assertSee('Noviembre 2026');

        $this->post('/panel/calendario/bloqueos', ['date' => '2026-12-24', 'reason' => 'Navidad'])
            ->assertRedirect('/panel/calendario?mes=2026-12&dia=2026-12-24');
        $this->post('/panel/calendario/bloqueos', ['date' => '2026-12-24'])->assertSessionHas('error', 'Ese día ya está bloqueado.');
        $this->post('/panel/calendario/bloqueos', ['date' => '2026-11-20'])->assertSessionHas('error', 'Los días pasados no se pueden bloquear.');

        // La web ya no deja reservar ese día.
        $this->postJson('/reservar-sesion', ['serviceId' => 'bodas', 'eventDate' => '2026-12-24', 'fullName' => 'Otra Persona', 'phone' => '988 222 333', 'acceptsTerms' => true])
            ->assertStatus(409);
        $this->get('/panel/calendario/configuracion')->assertSee('Navidad');

        $block = CalendarBlock::query()->sole();
        $this->delete("/panel/calendario/bloqueos/{$block->id}")->assertSessionHas('success', 'Día desbloqueado.');
        $this->assertModelMissing($block);
    }

    public function test_reglas_de_disponibilidad(): void
    {
        $rules = [
            'dayStart' => '10:00', 'dayEnd' => '18:00', 'prepMinutes' => '30', 'wrapUpMinutes' => '30', 'holdHours' => '24',
            'maxPerDay' => '1', 'minNoticeDays' => '2', 'recommendedNoticeDays' => '10', 'monthsAhead' => '3',
            'workingDays' => ['6', '0', '6'], 'fewSpotsThreshold' => '1',
        ];
        $this->put('/panel/calendario/configuracion', ['dayEnd' => '08:00', 'workingDays' => []] + $rules)
            ->assertSessionHasErrors(['dayEnd', 'workingDays']);
        $this->put('/panel/calendario/configuracion', $rules)->assertSessionHas('success');

        $saved = app(SettingsService::class)->availabilityRules();
        $this->assertSame([0, 6], $saved['workingDays']);
        $this->assertSame(1, $saved['maxPerDay']);

        // La web usa las reglas nuevas: horas de inicio, anticipación y días de trabajo.
        $month = $this->getJson('/reservar-sesion/disponibilidad?mes=2026-12')->json();
        $this->assertSame(['10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'], $month['startTimes']);
        $this->assertSame('2026-11-28', $month['minDate']);
        $this->assertSame('no_laborable', collect($month['days'])->firstWhere('date', '2026-12-01')['status']);
        $this->assertSame('pocos_cupos', collect($month['days'])->firstWhere('date', '2026-12-05')['status']);
    }
}
