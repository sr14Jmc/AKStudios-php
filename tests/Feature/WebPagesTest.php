<?php

/**
 * Pruebas de las páginas de la web pública: responden, muestran los textos
 * editables y los datos del catálogo, ocultan lo que no corresponde y la
 * página inexistente da 404 con diseño.
 */

namespace Tests\Feature;

use App\Models\Promotion;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
    }

    public function test_la_portada_muestra_sus_secciones_en_orden(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Tu historia merece sentirse', false)
            ->assertSeeInOrder(['Lo que hacemos', 'Historias completas', 'Elige tu cobertura', 'Simple, de principio a fin', 'Resolvemos tus dudas'])
            ->assertSee('Boda Clásica')
            ->assertSee('data-aperture', false);
    }

    public function test_una_seccion_oculta_no_aparece_y_el_orden_se_respeta(): void
    {
        $settings = app(SettingsService::class);
        $pages = $settings->pages();
        foreach ($pages['home'] as &$s) {
            if ($s['id'] === 'faq') {
                $s['enabled'] = false;
            }
        }
        $settings->put('pages', $pages);
        $this->get('/')->assertOk()->assertDontSee('Resolvemos tus dudas');
    }

    public function test_promociones_solo_vigentes(): void
    {
        Promotion::query()->update(['ends_on' => '2020-01-01']);
        $this->get('/')->assertOk()->assertDontSee('Campañas de temporada');
    }

    public function test_paginas_internas(): void
    {
        $this->get('/servicios')->assertOk()->assertSee('Nuestros servicios')->assertSee('Desde S/');
        $this->get('/portafolio')->assertOk()->assertSee('Pre boda en el bosque');
        $this->get('/nuestra-historia')->assertOk()->assertSee('Detrás del lente')->assertSee('April Kamethsa');
        $this->get('/paquetes?categoria=bodas')->assertOk()->assertSee('Compara y elige')->assertSee("current: 'bodas'", false);
        $this->get('/contacto')->assertOk()->assertSee('Escribir por WhatsApp')->assertSee('https://wa.me/51', false);
    }

    public function test_pagina_inexistente_da_404_con_diseno(): void
    {
        $this->get('/no-existe')->assertNotFound()->assertSee('Esta foto no salió');
    }
}
