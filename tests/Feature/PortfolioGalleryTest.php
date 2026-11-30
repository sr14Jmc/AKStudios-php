<?php

/**
 * Galería pública de cada trabajo del portafolio: el panel crea el trabajo
 * (con su dirección), sube varias fotos (grande + miniatura livianas), las
 * ordena y las quita; la web muestra la página del trabajo con su historia y
 * fotos, la tarjeta del mosaico lleva a ella, los ocultos no se ven y las
 * direcciones viejas del WordPress (/galerias/…) redirigen.
 */

namespace Tests\Feature;

use App\Models\PortfolioItem;
use App\Models\PortfolioPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PortfolioGalleryTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ak-portfolio-'.uniqid();
        config(['ak.portfolio_dir' => $this->dir]);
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

    private function jpeg(string $name, int $w = 3000, int $h = 2000): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 90, 120, 60));
        ob_start();
        imagejpeg($img);

        return UploadedFile::fake()->createWithContent($name, (string) ob_get_clean());
    }

    public function test_panel_crea_sube_ordena_y_quita_fotos(): void
    {
        $this->actingAs(User::factory()->create());
        // Sin portada: ahora se puede (se usará la primera foto).
        $this->post('/panel/portafolio', ['title' => 'Pre boda en el mirador', 'category' => 'Bodas', 'shape' => 'wide', 'story' => "Una tarde en el mirador.\n\nCon toda la ciudad de fondo.", 'active' => '1']);
        $item = PortfolioItem::query()->where('title', 'Pre boda en el mirador')->sole();
        $this->assertSame('pre-boda-en-el-mirador', $item->slug);

        foreach (['A.jpg', 'B.jpg', 'C.jpg'] as $name) {
            $this->post("/panel/portafolio/{$item->id}/fotos", ['file' => $this->jpeg($name)], ['Accept' => 'application/json'])->assertCreated();
        }
        $photos = PortfolioPhoto::query()->orderBy('sort_order')->get();
        $this->assertSame(['A.jpg', 'B.jpg', 'C.jpg'], $photos->pluck('original_name')->all());
        $this->assertSame(1920, $photos[0]->width);
        $full = $this->dir.DIRECTORY_SEPARATOR.$item->id.DIRECTORY_SEPARATOR.$photos[0]->id.'.webp';
        $thumb = $this->dir.DIRECTORY_SEPARATOR.$item->id.DIRECTORY_SEPARATOR.$photos[0]->id.'-sm.webp';
        $this->assertSame([800, IMAGETYPE_WEBP], [getimagesize($thumb)[0], getimagesize($thumb)[2]]);
        $this->assertLessThan(filesize($full), filesize($thumb));

        $this->get("/panel/portafolio/{$item->id}")->assertSee('Galería del trabajo · 3 fotos')->assertSee('Portada');
        $this->put("/panel/portafolio/{$item->id}/fotos/{$photos[2]->id}/mover", ['dir' => -1]);
        $this->assertSame(['A.jpg', 'C.jpg', 'B.jpg'], PortfolioPhoto::query()->orderBy('sort_order')->pluck('original_name')->all());
        $this->delete("/panel/portafolio/{$item->id}/fotos/{$photos[0]->id}")->assertSessionHas('success');
        $this->assertFileDoesNotExist($full);
        $this->assertFileDoesNotExist($thumb);
        $this->get('/panel/portafolio')->assertSee('2 fotos en su galería');

        // Eliminar el trabajo borra su galería.
        $this->delete("/panel/portafolio/{$item->id}");
        $this->assertSame(0, PortfolioPhoto::query()->count());
        $this->assertDirectoryDoesNotExist($this->dir.DIRECTORY_SEPARATOR.$item->id);
    }

    public function test_pagina_publica_del_trabajo(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/panel/portafolio', ['title' => 'Detrás de la nariz roja', 'category' => 'Marca personal', 'shape' => 'square', 'story' => 'Un clown y su historia.', 'active' => '1', 'onHome' => '1']);
        $item = PortfolioItem::query()->where('slug', 'detras-de-la-nariz-roja')->sole();
        $this->post("/panel/portafolio/{$item->id}/fotos", ['file' => $this->jpeg('N1.jpg')], ['Accept' => 'application/json']);
        $this->post("/panel/portafolio/{$item->id}/fotos", ['file' => $this->jpeg('N2.jpg', 2000, 3000)], ['Accept' => 'application/json']);
        auth()->logout();
        $photo = PortfolioPhoto::query()->orderBy('sort_order')->first();

        $this->get('/portafolio')->assertSee('/portafolio/detras-de-la-nariz-roja')->assertSee('ver 2 fotos');
        $this->get('/')->assertSee('/portafolio/detras-de-la-nariz-roja');
        $this->get('/portafolio/detras-de-la-nariz-roja')->assertOk()
            ->assertSee('Detrás de la nariz roja')->assertSee('Un clown y su historia.')->assertSee('2 fotografías')
            ->assertSee($photo->thumbUrl())->assertSee('Contemos tu historia')
            ->assertSee('<meta property="og:image" content="'.url($photo->url()).'">', false);
        $this->get('/portafolio/no-existe')->assertNotFound();

        // Oculto: ya no se ve.
        $item->update(['active' => false]);
        $this->get('/portafolio/detras-de-la-nariz-roja')->assertNotFound();
        $item->update(['active' => true]);

        // Direcciones del WordPress.
        $this->get('/galerias/detras-de-la-nariz-roja')->assertRedirect('/portafolio/detras-de-la-nariz-roja');
        $this->get('/galerias/una-que-ya-no-existe')->assertRedirect('/portafolio');
        $this->get('/galerias')->assertRedirect('/portafolio');
    }
}
