<?php

/**
 * Pruebas del catálogo en el panel (servicios, paquetes, extras) y de la
 * biblioteca de fotos: altas con id legible, ediciones que la web ve,
 * atajos de destacar y ocultar, fotos convertidas a WebP y protegidas si
 * están en uso.
 */

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Extra;
use App\Models\MediaAsset;
use App\Models\Package;
use App\Models\User;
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
        $this->assertSame(2400, $asset->width);
        $this->assertSame(1600, $asset->height);
        $file = $this->mediaDir.DIRECTORY_SEPARATOR.$asset->file_name;
        $this->assertSame(IMAGETYPE_WEBP, getimagesize($file)[2]);

        $this->getJson('/panel/fotos/lista')->assertJsonPath('0.url', $url);
        $this->get('/panel/fotos')->assertSee('2400×1600');

        // No es imagen.
        $this->post('/panel/fotos', ['file' => UploadedFile::fake()->createWithContent('virus.jpg', 'hola')], ['Accept' => 'application/json'])
            ->assertStatus(415)->assertJsonPath('message', 'El archivo no es una imagen válida. Usa JPG, PNG, WebP o AVIF.');

        // En uso por un servicio: no se borra.
        Category::query()->whereKey('bodas')->update(['image' => $url]);
        $this->delete("/panel/fotos/{$asset->id}")->assertSessionHas('error', fn ($m) => str_contains($m, 'Bodas'));
        $this->assertFileExists($file);
        Category::query()->whereKey('bodas')->update(['image' => null]);
        $this->delete("/panel/fotos/{$asset->id}")->assertSessionHas('success');
        $this->assertFileDoesNotExist($file);
    }
}
