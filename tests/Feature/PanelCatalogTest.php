<?php

/**
 * Pruebas del catálogo en el panel (servicios, paquetes, extras) y de la
 * biblioteca de fotos: altas con id legible, ediciones que la web ve,
 * atajos de destacar y ocultar, eliminar solo lo que nadie usó, fotos
 * convertidas a WebP con copias livianas y protegidas si están en uso.
 */

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Extra;
use App\Models\MediaAsset;
use App\Models\Package;
use App\Models\ReservationRequest;
use App\Models\User;
use App\Support\Img;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PanelCatalogTest extends TestCase
{
    use RefreshDatabase;

    private string $mediaDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->mediaDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ak-media-'.uniqid();
        config(['ak.media_dir' => $this->mediaDir]);
        $this->actingAs(User::factory()->create());
    }

    protected function tearDown(): void
    {
        foreach (glob($this->mediaDir.DIRECTORY_SEPARATOR.'*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir($this->mediaDir);
        parent::tearDown();
    }

    /** Foto JPEG de prueba de 3000×2000 px. */
    private function photo(string $name = 'Foto de boda.jpg'): UploadedFile
    {
        $img = imagecreatetruecolor(3000, 2000);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 150, 40));
        ob_start();
        imagejpeg($img);

        return UploadedFile::fake()->createWithContent($name, (string) ob_get_clean());
    }

    public function test_servicios_alta_edicion_y_web(): void
    {
        $this->get('/panel/servicios')->assertOk()->assertSee('Bodas')->assertSee('Sin foto');
        $this->post('/panel/servicios', ['name' => 'Sesión de Graduación', 'summary' => 'Fotos de promoción.', 'sortOrder' => '20', 'active' => '1'])
            ->assertRedirect('/panel/servicios');
        $new = Category::query()->findOrFail('sesion-de-graduacion');
        $this->assertTrue($new->active);
        $this->get('/servicios')->assertSee('Sesión de Graduación');

        // Renombrar no cambia el id; ocultarlo lo saca de la web.
        $this->put("/panel/servicios/{$new->id}", ['name' => 'Graduaciones', 'summary' => '', 'sortOrder' => '20'])->assertSessionHas('success');
        $this->assertFalse($new->fresh()->active);
        $this->get('/servicios')->assertDontSee('Graduaciones');
        $this->post('/panel/servicios', ['name' => 'X'])->assertSessionHasErrors('name');
    }

    public function test_paquetes_alta_atajos_y_web(): void
    {
        $this->get('/panel/paquetes')->assertOk()->assertSee('Boda Clásica');
        $this->post('/panel/paquetes', [
            'categoryId' => 'bodas', 'name' => 'Boda Íntima', 'price' => '1,200.50', 'regularPrice' => '1500', 'duration' => '4 horas',
            'delivery' => '15 días hábiles', 'deliverables' => "Fotos editadas\n\nVideo resumen", 'depositPercent' => '40',
            'sortOrder' => '5', 'active' => '1', 'featured' => '1', 'badge' => '',
        ])->assertRedirect('/panel/paquetes');
        $p = Package::query()->findOrFail('boda-intima');
        $this->assertSame(120050, $p->price_cents);
        $this->assertSame(150000, $p->regular_price_cents);
        $this->assertSame(['Fotos editadas', 'Video resumen'], $p->deliverables);
        $this->assertSame('Más elegido', $p->badge);
        $this->get('/paquetes?categoria=bodas')->assertSee('Boda Íntima');

        $this->put("/panel/paquetes/{$p->id}/destacar")->assertRedirect();
        $this->assertNull($p->fresh()->badge);
        $this->put("/panel/paquetes/{$p->id}/visible");
        $this->assertFalse($p->fresh()->active);
        $this->get('/paquetes?categoria=bodas')->assertDontSee('Boda Íntima');

        // Mismo nombre: id con número.
        $this->post('/panel/paquetes', ['categoryId' => 'bodas', 'name' => 'Boda Íntima', 'price' => '100', 'duration' => '1 h', 'delivery' => '7 días', 'depositPercent' => '50']);
        $this->assertTrue(Package::query()->whereKey('boda-intima-2')->exists());
        $this->post('/panel/paquetes', ['categoryId' => 'nada', 'name' => '', 'price' => 'abc', 'depositPercent' => '150'])
            ->assertSessionHasErrors(['categoryId', 'name', 'price', 'duration', 'delivery', 'depositPercent']);
    }

    public function test_extras(): void
    {
        $this->post('/panel/extras', ['name' => 'Álbum de firmas', 'price' => '90', 'unit' => 'c/u', 'allowsQuantity' => '1', 'active' => '1'])->assertRedirect('/panel/extras');
        $e = Extra::query()->findOrFail('album-de-firmas');
        $this->assertTrue($e->allows_quantity);
        $this->get('/panel/extras')->assertSee('S/ 90 c/u · permite cantidad');
        $this->get('/cotizar')->assertSee('Álbum de firmas');
        $this->put("/panel/extras/{$e->id}", ['name' => 'Álbum de firmas', 'price' => '95', 'unit' => 'c/u']);
        $this->assertFalse($e->fresh()->active);
        $this->get('/cotizar')->assertDontSee('Álbum de firmas');
    }

    public function test_fotos_se_optimizan_y_no_se_borran_si_estan_en_uso(): void
    {
        $res = $this->post('/panel/fotos', ['file' => $this->photo(), 'alt' => 'Boda'], ['Accept' => 'application/json'])->assertCreated();
        $url = $res->json('url');
        $this->assertMatchesRegularExpression('#^/uploads/media/[0-9a-f-]{36}\.webp$#', $url);
        $asset = MediaAsset::query()->sole();
        $this->assertSame(1920, $asset->width);
        $this->assertSame(1280, $asset->height);
        $file = $this->mediaDir.DIRECTORY_SEPARATOR.$asset->file_name;
        $this->assertSame(IMAGETYPE_WEBP, getimagesize($file)[2]);

        // Copias livianas para la web (400, 800 y 1200 px de ancho).
        foreach ([400, 800, 1200] as $w) {
            $this->assertSame($w, getimagesize($this->mediaDir.DIRECTORY_SEPARATOR.basename($url, '.webp')."-{$w}.webp")[0]);
        }
        $this->getJson('/panel/fotos/lista')->assertJsonPath('0.url', $url)->assertJsonPath('0.thumb', str_replace('.webp', '-400.webp', $url));
        $this->get('/panel/fotos')->assertSee('1920×1280');

        // No es imagen.
        $this->post('/panel/fotos', ['file' => UploadedFile::fake()->createWithContent('virus.jpg', 'hola')], ['Accept' => 'application/json'])
            ->assertStatus(415)->assertJsonPath('message', 'El archivo no es una imagen válida. Usa JPG, PNG, WebP o AVIF.');

        // En uso por un servicio: no se borra.
        Category::query()->whereKey('bodas')->update(['image' => $url]);
        Img::flush();
        $base = basename($url, '.webp');
        $this->get('/servicios')->assertSee("/uploads/media/{$base}-400.webp 400w, /uploads/media/{$base}-800.webp 800w, /uploads/media/{$base}-1200.webp 1200w, {$url} 1920w", false);
        $this->delete("/panel/fotos/{$asset->id}")->assertSessionHas('error', fn ($m) => str_contains($m, 'Bodas'));
        $this->assertFileExists($file);
        // Imagen para compartir en redes: JPG de 1200 px que se crea al pedirla.
        $this->assertSame("/uploads/media/{$base}-og.jpg", Img::social($url));
        $this->assertSame([1200, 800, IMAGETYPE_JPEG], array_slice(getimagesize($this->mediaDir."/{$base}-og.jpg"), 0, 3));
        Category::query()->whereKey('bodas')->update(['image' => null]);
        $this->delete("/panel/fotos/{$asset->id}")->assertSessionHas('success');
        $this->assertFileDoesNotExist($file);
        $this->assertSame([], glob($this->mediaDir.DIRECTORY_SEPARATOR.'*'), 'también se borran las copias');
    }

    public function test_fotos_antiguas_reciben_copias_livianas_sin_tocar_la_original(): void
    {
        mkdir($this->mediaDir, 0775, true);
        $id = '0b0fc8f7-f478-4a88-84cd-657a4a031d91';
        $path = $this->mediaDir.DIRECTORY_SEPARATOR."{$id}.webp";
        imagewebp(imagecreatetruecolor(1000, 1500), $path, 80);
        $before = md5_file($path);
        Img::flush();
        $this->assertNull(Img::srcset("/uploads/media/{$id}.webp"), 'sin copias: se usa la original');

        $this->artisan('ak:media-variants')->expectsOutput('Fotos revisadas: 1. Copias livianas nuevas: 2.')->assertSuccessful();
        $this->artisan('ak:media-variants')->expectsOutput('Fotos revisadas: 1. Copias livianas nuevas: 0.')->assertSuccessful();
        $this->assertSame($before, md5_file($path), 'la original no cambia');
        $this->assertSame([400, 600], array_slice(getimagesize($this->mediaDir."/{$id}-400.webp"), 0, 2));
        $this->assertFileDoesNotExist($this->mediaDir."/{$id}-1200.webp", 'no se agranda');
        Img::flush();
        $this->assertSame("/uploads/media/{$id}-400.webp 400w, /uploads/media/{$id}-800.webp 800w, /uploads/media/{$id}.webp 1000w", Img::srcset("/uploads/media/{$id}.webp"));
        $this->assertStringStartsWith('/images/portafolio/p1-400.webp 400w, ', Img::srcset('/images/portafolio/p1.webp'), 'portafolio inicial');
        $this->assertNull(Img::srcset('/images/brand/isotipo-blanco.webp'), 'otras imágenes: tal cual');
        $this->assertNull(Img::srcset('/images/portafolio/p1-400.webp'), 'una copia no tiene copias');
    }

    public function test_ocultar_y_eliminar_servicios_y_paquetes(): void
    {
        // Ocultar un servicio desde la lista: se va de la web con sus paquetes.
        $this->get('/panel/servicios')->assertSee('Ocultar Bodas')->assertSee('Eliminar Bodas');
        $this->put('/panel/servicios/bodas/visible')->assertSessionHas('success', '«Bodas» y sus paquetes quedaron ocultos en la web.');
        $this->get('/paquetes')->assertDontSee('Boda Clásica');
        $this->put('/panel/servicios/bodas/visible')->assertSessionHas('success', '«Bodas» ya se ve en la web.');
        $this->get('/paquetes')->assertSee('Boda Clásica');

        // Un paquete sin uso se elimina.
        $this->get('/panel/paquetes/boda-civil')->assertSee('¿Eliminar este paquete?');
        $this->delete('/panel/paquetes/boda-civil')->assertRedirect('/panel/paquetes')->assertSessionHas('success', 'Paquete «Boda Civil» eliminado.');
        $this->assertFalse(Package::query()->whereKey('boda-civil')->exists());

        // Con una reserva: no se elimina (los contratos lo leen); se sugiere ocultarlo.
        auth()->logout();
        $this->travelTo(new \DateTimeImmutable('2026-11-26 10:00:00', new \DateTimeZone('America/Lima')));
        $this->postJson('/reservar-sesion', ['serviceId' => 'bodas', 'packageId' => 'boda-clasica', 'eventDate' => '2026-12-12', 'fullName' => 'Rosa Huamán', 'phone' => '953 119 385', 'acceptsTerms' => true])->assertCreated();
        $this->actingAs(User::factory()->create());
        $this->assertSame('boda-clasica', ReservationRequest::query()->sole()->package_id);
        $this->delete('/panel/paquetes/boda-clasica')
            ->assertSessionHas('error', '«Boda Clásica» no se puede eliminar porque aparece en 1 reserva. Ocúltalo y ya no se verá en la web.');
        $this->assertTrue(Package::query()->whereKey('boda-clasica')->exists());
        $this->get('/panel/paquetes/boda-clasica')->assertSee('No se puede eliminar porque aparece en 1 reserva');
        $this->get('/panel/paquetes')->assertSee('No se puede eliminar: aparece en 1 reserva');
        $this->delete('/panel/servicios/bodas')->assertSessionHas('error', fn ($m) => str_contains($m, 'tiene 1 reserva y 1 paquete ya usado'));
        $this->assertTrue(Category::query()->whereKey('bodas')->exists());

        // Un servicio nuevo sin uso se elimina junto con sus paquetes.
        $this->post('/panel/servicios', ['name' => 'Graduaciones', 'summary' => '', 'sortOrder' => '30', 'active' => '1']);
        $this->post('/panel/paquetes', ['categoryId' => 'graduaciones', 'name' => 'Promo Grad', 'price' => '300', 'duration' => '2 h', 'delivery' => '7 días', 'depositPercent' => '50', 'active' => '1']);
        $this->assertTrue(Package::query()->whereKey('promo-grad')->exists());
        $this->get('/panel/servicios/graduaciones')->assertSee('¿Eliminar este servicio y su paquete?');
        $this->delete('/panel/servicios/graduaciones')->assertRedirect('/panel/servicios')->assertSessionHas('success', 'Servicio «Graduaciones» eliminado.');
        $this->assertFalse(Category::query()->whereKey('graduaciones')->exists());
        $this->assertFalse(Package::query()->whereKey('promo-grad')->exists());

        // Lo eliminado no vuelve en el siguiente despliegue (db:seed).
        $this->seed();
        $this->assertFalse(Package::query()->whereKey('boda-civil')->exists());
    }

    public function test_el_catalogo_inicial_no_reaparece_si_se_eliminan_todos_los_servicios(): void
    {
        Package::query()->delete();
        Category::query()->delete();
        $this->seed();
        $this->assertSame(0, Category::query()->count());
    }
}
