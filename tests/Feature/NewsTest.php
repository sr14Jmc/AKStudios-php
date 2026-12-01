<?php

/**
 * Actualidad AK de punta a punta: el panel escribe (contenido limpio),
 * guarda borradores, publica y programa; la web lista, filtra, busca y
 * muestra; Me gusta anónimo; comentarios que el estudio revisa; lecturas;
 * galería; bloque del inicio, menú, mapa del sitio, RSS y /blog.
 */

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostComment;
use App\Models\User;
use App\Services\SettingsService;
use App\Support\RichText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class NewsTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed();
        $this->travelTo(new \DateTimeImmutable('2026-12-01 10:00:00', new \DateTimeZone('America/Lima')));
        $this->dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'ak-news-'.uniqid();
        config(['ak.news_dir' => $this->dir]);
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

    /** @param  array<string, mixed>  $overrides */
    private function postData(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Cinco ideas para tu pre boda',
            'category' => 'consejos',
            'excerpt' => 'Lo que aprendimos en cien sesiones.',
            'body' => '<div>Primer párrafo con <strong>fuerza</strong>.<br><br>Segundo párrafo.</div><h1>Lugar</h1><div>Busca la luz de la tarde.</div>',
            'publish' => 'now',
            'allowComments' => '1',
        ];
    }

    private function publish(array $overrides = []): Post
    {
        $before = Post::query()->pluck('id');
        $this->actingAs(User::factory()->create(['name' => 'Jhamil Mendoza']));
        $this->post('/panel/actualidad', $this->postData($overrides))->assertSessionHasNoErrors();
        auth()->logout();

        return Post::query()->whereNotIn('id', $before)->sole();
    }

    public function test_el_texto_se_limpia_antes_de_guardarse(): void
    {
        $clean = RichText::clean('<div>Hola <script>alert(1)</script><b onclick="x()">negrita</b> <a href="javascript:alert(1)">malo</a> '
            .'<a href="https://ejemplo.com">bueno</a><img src=x onerror=alert(1)><iframe src="https://evil.com"></iframe></div>'
            .'<h1 style="color:red">Subtítulo</h1><blockquote>Cita</blockquote><ul><li>uno</li></ul><div><br></div>');
        $this->assertStringNotContainsStringIgnoringCase('script', $clean);
        $this->assertStringNotContainsStringIgnoringCase('onclick', $clean);
        $this->assertStringNotContainsStringIgnoringCase('javascript', $clean);
        $this->assertStringNotContainsStringIgnoringCase('iframe', $clean);
        $this->assertStringNotContainsStringIgnoringCase('onerror', $clean);
        $this->assertStringNotContainsStringIgnoringCase('style', $clean);
        $this->assertStringContainsString('<h2>Subtítulo</h2>', $clean);
        $this->assertStringContainsString('<blockquote>Cita</blockquote>', $clean);
        $this->assertStringContainsString('<b>negrita</b>', $clean);
        $this->assertMatchesRegularExpression('#<a href="https://ejemplo.com"[^>]*rel="[^"]*nofollow[^"]*"[^>]*>bueno</a>#', $clean);
        $this->assertStringNotContainsString('<p></p>', $clean);
        $this->assertSame('', RichText::clean('  '));
    }

    public function test_borrador_publicar_y_ver_en_la_web(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Jhamil Mendoza']));
        // Borrador solo con título.
        $this->post('/panel/actualidad', ['title' => 'Idea en proceso', 'category' => 'historias', 'publish' => 'draft'])
            ->assertSessionHasNoErrors()->assertSessionHas('success', 'Borrador guardado. Nadie lo ve hasta que lo publiques.');
        $draft = Post::query()->sole();
        $this->assertSame(['idea-en-proceso', 'borrador', 'Jhamil Mendoza'], [$draft->slug, $draft->status(), $draft->author_name]);
        // Para publicar hace falta el texto.
        $this->put("/panel/actualidad/{$draft->id}", ['title' => 'Idea en proceso', 'category' => 'historias', 'publish' => 'now'])
            ->assertSessionHasErrors(['body' => 'Escribe el contenido antes de publicar']);
        $this->get('/panel/actualidad')->assertOk()->assertSee('Idea en proceso')->assertSee('Borrador');
        $this->get("/panel/actualidad/{$draft->id}/vista-previa")->assertOk()->assertSee('Vista previa')->assertSee('Idea en proceso');
        auth()->logout();
        $this->get('/actualidad/idea-en-proceso')->assertNotFound();

        $post = $this->publish(['featured' => '1', 'serviceId' => 'bodas', 'videoUrl' => 'https://youtu.be/dQw4w9WgXcQ']);
        $this->assertSame('publicada', $post->status());
        $this->assertStringContainsString('<p>Primer párrafo con <strong>fuerza</strong>.</p><p>Segundo párrafo.</p><h2>Lugar</h2>', $post->body);

        $this->get('/actualidad')->assertOk()->assertSee('Cinco ideas para tu pre boda')->assertSee('Destacado')
            ->assertDontSee('Idea en proceso')->assertSee('Consejos');
        $this->get('/actualidad/cinco-ideas-para-tu-pre-boda')->assertOk()
            ->assertSee('Cinco ideas para tu pre boda')->assertSee('Lo que aprendimos en cien sesiones.')
            ->assertSee('Jhamil Mendoza')->assertSee('1 de diciembre de 2026')->assertSee('1 min de lectura')
            ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('/reservar-sesion?servicio=bodas', false)
            ->assertSee('"@type":"BlogPosting"', false)
            ->assertSee('Sé la primera persona en comentar');

        // Filtros y búsqueda.
        $this->get('/actualidad?categoria=consejos')->assertSee('1 publicación')->assertSee('Cinco ideas');
        $this->get('/actualidad?categoria=historias')->assertSee('No encontramos publicaciones');
        $this->get('/actualidad?q=luz+de+la+tarde')->assertSee('Cinco ideas');
        $this->get('/actualidad?q=nada%25')->assertSee('No encontramos publicaciones');
    }

    public function test_programar_y_validaciones(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/panel/actualidad', $this->postData(['publish' => 'schedule', 'publishAt' => '2026-11-30T09:00']))
            ->assertSessionHasErrors(['publishAt' => 'Elige una fecha y hora futuras']);
        $this->post('/panel/actualidad', $this->postData(['videoUrl' => 'https://www.tiktok.com/@ak/video/1']))
            ->assertSessionHasErrors(['videoUrl' => 'Pega el enlace de un video de YouTube o Vimeo']);
        $this->post('/panel/actualidad', $this->postData(['category' => 'politica']))->assertSessionHasErrors('category');
        $this->post('/panel/actualidad', $this->postData(['slug' => 'Con Espacios']))->assertSessionHasErrors('slug');

        $this->post('/panel/actualidad', $this->postData(['publish' => 'schedule', 'publishAt' => '2026-12-02T09:00']))
            ->assertSessionHas('success', 'Programada: se publicará sola el 2 dic 2026, 09:00.');
        $post = Post::query()->sole();
        $this->assertSame('programada', $post->status());
        auth()->logout();
        $this->get('/actualidad/cinco-ideas-para-tu-pre-boda')->assertNotFound();
        $this->get('/actualidad')->assertSee('Muy pronto, nuestras historias');

        $this->travelTo(new \DateTimeImmutable('2026-12-02 09:00:00', new \DateTimeZone('America/Lima')));
        $this->get('/actualidad/cinco-ideas-para-tu-pre-boda')->assertOk();

        // Editar una publicada conserva su fecha; la misma dirección no se repite.
        $this->travel(3)->days();
        $this->actingAs(User::factory()->create());
        $this->put("/panel/actualidad/{$post->id}", $this->postData(['title' => 'Cinco ideas (actualizado)']))->assertSessionHas('success', 'Cambios guardados.');
        $this->assertSame('2026-12-02 09:00', $post->fresh()->published_at->format('Y-m-d H:i'));
        $this->post('/panel/actualidad', $this->postData());
        $this->assertSame('cinco-ideas-para-tu-pre-boda-2', Post::query()->latest('created_at')->first()->slug);
    }

    public function test_me_gusta_anonimo(): void
    {
        $post = $this->publish();
        $url = "/actualidad/{$post->slug}/me-gusta";
        // Las peticiones JSON de prueba solo llevan cookies con withCredentials().
        $this->withCredentials();

        $first = $this->postJson($url)->assertOk()->assertJson(['liked' => true, 'count' => 1]);
        $cookie = $first->getCookie('ak_lector');
        $this->assertNotNull($cookie, 'crea la cookie del lector');
        $this->assertSame(1, $post->fresh()->likes_count);

        // El mismo lector: quita su Me gusta.
        $this->withCookie('ak_lector', $cookie->getValue())->postJson($url)->assertJson(['liked' => false, 'count' => 0]);
        $this->withCookie('ak_lector', $cookie->getValue())->postJson($url)->assertJson(['liked' => true, 'count' => 1]);
        $this->withCookie('ak_lector', $cookie->getValue())->get("/actualidad/{$post->slug}")->assertSee('Te gusta');
        // Otro lector suma.
        $this->defaultCookies = [];
        $this->postJson($url)->assertJson(['liked' => true, 'count' => 2]);
        $this->assertDatabaseCount('post_likes', 2);
        // Un borrador no recibe Me gusta.
        $post->update(['published_at' => null]);
        $this->postJson($url)->assertNotFound();
    }

    public function test_comentarios_revisados_por_el_estudio(): void
    {
        $post = $this->publish();
        $url = "/actualidad/{$post->slug}/comentarios";

        $this->postJson($url, ['name' => 'Rosa', 'body' => "¡Qué lindo!\n\n\n\nGracias por los consejos."])->assertCreated()
            ->assertJsonPath('message', '¡Gracias! Tu comentario se publicará cuando el estudio lo revise.');
        $comment = PostComment::query()->sole();
        $this->assertSame(['pendiente', "¡Qué lindo!\n\nGracias por los consejos."], [$comment->status, $comment->body]);
        $this->assertNotNull($comment->ip_hash);
        $this->assertNotSame('127.0.0.1', $comment->ip_hash, 'no se guarda la IP');
        $this->get("/actualidad/{$post->slug}")->assertDontSee('Gracias por los consejos');

        $this->postJson($url, ['name' => '', 'body' => 'x'])->assertStatus(422)->assertJsonPath('fields.name', 'Escribe tu nombre');
        $this->postJson($url, ['name' => 'Spam', 'body' => 'https://a.com https://b.com https://c.com'])->assertStatus(422)
            ->assertJsonPath('fields.body', 'El comentario tiene demasiados enlaces');
        // Máximo 3 envíos cada 10 minutos por visitante.
        $this->postJson($url, ['name' => 'Rosa', 'body' => 'Otro más'])->assertStatus(429);
        $this->travel(11)->minutes();
        $this->postJson($url, ['name' => 'Robot', 'body' => 'Hola hola', 'website' => 'x'])->assertStatus(422);
        $this->assertSame(1, PostComment::query()->count());

        // El panel avisa, publica y oculta.
        $this->actingAs(User::factory()->create());
        $this->get('/panel')->assertSee('Actualidad');
        $this->get('/panel/actualidad')->assertSee('1 comentario espera');
        $this->get('/panel/actualidad/comentarios')->assertSee('Rosa')->assertSee('Gracias por los consejos');
        $this->put("/panel/actualidad/comentarios/{$comment->id}", ['status' => 'aprobado'])->assertSessionHas('success', 'Comentario publicado.');
        $this->assertSame(1, $post->fresh()->comments_count);
        auth()->logout();
        $this->get("/actualidad/{$post->slug}")->assertSee('Gracias por los consejos')->assertSee('Comentarios');

        $this->actingAs(User::factory()->create());
        $this->put("/panel/actualidad/comentarios/{$comment->id}", ['status' => 'oculto']);
        $this->assertSame(0, $post->fresh()->comments_count);
        $this->delete("/panel/actualidad/comentarios/{$comment->id}")->assertSessionHas('success', 'Comentario borrado.');
        $this->assertSame(0, PostComment::query()->count());

        // Comentarios cerrados.
        $post->update(['allow_comments' => false]);
        auth()->logout();
        $this->postJson($url, ['name' => 'Ana', 'body' => 'Hola, ¿cuánto cuesta?'])->assertForbidden();
        $this->get("/actualidad/{$post->slug}")->assertSee('Los comentarios están cerrados');
    }

    public function test_lecturas_una_vez_por_visita_y_sin_el_equipo(): void
    {
        $post = $this->publish();
        $this->get("/actualidad/{$post->slug}");
        $this->get("/actualidad/{$post->slug}");
        $this->assertSame(1, $post->fresh()->views_count);
        $this->withHeader('User-Agent', 'Googlebot/2.1')->flushSession();
        $this->get("/actualidad/{$post->slug}");
        $this->assertSame(1, $post->fresh()->views_count, 'los robots no cuentan');
        $this->actingAs(User::factory()->create())->get("/actualidad/{$post->slug}");
        $this->assertSame(1, $post->fresh()->views_count, 'el equipo no cuenta');
        $this->get('/panel/actualidad')->assertSee('1 lectura');
    }

    public function test_galeria_de_la_publicacion(): void
    {
        $post = $this->publish();
        $this->actingAs(User::factory()->create());
        $img = imagecreatetruecolor(2400, 1600);
        ob_start();
        imagejpeg($img);
        $file = UploadedFile::fake()->createWithContent('boda.jpg', (string) ob_get_clean());

        $this->post("/panel/actualidad/{$post->id}/fotos", ['file' => $file], ['Accept' => 'application/json'])->assertCreated();
        $photo = $post->photos()->sole();
        $this->assertSame([1920, 1280], [$photo->width, $photo->height]);
        $this->assertFileExists($this->dir."/{$post->id}/{$photo->id}.webp");
        $this->assertFileExists($this->dir."/{$post->id}/{$photo->id}-sm.webp");
        $this->get("/panel/actualidad/{$post->id}")->assertSee('Galería · 1 foto');
        $this->get("/actualidad/{$post->slug}")->assertSee($photo->thumbUrl())->assertSee('Galería · 1 foto');
        // Sin portada elegida, la tarjeta usa la primera foto (su versión liviana).
        $this->get('/actualidad')->assertSee($photo->thumbUrl());

        $this->delete("/panel/actualidad/{$post->id}")->assertRedirect('/panel/actualidad');
        $this->assertFileDoesNotExist($this->dir."/{$post->id}/{$photo->id}.webp");
        $this->assertSame(0, Post::query()->count());
    }

    public function test_inicio_menu_buscadores_rss_y_blog(): void
    {
        $this->get('/')->assertOk()->assertDontSee('Lo último del estudio');
        $post = $this->publish();
        $this->get('/')->assertSee('Lo último del estudio')->assertSee($post->title)->assertSee('href="/actualidad"', false);

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('news.show', $post->slug), false)->assertSee(url('/servicios'), false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.route('sitemap'), false)->assertSee('Disallow: /panel/');
        $this->get('/actualidad/feed')->assertOk()->assertSee('<title>'.$post->title.'</title>', false);
        $this->get('/blog')->assertRedirect('/actualidad')->assertStatus(301);
        $this->get('/blog/2024/una-entrada')->assertRedirect('/actualidad');
    }

    public function test_seccion_nueva_del_inicio_entra_en_su_lugar(): void
    {
        $saved = SettingsService::defaults('pages');
        $saved['home'] = array_values(array_filter($saved['home'], fn ($s) => $s['id'] !== 'news'));
        $ids = array_column(SettingsService::mergePages($saved)['home'], 'id');
        $this->assertSame(array_search('testimonials', $ids, true) + 1, array_search('news', $ids, true));
        $this->assertSame('cta', end($ids));
    }
}
