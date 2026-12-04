<?php

/**
 * Pruebas de las galerías privadas: el estudio crea la galería, sube fotos
 * de prueba (WebP con marca de agua) y la abre; el cliente entra con su
 * clave, elige respetando el límite y envía su selección (queda bloqueada y
 * las no elegidas se borran); tiene 3 días para elegir (si no, se cierra
 * sola y avisa en Recordatorios); las finales van por OneDrive; nadie ve las
 * fotos sin permiso.
 */

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Gallery;
use App\Models\GalleryPhoto;
use App\Models\RequestEvent;
use App\Models\ReservationRequest;
use App\Models\User;
use App\Services\GalleryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GalleriesTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ak-galleries-'.uniqid();
        config(['ak.galleries_dir' => $this->dir]);
        $this->user = User::factory()->create();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.DIRECTORY_SEPARATOR.'*'.DIRECTORY_SEPARATOR.'*') ?: [] as $f) {
            @unlink($f);
        }
        foreach (glob($this->dir.DIRECTORY_SEPARATOR.'*') ?: [] as $d) {
            @rmdir($d);
        }
        @rmdir($this->dir);
        parent::tearDown();
    }

    private function jpeg(string $name, int $w = 2400, int $h = 1600): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 60, 90, 120));
        ob_start();
        imagejpeg($img);

        return UploadedFile::fake()->createWithContent($name, (string) ob_get_clean());
    }

    /** Reserva con galería abierta y 3 fotos de prueba. */
    private function openGallery(int $limit = 2): Gallery
    {
        $code = $this->postJson('/reservar-sesion', ['serviceId' => 'bodas', 'eventDate' => '2027-03-20', 'fullName' => 'Rosa Huamán', 'phone' => '999 111 222', 'acceptsTerms' => true])->json('code');
        $r = ReservationRequest::query()->where('code', $code)->sole();
        $this->actingAs($this->user);
        $this->post("/panel/reservas/{$r->id}/galeria", ['title' => 'Boda de Rosa', 'selectionLimit' => $limit]);
        $g = Gallery::query()->sole();
        foreach (['IMG_001.jpg', 'IMG_002.jpg', 'IMG_003.jpg'] as $name) {
            $this->post("/panel/galerias/{$g->id}/fotos", ['file' => $this->jpeg($name), 'kind' => 'prueba'], ['Accept' => 'application/json'])->assertCreated();
        }
        $this->put("/panel/galerias/{$g->id}/estado", ['status' => 'abierta'])->assertSessionHas('success');
        auth()->logout();

        return $g->fresh();
    }

    public function test_estudio_crea_sube_y_abre(): void
    {
        $code = $this->postJson('/reservar-sesion', ['serviceId' => 'bodas', 'eventDate' => '2027-03-20', 'fullName' => 'Rosa Huamán', 'phone' => '999 111 222', 'acceptsTerms' => true])->json('code');
        $r = ReservationRequest::query()->where('code', $code)->sole();
        $this->actingAs($this->user)->get("/panel/reservas/{$r->id}")->assertSee('Crear galería');
        $this->post("/panel/reservas/{$r->id}/galeria", ['title' => 'Boda de Rosa', 'selectionLimit' => 50]);
        $g = Gallery::query()->sole();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $g->pin);
        $this->assertSame(32, strlen($g->token));

        // Sin fotos no se abre.
        $this->put("/panel/galerias/{$g->id}/estado", ['status' => 'abierta'])->assertSessionHas('error', 'Sube al menos una foto de prueba (o pega en Ajustes el enlace externo de las fotos) antes de abrir la galería.');
        $this->post("/panel/galerias/{$g->id}/fotos", ['file' => $this->jpeg('IMG_9.jpg', 3000, 2000), 'kind' => 'prueba'], ['Accept' => 'application/json'])->assertCreated();
        $p = GalleryPhoto::query()->sole();
        $this->assertSame(1800, $p->width);
        $file = $this->dir.DIRECTORY_SEPARATOR.$g->id.DIRECTORY_SEPARATOR.$p->id.'.webp';
        $this->assertSame(IMAGETYPE_WEBP, getimagesize($file)[2]);
        // La marca de agua cambió la foto lisa: ya no es de un solo color.
        $img = imagecreatefromwebp($file);
        $colors = [];
        for ($x = 0; $x < 1800; $x += 7) {
            $colors[imagecolorat($img, $x, 800)] = true;
        }
        $this->assertGreaterThan(1, count($colors));

        $this->get("/panel/galerias/{$g->id}")->assertOk()->assertSee('Boda de Rosa')->assertSee($g->pin)->assertSee('/galeria/'.$g->token);
        $this->get("/panel/galerias/{$g->id}/fotos/{$p->id}")->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->put("/panel/galerias/{$g->id}/estado", ['status' => 'abierta'])->assertSessionHas('success');
        $this->get('/panel/galerias')->assertSee('Selección abierta');
        $this->assertTrue(RequestEvent::query()->where('note', 'like', 'Galería creada%')->exists());
    }

    public function test_cliente_clave_elige_y_envia(): void
    {
        $g = $this->openGallery(limit: 2);
        $photos = GalleryPhoto::query()->orderBy('sort_order')->pluck('id');
        $url = "/galeria/{$g->token}";

        // Sin clave: pantalla de clave y fotos protegidas.
        $this->get($url)->assertOk()->assertSee('Tu galería privada');
        $this->get("{$url}/foto/{$photos[0]}")->assertStatus(401);
        $this->post($url, ['pin' => $g->pin === '000000' ? '111111' : '000000'])->assertSessionHas('error', 'La clave no es correcta.');
        $this->post('/galeria/no-existe', ['pin' => $g->pin])->assertSessionHas('error', 'La clave no es correcta.');

        $this->post($url, ['pin' => $g->pin])->assertRedirect($url);
        $this->get($url)->assertOk()->assertSee('Hola Rosa')->assertSee('tu paquete incluye 2');
        $this->get("{$url}/foto/{$photos[0]}")->assertOk();

        $this->postJson("{$url}/elegir", ['photoId' => $photos[0], 'picked' => true])->assertJson(['picked' => true, 'count' => 1]);
        $this->postJson("{$url}/elegir", ['photoId' => $photos[1], 'picked' => true])->assertJson(['count' => 2]);
        $this->postJson("{$url}/elegir", ['photoId' => $photos[2], 'picked' => true])->assertStatus(409)
            ->assertJsonPath('message', 'Ya elegiste las 2 fotos de tu paquete. Quita una para elegir otra.');
        $this->postJson("{$url}/elegir", ['photoId' => $photos[1], 'picked' => false])->assertJson(['count' => 1]);
        $this->postJson("{$url}/elegir", ['photoId' => $photos[2], 'picked' => true])->assertJson(['count' => 2]);

        $this->post("{$url}/enviar")->assertRedirect($url);
        $this->assertSame('enviada', $g->fresh()->status);
        // Todas las elegidas quedan marcadas al volver a cargar (no solo la primera).
        $marked = app(GalleryService::class)->photos($g->fresh(), ['prueba'])->filter(fn ($p) => $p->picked)->pluck('original_name')->all();
        $this->assertSame(['IMG_001.jpg', 'IMG_003.jpg'], array_values($marked));
        $this->get($url)->assertSee('Recibimos tu selección');
        $this->postJson("{$url}/elegir", ['photoId' => $photos[1], 'picked' => true])->assertStatus(409);
        $this->assertTrue(RequestEvent::query()->where('note', 'like', 'El cliente envió su selección%2 fotos.')->exists());

        // El estudio: CSV de elegidas, no puede quitar una elegida, reabrir pide motivo.
        $this->actingAs($this->user);
        $csv = $this->get("/panel/galerias/{$g->id}/seleccion.csv")->assertOk()->getContent();
        $this->assertStringContainsString('"IMG_001.jpg"', $csv);
        $this->assertStringContainsString('"IMG_003.jpg"', $csv);
        $this->delete("/panel/galerias/{$g->id}/fotos/{$photos[0]}")->assertSessionHas('error', fn ($m) => str_contains($m, 'selección del cliente'));
        // Las no elegidas se borraron al enviar: no se puede reabrir esta galería.
        $this->put("/panel/galerias/{$g->id}/estado", ['status' => 'abierta', 'note' => 'Quiere cambiar una foto'])->assertSessionHas('error', fn ($m) => str_contains($m, 'ya se borraron'));
        $this->assertNotNull($g->fresh()->submitted_at);
    }

    public function test_entrega_final_y_privacidad(): void
    {
        $g = $this->openGallery(limit: 0);
        $url = "/galeria/{$g->token}";
        $this->post($url, ['pin' => $g->pin]);
        $first = GalleryPhoto::query()->orderBy('sort_order')->value('id');
        $this->postJson("{$url}/elegir", ['photoId' => $first, 'picked' => true]);
        $this->post("{$url}/enviar");

        $this->actingAs($this->user);
        $this->put("/panel/galerias/{$g->id}/estado", ['status' => 'en_edicion'])->assertSessionHas('success');
        $this->put("/panel/galerias/{$g->id}/estado", ['status' => 'lista'])->assertSessionHas('error', fn ($m) => str_contains($m, 'OneDrive'));
        // Las finales ya no se suben al hosting: van por OneDrive.
        $this->post("/panel/galerias/{$g->id}/fotos", ['file' => $this->jpeg('FINAL_01.jpg', 4000, 3000), 'kind' => 'final'], ['Accept' => 'application/json'])
            ->assertStatus(409)->assertJsonPath('message', fn ($m) => str_contains($m, 'OneDrive'));
        $this->assertSame(0, GalleryPhoto::query()->where('kind', 'final')->count());
        $this->get("/panel/galerias/{$g->id}")->assertSee('Enlace de OneDrive con las fotos finales')->assertDontSee('Subir fotos de prueba');

        $this->put("/panel/galerias/{$g->id}", ['title' => 'Boda de Rosa', 'selectionLimit' => 0, 'deliveryUrl' => 'https://1drv.ms/f/s!abc'])->assertSessionHas('success');
        $this->put("/panel/galerias/{$g->id}/estado", ['status' => 'lista'])->assertSessionHas('success');
        auth()->logout();
        $this->get($url)->assertSee('¡Tus fotos están listas, Rosa!')->assertSee('Descargar mis fotos')->assertSee('https://1drv.ms/f/s!abc', false);
        $this->get("{$url}/foto/{$first}")->assertOk(); // su elegida sigue visible

        // Cerrada: el cliente ya no entra; el panel exige sesión.
        $this->actingAs($this->user)->put("/panel/galerias/{$g->id}/estado", ['status' => 'cerrada']);
        auth()->logout();
        $this->get($url)->assertSee('Galería no disponible');
        $this->get("/panel/galerias/{$g->id}/fotos/{$first}")->assertRedirect('/panel/login');
    }

    public function test_galeria_sin_reserva_para_cliente_en_persona(): void
    {
        $this->actingAs($this->user);
        $this->get('/panel/galerias')->assertSee('Nueva galería');
        $this->get('/panel/galerias/nueva')->assertOk()->assertSee('Para un cliente que contrató en persona');
        $this->post('/panel/galerias', ['fullName' => '', 'phone' => 'abc', 'title' => '', 'selectionLimit' => 5])
            ->assertSessionHasErrors(['fullName', 'phone', 'title']);

        $this->post('/panel/galerias', ['fullName' => 'Marta Quispe', 'phone' => '+51 988 777 666', 'title' => 'Sesión familiar', 'selectionLimit' => 2]);
        $g = Gallery::query()->sole();
        $this->assertNull($g->reservation_id);
        $client = Client::query()->sole();
        $this->assertSame('Marta Quispe', $client->full_name);
        $this->assertSame($client->id, $g->client_id);
        $this->get("/panel/galerias/{$g->id}")->assertOk()->assertSee('Marta Quispe')->assertSee('wa.me/51988777666', false)->assertDontSee('Reserva ');
        $this->get('/panel/galerias')->assertSee('Sin reserva');
        $this->get("/panel/clientes/{$client->id}")->assertSee('Sesión familiar');
        $this->get("/panel/galerias/nueva?cliente={$client->id}")->assertSee('value="Marta Quispe"', false);

        // Mismo número: usa la misma ficha, no duplica.
        $this->post('/panel/galerias', ['fullName' => 'Marta Q.', 'phone' => '988777666', 'title' => 'Segunda sesión', 'selectionLimit' => 0]);
        $this->assertSame(1, Client::query()->count());

        // El flujo completo funciona sin reserva (sin historial que anotar).
        $this->post("/panel/galerias/{$g->id}/fotos", ['file' => $this->jpeg('A.jpg'), 'kind' => 'prueba'], ['Accept' => 'application/json'])->assertCreated();
        $this->put("/panel/galerias/{$g->id}/estado", ['status' => 'abierta'])->assertSessionHas('success');
        auth()->logout();
        $url = "/galeria/{$g->token}";
        $this->post($url, ['pin' => $g->pin]);
        $this->get($url)->assertSee('Hola Marta');
        $photo = GalleryPhoto::query()->where('gallery_id', $g->id)->value('id');
        $this->postJson("{$url}/elegir", ['photoId' => $photo, 'picked' => true])->assertJson(['count' => 1]);
        $this->post("{$url}/enviar")->assertRedirect($url);
        $this->assertSame('enviada', $g->fresh()->status);
        $this->assertSame(0, RequestEvent::query()->where('request_type', 'reservation')->where('note', 'like', '%Sesión familiar%')->count());

        // Se puede eliminar aunque ya haya elegido (se borra todo del servidor).
        $dir = app(GalleryService::class)->dir($g->id);
        $this->actingAs($this->user)->delete("/panel/galerias/{$g->id}")->assertRedirect('/panel/galerias');
        $this->assertNull(Gallery::query()->find($g->id));
        $this->assertSame(0, GalleryPhoto::query()->where('gallery_id', $g->id)->count());
        $this->assertDirectoryDoesNotExist($dir);
    }

    public function test_demasiadas_claves_equivocadas_bloquean(): void
    {
        $g = $this->openGallery();
        $wrong = $g->pin === '000000' ? '111111' : '000000';
        for ($i = 0; $i < 10; $i++) {
            $this->post("/galeria/{$g->token}", ['pin' => $wrong]);
        }
        $this->post("/galeria/{$g->token}", ['pin' => $g->pin])->assertSessionHas('error', 'Demasiados intentos. Espera unos minutos e inténtalo de nuevo.');
    }

    public function test_seleccion_por_enlace_externo_sin_subir_fotos(): void
    {
        $code = $this->postJson('/reservar-sesion', ['serviceId' => 'bodas', 'eventDate' => '2027-03-20', 'fullName' => 'Rosa Huamán', 'phone' => '999 111 222', 'acceptsTerms' => true])->json('code');
        $r = ReservationRequest::query()->where('code', $code)->sole();
        $this->actingAs($this->user);
        $this->post("/panel/reservas/{$r->id}/galeria", ['title' => 'Boda de Rosa', 'selectionLimit' => 5]);
        $g = Gallery::query()->sole();

        // Sin fotos ni enlace no se abre; con el enlace externo, sí.
        $this->put("/panel/galerias/{$g->id}/estado", ['status' => 'abierta'])->assertSessionHas('error', fn ($m) => str_contains($m, 'enlace externo'));
        $this->put("/panel/galerias/{$g->id}", ['title' => 'Boda de Rosa', 'selectionLimit' => 5, 'externalUrl' => 'javascript:alert(1)'])->assertSessionHasErrors('externalUrl');
        $this->put("/panel/galerias/{$g->id}", ['title' => 'Boda de Rosa', 'selectionLimit' => 5, 'externalUrl' => 'https://drive.google.com/drive/folders/abc'])->assertSessionHas('success');
        $this->put("/panel/galerias/{$g->id}/estado", ['status' => 'abierta'])->assertSessionHas('success');
        $this->get("/panel/galerias/{$g->id}")->assertSee('Fotos en enlace externo')->assertSee('escribirá aquí los números');
        auth()->logout();

        // El cliente ve el enlace y escribe su lista.
        $this->post("/galeria/{$g->token}", ['pin' => $g->pin]);
        $this->get("/galeria/{$g->token}")->assertSee('Mira tus fotos')->assertSee('https://drive.google.com/drive/folders/abc')->assertSee('Escribe tus elegidas');
        $this->post("/galeria/{$g->token}/lista", ['selection' => '3, 8', 'action' => 'guardar'])
            ->assertSessionHas('success', 'Guardamos tu lista (2 fotos). Puedes seguir editándola y enviarla cuando termines.');
        $this->assertSame('abierta', $g->fresh()->status);
        $this->post("/galeria/{$g->token}/lista", ['selection' => '1-6', 'action' => 'enviar'])
            ->assertSessionHas('error', 'Tu paquete incluye 5 fotos: quita 1 antes de enviar.')->assertSessionHasErrors('selection');
        $this->post("/galeria/{$g->token}/lista", ['selection' => '3, 8, 12-14', 'action' => 'enviar'])
            ->assertSessionHas('success', '¡Recibimos tu selección! Te avisaremos por WhatsApp cuando esté lista.');
        $g->refresh();
        $this->assertSame('enviada', $g->status);
        $this->assertSame(['3', '8', '12', '13', '14'], $g->writtenSelection());
        $this->assertTrue(RequestEvent::query()->where('note', 'El cliente envió su selección de «Boda de Rosa»: 5 fotos: 3, 8, 12, 13, 14')->exists());
        $this->get("/galeria/{$g->token}")->assertSee('Tu selección (5)')->assertDontSee('Escribe tus elegidas');
        $this->post("/galeria/{$g->token}/lista", ['selection' => '1', 'action' => 'enviar'])->assertSessionHas('error', 'Tu selección ya fue enviada. Si necesitas cambiarla, escríbenos.');

        // El estudio ve la lista y la descarga.
        $this->actingAs($this->user);
        $this->get("/panel/galerias/{$g->id}")->assertSee('Selección escrita por el cliente (5)')->assertSee('5 de 5 elegidas');
        $csv = $this->get("/panel/galerias/{$g->id}/seleccion.csv")->getContent();
        $this->assertStringContainsString('5,"14"', $csv);
        $this->assertSame(0, app(GalleryService::class)->cleanup()['galleries'], 'sin fotos de prueba no hay nada que borrar');
    }

    public function test_al_enviar_se_borran_las_no_elegidas_y_quedan_las_elegidas(): void
    {
        $g = $this->openGallery(2);
        $this->post("/galeria/{$g->token}", ['pin' => $g->pin]);
        $photos = GalleryPhoto::query()->where('gallery_id', $g->id)->orderBy('sort_order')->get();
        $service = app(GalleryService::class);
        $file = fn (GalleryPhoto $p) => $service->path($p);
        $this->postJson("/galeria/{$g->token}/elegir", ['photoId' => $photos[0]->id, 'picked' => true])->assertOk();
        $this->postJson("/galeria/{$g->token}/elegir", ['photoId' => $photos[2]->id, 'picked' => true])->assertOk();
        $this->assertFileExists($file($photos[1]));
        $this->post("/galeria/{$g->token}/enviar");

        // En el acto: la no elegida desaparece del servidor y de la base; las elegidas quedan.
        $this->assertFileDoesNotExist($file($photos[1]));
        $this->assertNull(GalleryPhoto::query()->find($photos[1]->id));
        $this->assertFileExists($file($photos[0]));
        $this->assertFileExists($file($photos[2]));
        $this->assertSame(['IMG_001.jpg', 'IMG_003.jpg'], GalleryPhoto::query()->where('gallery_id', $g->id)->orderBy('sort_order')->pluck('original_name')->all());
        $this->assertNotNull($g->fresh()->photos_purged_at);
        $this->assertTrue(RequestEvent::query()->where('note', 'like', 'Se borraron del servidor las 1 fotos no elegidas%Se conservan las 2 elegidas.')->exists());

        // El cliente sigue viendo sus elegidas; no puede elegir más.
        $this->get("/galeria/{$g->token}")->assertSee('Recibimos tu selección')->assertSee('IMG_003.jpg');
        $this->get("/galeria/{$g->token}/foto/{$photos[0]->id}")->assertOk();
        $this->get("/galeria/{$g->token}/foto/{$photos[1]->id}")->assertNotFound();

        // El estudio: ve las elegidas, el CSV y el aviso en Recordatorios; no puede subir ni reabrir.
        $this->actingAs($this->user);
        $this->get("/panel/galerias/{$g->id}")->assertSee('Las fotos que no eligió se borraron del servidor')->assertSee('Elegidas (2)')->assertSee('IMG_003.jpg');
        $this->assertStringContainsString('IMG_003.jpg', $this->get("/panel/galerias/{$g->id}/seleccion.csv")->getContent());
        $this->get('/panel/recordatorios')->assertSee('Rosa Huamán eligió sus fotos')->assertSee('2 fotos elegidas');
        $this->post("/panel/galerias/{$g->id}/fotos", ['file' => $this->jpeg('IMG_009.jpg'), 'kind' => 'prueba'], ['Accept' => 'application/json'])->assertStatus(409);
        $this->artisan('ak:galleries-cleanup')->expectsOutput('Galerías vencidas cerradas: 0. Galerías limpiadas: 0. Fotos borradas: 0.');
    }

    public function test_plazo_de_3_dias_se_cierra_sola_avisa_y_se_puede_extender(): void
    {
        $g = $this->openGallery(2);
        $this->assertNotNull($g->selection_deadline);
        $this->assertEqualsWithDelta(now()->addDays(3)->getTimestamp(), $g->selection_deadline->getTimestamp(), 5);
        $this->post("/galeria/{$g->token}", ['pin' => $g->pin]);
        $this->get("/galeria/{$g->token}")->assertSee('para elegir y enviar tus fotos');
        $photo = GalleryPhoto::query()->where('gallery_id', $g->id)->orderBy('sort_order')->value('id');

        // A 1 día del plazo: aviso en Recordatorios.
        $this->travel(2)->days();
        $this->actingAs($this->user)->get('/panel/recordatorios')->assertSee('A Rosa Huamán se le acaba el plazo para elegir');
        auth()->logout();

        // Pasado el plazo: el cliente ya no puede elegir y la galería se cierra sola.
        $this->travel(1)->days();
        $this->travel(1)->minutes();
        $this->postJson("/galeria/{$g->token}/elegir", ['photoId' => $photo, 'picked' => true])->assertStatus(409)
            ->assertJsonPath('message', 'El plazo para elegir tus fotos terminó. Escríbenos por WhatsApp si necesitas más tiempo.');
        $g->refresh();
        $this->assertSame('cerrada', $g->status);
        $this->assertNotNull($g->expired_at);
        $this->get("/galeria/{$g->token}")->assertSee('El plazo para elegir terminó');
        $this->assertTrue(RequestEvent::query()->where('note', 'like', '%venció el plazo para elegir sin selección y se cerró sola%')->exists());

        // El estudio lo ve en Recordatorios y le da 3 días más.
        $this->actingAs($this->user);
        $this->get('/panel/recordatorios')->assertSee('Rosa Huamán no eligió sus fotos a tiempo');
        $this->get("/panel/galerias/{$g->id}")->assertSee('Venció el plazo');
        $this->put("/panel/galerias/{$g->id}/plazo")->assertSessionHas('success');
        $g->refresh();
        $this->assertSame('abierta', $g->status);
        $this->assertNull($g->expired_at);
        $this->assertTrue($g->selection_deadline->isFuture());
        auth()->logout();
        $this->postJson("/galeria/{$g->token}/elegir", ['photoId' => $photo, 'picked' => true])->assertOk();
    }

    public function test_galeria_vencida_borra_sus_fotos_a_los_7_dias(): void
    {
        $g = $this->openGallery(2);
        $photos = GalleryPhoto::query()->where('gallery_id', $g->id)->get();
        $file = fn (GalleryPhoto $p) => app(GalleryService::class)->path($p);

        // La limpieza nocturna cierra la vencida aunque nadie la abra.
        $this->travel(3)->days();
        $this->travel(1)->minutes();
        $this->artisan('ak:galleries-cleanup')->expectsOutput('Galerías vencidas cerradas: 1. Galerías limpiadas: 0. Fotos borradas: 0.');
        $this->assertSame('cerrada', $g->fresh()->status);
        $this->travel(6)->days();
        $this->artisan('ak:galleries-cleanup')->expectsOutput('Galerías vencidas cerradas: 0. Galerías limpiadas: 0. Fotos borradas: 0.');
        $this->travel(1)->days();
        $this->artisan('ak:galleries-cleanup')->expectsOutput('Galerías vencidas cerradas: 0. Galerías limpiadas: 1. Fotos borradas: 3.');
        foreach ($photos as $p) {
            $this->assertFileDoesNotExist($file($p));
        }
        $this->assertSame(0, GalleryPhoto::query()->where('gallery_id', $g->id)->count());
        // Ya sin fotos: no se puede extender y sale de Recordatorios.
        $this->actingAs($this->user)->put("/panel/galerias/{$g->id}/plazo")->assertSessionHas('error', fn ($m) => str_contains($m, 'crea una galería nueva'));
        $this->get('/panel/recordatorios')->assertDontSee('no eligió sus fotos a tiempo');
    }
}
