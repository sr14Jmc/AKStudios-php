<?php

/**
 * Pruebas del contenido de la web desde el panel: promociones (vigencia),
 * testimonios, portafolio (foto obligatoria, inicio), textos de la web
 * (orden de secciones, validación) y datos y redes (WhatsApp calculado).
 */

namespace Tests\Feature;

use App\Models\PortfolioItem;
use App\Models\Promotion;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(new \DateTimeImmutable('2026-11-30 10:00:00', new \DateTimeZone('America/Lima')));
        $this->actingAs(User::factory()->create());
    }

    public function test_promociones_vigencia_y_web(): void
    {
        $this->get('/panel/promociones')->assertOk();
        $promo = ['title' => 'Navidad en familia', 'description' => 'Sesión navideña con decorado.', 'status' => 'publicada', 'startsOn' => '2026-11-25',
            'endsOn' => '2026-12-24', 'datesConfirmed' => '1', 'price' => '199', 'regularPrice' => '250', 'ctaLabel' => 'Reservar', 'ctaHref' => '/reservar-sesion', 'sortOrder' => '1'];
        $this->post('/panel/promociones', $promo)->assertRedirect('/panel/promociones');
        $p = Promotion::query()->where('title', 'Navidad en familia')->sole();
        $this->assertSame(19900, $p->price_cents);
        $this->get('/panel/promociones')->assertSee('En la web ahora');
        $this->get('/')->assertSee('Navidad en familia');

        $this->put("/panel/promociones/{$p->id}", ['status' => 'pausada'] + $promo);
        $this->get('/')->assertDontSee('Navidad en familia');

        $this->post('/panel/promociones', ['endsOn' => '2026-11-01', 'ctaHref' => 'reservar'] + $promo)->assertSessionHasErrors(['endsOn', 'ctaHref']);
        $this->delete("/panel/promociones/{$p->id}")->assertRedirect('/panel/promociones');
        $this->assertModelMissing($p);
    }

    public function test_promocion_con_pagina_para_compartir_en_redes(): void
    {
        $this->post('/panel/promociones', ['title' => 'Navidad en familia', 'description' => 'Sesión navideña con decorado.', 'status' => 'publicada', 'startsOn' => '2026-11-25',
            'endsOn' => '2026-12-24', 'price' => '199', 'ctaLabel' => 'Reservar', 'ctaHref' => '/reservar-sesion', 'sortOrder' => '1', 'image' => '/images/portafolio/p1.webp']);
        $p = Promotion::query()->where('title', 'Navidad en familia')->sole();
        $url = $p->url();
        $this->assertSame("http://localhost/promociones/{$p->id}/navidad-en-familia", $url);

        // En el panel: el enlace listo para compartir.
        $this->get("/panel/promociones/{$p->id}")->assertSee('Compartir en redes')->assertSee('Visible en la web')->assertSee($url);
        // En el inicio: el título lleva a su página y está el botón Compartir.
        $this->get('/')->assertSee($url)->assertSee('Compartir');

        // Su página: vista previa para redes (JPG de 1200 px: algunas redes no muestran WebP) y botones.
        auth()->logout();
        $this->get($url)->assertOk()
            ->assertSee('<meta property="og:title" content="Navidad en familia · AK Studios">', false)
            ->assertSee('<meta property="og:image" content="http://localhost/images/portafolio/p1-og.jpg">', false)
            ->assertSee('<meta property="og:url" content="'.$url.'">', false)
            ->assertSee('Precio: S/ 199.', false)
            ->assertSee('https://wa.me/?text='.rawurlencode('✨ Navidad en familia — Sesión navideña con decorado. Precio: S/ 199.'."\n".$url), false)
            ->assertSee('https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url), false)
            ->assertSee('https://x.com/intent/post?text=', false)->assertSee('https://t.me/share/url?url=', false)->assertSee('mailto:?subject=', false);
        $this->get("/promociones/{$p->id}")->assertOk(); // sin el título en la dirección también abre
        $this->get('/sitemap.xml')->assertSee($url, false);

        // Pausada o vencida: «ya terminó» (404) para el público; vista previa para el equipo.
        $p->update(['status' => 'pausada']);
        $this->get($url)->assertNotFound()->assertSee('Esta promoción ya terminó');
        $this->actingAs(User::factory()->create());
        $this->get($url)->assertOk()->assertSee('Vista previa')->assertSee('noindex', false);
        $this->get("/panel/promociones/{$p->id}")->assertSee('Aún no se ve en la web');
        auth()->logout();
        $p->update(['status' => 'publicada']);
        $this->travelTo(new \DateTimeImmutable('2026-12-25 09:00:00', new \DateTimeZone('America/Lima')));
        $this->get($url)->assertNotFound();
        $this->get('/promociones/01a00000-0000-7000-8000-000000000000/nada')->assertNotFound()->assertSee('Esta promoción ya terminó');
    }

    public function test_testimonios_y_portafolio(): void
    {
        $this->post('/panel/testimonios', ['name' => 'María G.', 'event' => 'Sesión familiar', 'quote' => 'Nos encantó todo, súper recomendados.', 'active' => '1', 'sortOrder' => '1'])
            ->assertRedirect('/panel/testimonios');
        $t = Testimonial::query()->where('name', 'María G.')->sole();
        $this->get('/')->assertSee('Nos encantó todo, súper recomendados.');
        $this->post('/panel/testimonios', ['name' => 'X', 'event' => '', 'quote' => 'corto'])->assertSessionHasErrors(['name', 'event', 'quote']);
        $this->delete("/panel/testimonios/{$t->id}");
        $this->assertModelMissing($t);

        $this->get('/panel/portafolio')->assertOk()->assertSee('Pre boda en el bosque')->assertSee('En el inicio');
        // La portada es opcional (se usa la primera foto de la galería), pero no puede ser cualquier enlace.
        $this->post('/panel/portafolio', ['title' => 'Sesión', 'category' => 'Bodas', 'shape' => 'wide', 'image' => 'javascript:alert(1)'])->assertSessionHasErrors('image');
        $this->post('/panel/portafolio', ['title' => 'Quinceañero en el campo', 'category' => 'Quinceaños', 'image' => '/images/portafolio/p1.webp', 'shape' => 'wide', 'active' => '1', 'sortOrder' => '7'])
            ->assertRedirect();
        $item = PortfolioItem::query()->where('title', 'Quinceañero en el campo')->sole();
        $this->assertFalse($item->on_home);
        $this->get('/portafolio')->assertSee('Quinceañero en el campo');
        $this->get('/panel/portafolio/nuevo')->assertSee('Quinceaños');
    }

    public function test_textos_de_la_web(): void
    {
        $pages = app(SettingsService::class)->pages();
        $this->get('/panel/textos')->assertOk()->assertSee('Secciones del inicio')->assertSee('Descripción para Google');

        // Reordenar: preguntas frecuentes primero, ocultar el portafolio, cambiar el título.
        $faq = collect($pages['home'])->firstWhere('id', 'faq');
        $pages['home'] = array_values(array_merge([$faq], array_filter($pages['home'], fn ($s) => $s['id'] !== 'faq')));
        foreach ($pages['home'] as &$s) {
            if ($s['id'] === 'portfolio') {
                $s['enabled'] = false;
            }
        }
        unset($s);
        $pages['hero']['title'] = 'Recuerdos que duran para siempre';
        $pages['hero']['highlight'] = 'para siempre';
        $pages['faqs'][] = ['q' => '¿Viajan a otras ciudades?', 'a' => 'Sí, cotizamos la movilidad aparte.', '_k' => 99];
        $this->put('/panel/textos', ['payload' => json_encode($pages)])->assertRedirect('/panel/textos')->assertSessionHas('success');

        $saved = app(SettingsService::class)->pages();
        $this->assertSame('faq', $saved['home'][0]['id']);
        $this->assertArrayNotHasKey('_k', end($saved['faqs']));
        $this->get('/')->assertSee('Recuerdos que duran')->assertSeeInOrder(['Resolvemos tus dudas', 'Lo que hacemos'])->assertDontSee('Historias completas')
            ->assertSee('¿Viajan a otras ciudades?');

        // Errores: título dorado que no está en el título, SEO corto, un solo paso.
        $bad = $saved;
        $bad['hero']['highlight'] = 'no está';
        $bad['pages']['contacto']['seo'] = 'corto';
        $bad['process'] = [$bad['process'][0]];
        $this->put('/panel/textos', ['payload' => json_encode($bad)])
            ->assertSessionHasErrors(['hero.highlight', 'pages.contacto.seo', 'process']);
    }

    public function test_datos_y_redes(): void
    {
        $this->get('/panel/datos')->assertOk()->assertSee('WhatsApp y contacto');
        $this->put('/panel/datos', [
            'name' => 'AK JhamilMc Studios', 'tagline' => 'Fotografía que cuenta historias', 'motto' => 'Lo vives una vez.', 'description' => 'Estudio en Cajamarca.',
            'city' => 'Cajamarca, Perú', 'email' => 'contacto@example.com',
            'phones' => [['label' => 'WhatsApp principal', 'display' => '+51 900 111 222'], ['label' => '', 'display' => '']],
            'socials' => ['instagram' => 'https://instagram.com/prueba', 'facebook' => '', 'tiktok' => '', 'youtube' => ''],
        ])->assertRedirect('/panel/datos');
        $site = app(SettingsService::class)->site();
        $this->assertCount(1, $site['phones']);
        $this->assertSame('51900111222', $site['phones'][0]['e164']);
        $this->get('/contacto')->assertSee('wa.me/51900111222', false)->assertSee('contacto@example.com');

        $this->put('/panel/datos', ['name' => 'AK', 'phones' => [['label' => 'X', 'display' => 'abc']], 'socials' => ['instagram' => 'no-es-url']])
            ->assertSessionHasErrors(['phones.0.display', 'socials.instagram']);
    }
}
