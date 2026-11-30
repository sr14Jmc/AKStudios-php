<?php

/**
 * ak:import-photos: importa fotos a la biblioteca (WebP liviano de 1920 px
 * como máximo), las asigna a servicios y promociones, no duplica una foto ya
 * importada y no pisa una foto ya puesta salvo con --replace.
 */

namespace Tests\Feature;

use App\Models\Category;
use App\Models\MediaAsset;
use App\Models\PortfolioItem;
use App\Models\Promotion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportPhotosTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ak-import-'.uniqid();
        mkdir($this->dir.DIRECTORY_SEPARATOR.'media', 0777, true);
        config(['ak.media_dir' => $this->dir.DIRECTORY_SEPARATOR.'media']);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->dir.DIRECTORY_SEPARATOR.'{,media'.DIRECTORY_SEPARATOR.'}*.*', GLOB_BRACE) ?: []);
        @rmdir($this->dir.DIRECTORY_SEPARATOR.'media');
        @rmdir($this->dir);
        parent::tearDown();
    }

    private function jpeg(string $name, int $w, int $h): string
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 120, 80, 40));
        $path = $this->dir.DIRECTORY_SEPARATOR.$name;
        imagejpeg($img, $path);

        return $path;
    }

    private function list(array $items): string
    {
        $path = $this->dir.DIRECTORY_SEPARATOR.'lista.json';
        file_put_contents($path, json_encode($items));

        return $path;
    }

    public function test_importa_asigna_y_no_duplica(): void
    {
        $promo = Promotion::query()->value('title');
        $list = $this->list([
            ['file' => $this->jpeg('BODA-1.JPG', 4000, 2667), 'alt' => 'Pareja en el bosque', 'category' => 'bodas'],
            ['file' => $this->jpeg('PROMO-1.JPG', 2000, 3000), 'alt' => 'Promo', 'promotion' => $promo],
            ['file' => $this->dir.DIRECTORY_SEPARATOR.'no-existe.jpg', 'category' => 'video'],
        ]);

        $this->artisan('ak:import-photos', ['list' => $list])->expectsOutputToContain('No existe')->assertSuccessful();
        $boda = MediaAsset::query()->where('original_name', 'BODA-1.JPG')->sole();
        $this->assertSame([1920, 1280, 'Pareja en el bosque'], [$boda->width, $boda->height, $boda->alt]);
        $this->assertSame('/uploads/media/'.$boda->file_name, Category::query()->find('bodas')->image);
        $this->assertStringStartsWith('/uploads/media/', Promotion::query()->where('title', $promo)->value('image'));
        $this->assertNull(Category::query()->find('video')->image);

        // Otra vez: no duplica ni pisa; con --replace sí reemplaza.
        Category::query()->whereKey('bodas')->update(['image' => '/uploads/media/otra.webp']);
        $this->artisan('ak:import-photos', ['list' => $list])->expectsOutputToContain('ya tenía foto')->assertSuccessful();
        $this->assertSame(2, MediaAsset::query()->count());
        $this->assertSame('/uploads/media/otra.webp', Category::query()->find('bodas')->image);
        $this->artisan('ak:import-photos', ['list' => $list, '--replace' => true])->assertSuccessful();
        $this->assertSame('/uploads/media/'.$boda->file_name, Category::query()->find('bodas')->image);
    }

    public function test_crea_trabajos_del_portafolio_una_sola_vez(): void
    {
        $before = PortfolioItem::query()->count();
        $list = $this->list([
            ['file' => $this->jpeg('PB-91.JPG', 3000, 2000), 'alt' => 'Beso con la ciudad de fondo',
                'portfolio' => ['title' => 'Pre boda en el mirador', 'category' => 'Bodas', 'shape' => 'wide', 'sortOrder' => 20]],
        ]);

        $this->artisan('ak:import-photos', ['list' => $list])->assertSuccessful();
        $this->artisan('ak:import-photos', ['list' => $list])->expectsOutputToContain('ya estaba')->assertSuccessful();
        $item = PortfolioItem::query()->where('title', 'Pre boda en el mirador')->sole();
        $this->assertSame([$before + 1, 'wide', false, true], [PortfolioItem::query()->count(), $item->shape, (bool) $item->on_home, (bool) $item->active]);
        $this->get('/portafolio')->assertSee('Pre boda en el mirador')->assertSee($item->image);
    }
}
