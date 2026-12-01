<?php

/**
 * Entregas de videos por Cloudflare R2 (R2 simulado con Http::fake): el
 * panel lista la carpeta de la reserva, publica u oculta, y el cliente
 * descarga desde Mi Espacio AK con un enlace temporal firmado que apunta
 * directo a R2 (el archivo no pasa por la web). Solo archivos de su carpeta.
 */

namespace Tests\Feature;

use App\Models\DeliveryDownload;
use App\Models\RequestEvent;
use App\Models\ReservationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://cuenta.r2.cloudflarestorage.com';

    /** Archivos que "hay" en R2: clave => [tamaño, fecha de subida]. */
    private array $objects = [];

    private int $status = 200;

    private ReservationRequest $r;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(new \DateTimeImmutable('2026-12-01 10:00:00', new \DateTimeZone('America/Lima')));
        config(['ak.r2' => ['endpoint' => self::ENDPOINT, 'bucket' => 'ak-entregas', 'key' => 'llave-web', 'secret' => 'secreto', 'delivery_days' => 14]]);
        Http::fake(fn (Request $req) => $this->status === 200 ? Http::response($this->listing($req), 200) : Http::response('<Error><Code>AccessDenied</Code></Error>', $this->status));

        $code = $this->postJson('/reservar-sesion', ['serviceId' => 'bodas', 'eventDate' => '2026-12-20', 'fullName' => 'Rosa Huamán', 'phone' => '953 119 385', 'acceptsTerms' => true])
            ->assertCreated()->json('code');
        $this->r = ReservationRequest::query()->where('code', $code)->sole();
    }

    /** Respuesta XML de ListObjectsV2 con los archivos cuyo nombre empieza con el prefijo pedido. */
    private function listing(Request $req): string
    {
        parse_str((string) parse_url($req->url(), PHP_URL_QUERY), $q);
        $items = '';
        foreach ($this->objects as $key => [$size, $at]) {
            if (str_starts_with($key, $q['prefix'] ?? '')) {
                $items .= '<Contents><Key>'.htmlspecialchars($key).'</Key><LastModified>'.$at.'</LastModified><ETag>"x"</ETag><Size>'.$size.'</Size><StorageClass>STANDARD</StorageClass></Contents>';
            }
        }

        return '<?xml version="1.0" encoding="UTF-8"?><ListBucketResult xmlns="http://s3.amazonaws.com/doc/2006-03-01/"><Name>ak-entregas</Name><IsTruncated>false</IsTruncated>'.$items.'</ListBucketResult>';
    }

    private function enterPortal(): void
    {
        $this->post('/mi-espacio-ak', ['code' => $this->r->code, 'phone' => '9385'])->assertRedirect('/mi-espacio-ak');
    }

    public function test_publicar_y_descargar_una_entrega(): void
    {
        $c = $this->r->code;
        $this->actingAs($staff = User::factory()->create());

        // Carpeta vacía: no se puede publicar.
        $this->get("/panel/reservas/{$this->r->id}")->assertSee('Entrega de videos')->assertSee("ak-entregas/{$c}/")->assertSee('La carpeta está vacía');
        $this->put("/panel/reservas/{$this->r->id}/entrega", ['publish' => '1'])->assertSessionHas('error', fn ($m) => str_contains($m, 'está vacía'));
        $this->assertNull($this->r->fresh()->delivery_published_at);

        // Se suben archivos (a esta carpeta y a la de otra reserva).
        $this->objects = [
            "{$c}/" => [0, '2026-11-30T15:00:00.000Z'],
            "{$c}/Boda Rosa.mp4" => [4509715660, '2026-11-25T15:00:00.000Z'],
            "{$c}/Tráiler.mp4" => [157286400, '2026-11-30T15:00:00.000Z'],
            'AK-OTRA-001/Ajeno.mp4' => [100, '2026-11-30T15:00:00.000Z'],
        ];
        $this->post("/panel/reservas/{$this->r->id}/entrega/actualizar")->assertSessionHas('success', 'Lista actualizada: 2 archivos.');
        Http::assertSent(fn (Request $req) => str_contains($req->url(), "/ak-entregas?list-type=2&prefix={$c}%2F")
            && str_starts_with($req->header('authorization')[0] ?? '', 'AWS4-HMAC-SHA256 Credential=llave-web/20261201/auto/s3/aws4_request'));
        $this->get("/panel/reservas/{$this->r->id}")->assertSee('Boda Rosa.mp4')->assertSee('4,2 GB')->assertSee('se borra el 9 dic 2026')
            ->assertSee('Tráiler.mp4')->assertSee('150 MB')->assertDontSee('Ajeno.mp4')->assertSee('aún no lo descarga');

        // El cliente aún no la ve.
        auth()->logout();
        $this->enterPortal();
        $this->get('/mi-espacio-ak')->assertDontSee('Tu entrega');
        $this->get('/mi-espacio-ak/entrega/descargar?archivo=Boda%20Rosa.mp4')->assertNotFound();

        // Publicar.
        $this->actingAs($staff);
        $this->put("/panel/reservas/{$this->r->id}/entrega", ['publish' => '1'])->assertSessionHas('success', 'Entrega publicada: el cliente ya la ve en Mi Espacio AK.');
        $this->assertTrue(RequestEvent::query()->where('note', 'Entrega de archivos publicada en Mi Espacio AK.')->exists());
        $this->get("/panel/reservas/{$this->r->id}")->assertSee('Publicada en Mi Espacio AK')->assertSee('Avisar por WhatsApp');
        auth()->logout();

        $this->get('/mi-espacio-ak')->assertSee('Tu entrega')->assertSee('Boda Rosa.mp4')->assertSee('disponible hasta el 9 de diciembre de 2026')
            ->assertDontSee('Ajeno.mp4');

        // Descarga: enlace temporal directo a R2, con el nombre del archivo.
        $url = $this->get('/mi-espacio-ak/entrega/descargar?archivo=Boda%20Rosa.mp4')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith(self::ENDPOINT."/ak-entregas/{$c}/Boda%20Rosa.mp4?", $url);
        $this->assertStringContainsString('X-Amz-Expires=43200', $url);
        $this->assertStringContainsString('response-content-disposition='.rawurlencode('attachment; filename="Boda Rosa.mp4"; filename*=UTF-8\'\'Boda%20Rosa.mp4'), $url);
        $this->assertSame(1, DeliveryDownload::query()->where('by', 'cliente')->count());

        // Solo archivos de su carpeta.
        $this->get('/mi-espacio-ak/entrega/descargar?archivo='.rawurlencode('../AK-OTRA-001/Ajeno.mp4'))->assertRedirect('/mi-espacio-ak#entrega')
            ->assertSessionHas('error', 'Ese archivo ya no está disponible. Escríbenos si necesitas otra copia.');

        // El panel ve la descarga y puede probarla (no cuenta como del cliente).
        $this->actingAs($staff);
        $this->get("/panel/reservas/{$this->r->id}")->assertSee('el cliente lo descargó 1 vez');
        $this->get("/panel/reservas/{$this->r->id}/entrega/descargar?archivo=".rawurlencode('Tráiler.mp4'))->assertRedirect();
        $this->assertSame(1, DeliveryDownload::query()->where('by', 'cliente')->count());
        $this->get("/panel/reservas/{$this->r->id}/entrega/descargar?archivo=nada.mp4")->assertNotFound();

        // Ocultar: el cliente ya no la ve ni descarga.
        $this->put("/panel/reservas/{$this->r->id}/entrega", ['publish' => '0'])->assertSessionHas('success', 'Entrega oculta: el cliente ya no la ve.');
        auth()->logout();
        $this->get('/mi-espacio-ak')->assertDontSee('Tu entrega');
        $this->get('/mi-espacio-ak/entrega/descargar?archivo=Boda%20Rosa.mp4')->assertNotFound();
    }

    public function test_sin_acceso_vencido_o_archivos_borrados(): void
    {
        $c = $this->r->code;
        $this->objects = ["{$c}/Video.mp4" => [1000, '2026-11-20T15:00:00.000Z']];
        $this->r->update(['delivery_published_at' => now()]);

        // Sin entrar a Mi Espacio AK: vuelve al ingreso.
        $this->get('/mi-espacio-ak/entrega/descargar?archivo=Video.mp4')->assertRedirect('/mi-espacio-ak')
            ->assertSessionHas('error', 'Tu acceso venció. Vuelve a entrar con tu código y WhatsApp.');

        // R2 ya los borró (regla de 14 días): se le explica.
        $this->objects = [];
        Cache::flush();
        $this->enterPortal();
        $this->get('/mi-espacio-ak')->assertSee('Tus archivos ya no están disponibles')->assertSee('Los guardamos 14 días');
    }

    public function test_comando_de_prueba_de_conexion(): void
    {
        $this->objects = ['AK-1/a.mp4' => [1, '2026-11-30T15:00:00.000Z'], 'AK-2/b.mp4' => [1, '2026-11-30T15:00:00.000Z']];
        $this->artisan('ak:r2-check')->expectsOutput('Conexión con R2 correcta. Depósito «ak-entregas»: 2 archivo(s).')->assertSuccessful();
        $this->status = 403;
        $this->artisan('ak:r2-check')->assertFailed();
        config(['ak.r2.key' => '']);
        $this->artisan('ak:r2-check')->assertFailed();
    }

    public function test_si_r2_falla_o_no_esta_configurado_nada_se_rompe(): void
    {
        $this->r->update(['delivery_published_at' => now()]);
        $this->status = 403;
        $this->actingAs($staff = User::factory()->create());
        $this->get("/panel/reservas/{$this->r->id}")->assertOk()->assertSee('revisa la llave R2 del .env');
        auth()->logout();
        $this->enterPortal();
        $this->get('/mi-espacio-ak')->assertOk()->assertSee('No pudimos cargar tus archivos');

        config(['ak.r2.secret' => '']);
        $this->get('/mi-espacio-ak')->assertOk()->assertDontSee('Tu entrega');
        $this->actingAs($staff);
        $this->get("/panel/reservas/{$this->r->id}")->assertOk()->assertSee('completa los datos de Cloudflare R2');
    }
}
