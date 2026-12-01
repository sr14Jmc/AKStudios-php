<?php

/**
 * Vales en el panel y al reservar: se crean y editan (código único, no se
 * cambia si ya se usó), la web solo acepta vales disponibles, una reserva
 * cancelada devuelve el uso y un vale usado no se borra.
 */

namespace Tests\Feature;

use App\Models\ReservationRequest;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VouchersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(new \DateTimeImmutable('2026-11-26 10:00:00', new \DateTimeZone('America/Lima')));
    }

    private function book(string $code, string $service = 'bodas', string $date = '2026-12-12')
    {
        return $this->postJson('/reservar-sesion', [
            'serviceId' => $service, 'packageId' => 'canje-vale', 'voucherCode' => $code, 'eventDate' => $date,
            'fullName' => 'Rosa Huamán', 'phone' => '953 119 385', 'acceptsTerms' => true,
        ]);
    }

    public function test_panel_crea_edita_y_protege_los_vales(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/panel/vales')->assertOk()->assertSee('Aún no hay vales')->assertSee('Un vale con mi código');
        $this->get('/panel/vales/nuevo')->assertOk()->assertSee('value="AK-', false);

        $this->post('/panel/vales', ['code' => '', 'description' => '', 'maxUses' => 0])->assertSessionHasErrors(['code', 'description', 'maxUses']);
        $this->post('/panel/vales', ['code' => ' sorteo-nav26 ', 'description' => 'Sorteo de Navidad', 'serviceId' => 'infantil', 'expiresOn' => '2026-12-31', 'maxUses' => 1, 'active' => '1'])
            ->assertSessionHas('success');
        $v = Voucher::query()->sole();
        $this->assertSame(['AK-SORTEO-NAV26', 'infantil', true], [$v->code, $v->service_id, $v->active]);
        $this->post('/panel/vales', ['code' => 'AK-SORTEO-NAV26', 'description' => 'Otro', 'maxUses' => 1])->assertSessionHasErrors('code');
        $this->get('/panel/vales')->assertSee('AK-SORTEO-NAV26')->assertSee('Infantil')->assertSee('Disponible')->assertSee('0 de 1 uso');

        // Usado: no cambia de código ni se borra; se puede desactivar.
        auth()->logout();
        $this->book('sorteo-nav26', 'infantil')->assertCreated();
        $this->actingAs(User::factory()->create());
        $this->get("/panel/vales/{$v->id}")->assertSee('Usos · 1 de 1')->assertSee('Rosa Huamán')->assertDontSee('Sí, eliminar');
        $this->put("/panel/vales/{$v->id}", ['code' => 'OTRO-1', 'description' => 'Sorteo de Navidad', 'maxUses' => 1, 'active' => '1'])->assertSessionHasErrors('code');
        $this->delete("/panel/vales/{$v->id}")->assertSessionHas('error');
        $this->put("/panel/vales/{$v->id}", ['code' => 'AK-SORTEO-NAV26', 'description' => 'Sorteo de Navidad', 'maxUses' => 1])->assertSessionHas('success');
        $this->assertFalse($v->fresh()->active);
        $this->get('/panel/vales')->assertSee('Desactivado');

        $r = ReservationRequest::query()->sole();
        $this->get("/panel/reservas/{$r->id}")->assertSee('AK-SORTEO-NAV26 · Sorteo de Navidad');

        // Sin usar: se borra.
        $free = Voucher::query()->create(['code' => 'LIBRE-1', 'description' => 'Prueba', 'max_uses' => 1]);
        $this->delete("/panel/vales/{$free->id}")->assertRedirect('/panel/vales');
        $this->assertNull(Voucher::query()->find($free->id));
    }

    public function test_generar_vales_en_lote_y_prefijo_ak(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/panel/vales')->assertSee('Generar vales');
        $this->get('/panel/vales/generar')->assertOk()->assertSee('¿Cuántos?');
        $this->post('/panel/vales/generar', ['count' => 0, 'description' => '', 'maxUses' => 1])->assertSessionHasErrors(['count', 'description']);
        $this->post('/panel/vales/generar', ['count' => 201, 'description' => 'X', 'maxUses' => 1])->assertSessionHasErrors('count');

        $res = $this->post('/panel/vales/generar', ['count' => 12, 'description' => 'Sorteo de Navidad', 'serviceId' => 'infantil', 'expiresOn' => '2026-12-31', 'maxUses' => 1]);
        $batch = Voucher::query()->value('batch');
        $res->assertRedirect("/panel/vales?lote={$batch}")->assertSessionHas('success', 'Se generaron 12 vales.');
        $codes = Voucher::query()->where('batch', $batch)->pluck('code');
        $this->assertCount(12, $codes->unique());
        $codes->each(fn ($c) => $this->assertMatchesRegularExpression('/^AK-[A-HJ-KM-NP-Z2-9]{6}$/', $c));

        $this->get("/panel/vales?lote={$batch}")->assertSee('Vales listos para imprimir · 12')->assertSee($codes->first());
        $csv = $this->get("/panel/vales/lote/{$batch}.csv")->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->getContent();
        $this->assertCount(13, array_filter(explode("\r\n", $csv)));
        $this->assertStringContainsString('"'.$codes->first().'","Sorteo de Navidad","Infantil","2026-12-31","1"', $csv);
        $this->get('/panel/vales/lote/NOEXISTE.csv')->assertNotFound();

        // A mano: siempre empieza con AK; el formato de los códigos de cliente no se permite.
        $this->post('/panel/vales', ['code' => 'navidad26', 'description' => 'Campaña', 'maxUses' => 50, 'active' => '1']);
        $this->assertTrue(Voucher::query()->where('code', 'AK-NAVIDAD26')->exists());
        $this->post('/panel/vales', ['code' => 'AK-2026-001', 'description' => 'Choca', 'maxUses' => 1])->assertSessionHasErrors('code');

        // El cliente puede escribirlo sin el "AK-".
        auth()->logout();
        $this->book('navidad26')->assertCreated();
        $this->assertSame('AK-NAVIDAD26', ReservationRequest::query()->value('voucher_code'));
    }

    public function test_la_web_solo_acepta_vales_disponibles(): void
    {
        Voucher::query()->create(['code' => 'UNO-1', 'description' => 'Uno', 'max_uses' => 1]);
        Voucher::query()->create(['code' => 'VENCIDO-1', 'description' => 'Viejo', 'max_uses' => 1, 'expires_on' => '2026-11-25']);
        Voucher::query()->create(['code' => 'APAGADO-1', 'description' => 'Off', 'max_uses' => 1, 'active' => false]);
        Voucher::query()->create(['code' => 'NINOS-1', 'description' => 'Infantil', 'max_uses' => 1, 'service_id' => 'infantil']);
        Voucher::query()->create(['code' => 'CAMPANA', 'description' => 'Campaña', 'max_uses' => 2]);

        $this->book('NO-EXISTE')->assertStatus(422)->assertJsonPath('fields.voucherCode', 'Ese código de vale no existe. Revísalo o escríbenos por WhatsApp.');
        $this->book('vencido-1')->assertStatus(422)->assertJsonPath('fields.voucherCode', 'Ese vale venció el miércoles, 25 de noviembre de 2026.');
        $this->book('APAGADO-1')->assertStatus(422);
        $this->book('NINOS-1')->assertStatus(422)->assertJsonPath('fields.voucherCode', 'Ese vale es para Infantil. Elige ese servicio.');
        $this->book('NINOS-1', 'infantil')->assertCreated();

        $this->book('uno-1')->assertCreated();
        $this->book('UNO-1', 'bodas', '2026-12-13')->assertStatus(422)->assertJsonPath('fields.voucherCode', 'Ese vale ya fue canjeado.');
        // Cancelar la reserva devuelve el uso.
        ReservationRequest::query()->where('voucher_code', 'UNO-1')->update(['status' => 'cancelada']);
        $this->book('UNO-1', 'bodas', '2026-12-13')->assertCreated();

        $this->travel(2)->minutes(); // límite general: 10 solicitudes por minuto
        $this->book('CAMPANA', 'bodas', '2026-12-14')->assertCreated();
        $this->book('CAMPANA', 'bodas', '2026-12-15')->assertCreated();
        $this->book('CAMPANA', 'bodas', '2026-12-16')->assertStatus(422);
    }
}
