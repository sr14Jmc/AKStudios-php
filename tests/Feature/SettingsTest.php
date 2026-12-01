<?php

/**
 * Pruebas de ajustes y datos iniciales: el catálogo y el contenido se cargan
 * una sola vez, y los textos de la web se completan con los iniciales
 * (mismos casos que `pages.test.ts` de la versión React).
 */

namespace Tests\Feature;

use App\Models\Package;
use App\Models\PortfolioItem;
use App\Models\Promotion;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_datos_iniciales_se_cargan_una_sola_vez(): void
    {
        $this->seed();
        $this->seed();
        $this->assertSame(27, Package::query()->count());
        $this->assertSame(2, Promotion::query()->count());
        $this->assertSame(6, PortfolioItem::query()->count());
        $this->assertSame('Boda Clásica', Package::query()->find('boda-clasica')->name);
    }

    public function test_sin_cambios_devuelve_los_textos_publicados(): void
    {
        $pages = app(SettingsService::class)->pages();
        $this->assertSame('Tu historia merece sentirse para siempre', $pages['hero']['title']);
        $this->assertCount(12, $pages['home']);
        $this->assertCount(6, $pages['faqs']);
        $this->assertSame('Detrás del lente', $pages['pages']['historia']['title']);
    }

    public function test_guarda_y_completa_lo_que_falta(): void
    {
        $settings = app(SettingsService::class);
        $settings->put('pages', ['hero' => ['title' => 'Otro título'], 'home' => [['id' => 'faq', 'enabled' => false, 'eyebrow' => '', 'title' => 'Dudas', 'description' => ''], ['id' => 'vieja', 'enabled' => true]]]);
        $pages = $settings->pages();
        $this->assertSame('Otro título', $pages['hero']['title']);
        $this->assertSame('para siempre', $pages['hero']['highlight']);
        // Lo guardado se respeta; las secciones que faltan entran en su lugar del orden inicial.
        $faq = collect($pages['home'])->firstWhere('id', 'faq');
        $this->assertSame([false, 'Dudas'], [$faq['enabled'], $faq['title']]);
        $this->assertSame(['hero', 'cta'], [$pages['home'][0]['id'], end($pages['home'])['id']]);
        $this->assertCount(12, $pages['home']);
        $this->assertNotContains('vieja', array_column($pages['home'], 'id'));
        $this->assertSame('Detrás del lente', $pages['pages']['historia']['title']);
    }

    public function test_datos_del_estudio_con_numero_de_whatsapp(): void
    {
        $site = app(SettingsService::class)->site();
        $this->assertSame('AK JhamilMc Studios', $site['name']);
        $this->assertMatchesRegularExpression('/^51\d{9}$/', $site['phones'][0]['e164']);
        $this->assertSame(3, app(SettingsService::class)->availabilityRules()['maxPerDay']);
    }
}
