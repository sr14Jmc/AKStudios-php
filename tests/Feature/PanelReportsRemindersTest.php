<?php

/**
 * Pruebas de reportes (solo administradores, cobrado por fecha real de pago,
 * saldos por cobrar, CSV) y recordatorios (lista, filtro, hecho, enviado
 * con nota en el historial, aviso en el Resumen y contador del menú).
 */

namespace Tests\Feature;

use App\Models\RequestEvent;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelReportsRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(new \DateTimeImmutable('2026-11-26 10:00:00', new \DateTimeZone('America/Lima')));
    }

    private function reserve(string $date, string $phone, string $name): ReservationRequest
    {
        $code = $this->postJson('/reservar-sesion', ['serviceId' => 'bodas', 'eventDate' => $date, 'fullName' => $name, 'phone' => $phone, 'acceptsTerms' => true])->json('code');

        return ReservationRequest::query()->where('code', $code)->sole();
    }

    public function test_reportes_solo_administradores_y_cifras(): void
    {
        $this->actingAs(User::factory()->create())->get('/panel/reportes')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create());

        $a = $this->reserve('2026-11-28', '999 111 222', 'Ana Pérez');
        $b = $this->reserve('2026-12-12', '988 111 222', 'Luis Paz');
        $this->put("/panel/reservas/{$a->id}/precio", ['basePrice' => '1000', 'depositPercent' => '50']);
        $this->put("/panel/reservas/{$b->id}/precio", ['basePrice' => '2000', 'depositPercent' => '50']);
        $this->post("/panel/reservas/{$a->id}/pagos", ['kind' => 'pago', 'amount' => '600', 'paidOn' => '2026-11-20', 'method' => 'yape']);
        $this->post("/panel/reservas/{$b->id}/pagos", ['kind' => 'pago', 'amount' => '300', 'paidOn' => '2026-10-15', 'method' => 'efectivo']);
        $this->post("/panel/reservas/{$a->id}/pagos", ['kind' => 'reembolso', 'amount' => '100', 'paidOn' => '2026-11-21', 'method' => 'yape']);

        // Este mes: cobrado neto 600 − 100 (el de octubre no cuenta).
        $this->get('/panel/reportes')->assertOk()
            ->assertSee('Este mes')
            ->assertSeeInOrder(['Cobrado en el periodo', 'S/ 500'])
            ->assertSee('1 pago · −S/ 100 en reembolsos')
            ->assertSeeInOrder(['Por cobrar hoy', 'S/ 2,200'])
            ->assertSee('Falta el adelanto');
        $this->get('/panel/reportes?p=este-anio')->assertOk()->assertSeeInOrder(['Cobrado en el periodo', 'S/ 800']);
        $this->get('/panel/reportes?desde=2026-12-10&hasta=2026-01-01')->assertSee('La fecha inicial debe ser anterior a la final.');

        $csv = $this->get('/panel/reportes/pagos.csv?desde=2026-10-01&hasta=2026-11-30')->assertOk();
        $body = $csv->getContent();
        $this->assertStringStartsWith("\u{FEFF}", $body);
        $this->assertStringContainsString('"Reembolso","Yape","","-100.00","Válido"', $body);
        $this->assertSame(4, substr_count($body, "\r\n"));
        $this->get('/panel/reportes/pagos.csv?desde=x&hasta=y')->assertStatus(422);
    }

    public function test_recordatorios_lista_filtro_y_atendidos(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $nueva = $this->reserve('2026-12-12', '999 111 222', 'Ana Pérez');
        $conPrecio = $this->reserve('2026-11-30', '988 111 222', 'Luis Paz');
        $this->put("/panel/reservas/{$conPrecio->id}/estado", ['status' => 'contactada']);
        $this->put("/panel/reservas/{$conPrecio->id}/precio", ['basePrice' => '1000', 'depositPercent' => '50']);

        $this->get('/panel/recordatorios')->assertOk()
            ->assertSee('Responder solicitud de Ana Pérez')
            ->assertSee('Adelanto pendiente')
            ->assertSee('Ver mensaje para Ana');
        $this->get('/panel/recordatorios?tipo=sin_atender')->assertSee('Ana Pérez')->assertDontSee('Responder solicitud de Luis');
        $this->get('/panel')->assertSee('Para hoy:')->assertSee('Ver y enviar recordatorios');

        // Hecho: desaparece.
        $this->post('/panel/recordatorios/atendido', ['key' => "sin_atender:{$nueva->id}"])->assertSessionHas('success');
        $this->get('/panel/recordatorios')->assertDontSee('Responder solicitud de Ana Pérez');

        // Enviado por WhatsApp (JSON): queda la nota en el historial.
        $key = collect(app(\App\Services\ReminderService::class)->pending()['items'])->firstWhere('entity.id', $conPrecio->id)['key'];
        $this->postJson('/panel/recordatorios/atendido', ['key' => $key, 'sent' => true])->assertOk()->assertJsonStructure(['until']);
        $this->assertTrue(RequestEvent::query()->where('request_id', $conPrecio->id)->where('note', 'like', 'Recordatorio por WhatsApp:%')->exists());

        $this->post('/panel/recordatorios/atendido', ['key' => 'no-existe'])->assertSessionHas('error', 'Ese recordatorio ya no está pendiente.');
        $this->get('/panel/recordatorios')->assertSee('Todo al día');
    }
}
