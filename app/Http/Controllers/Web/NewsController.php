<?php

/**
 * Actualidad AK en la web: listado (/actualidad, con ?categoria= y ?q=),
 * publicación (/actualidad/<slug>), "Me gusta", comentarios y fuente RSS
 * (/actualidad/feed). También lleva /blog del WordPress a /actualidad.
 *
 * Lector anónimo: la cookie "ak_lector" (un texto al azar, cifrada por
 * Laravel) se crea solo al dar Me gusta o comentar; en la base queda su
 * huella (NewsService::readerHash), nunca datos de la persona.
 */

namespace App\Http\Controllers\Web;

use App\Domain\News;
use App\Http\Controllers\Controller;
use App\Http\Requests\Web\CommentForm;
use App\Models\Post;
use App\Services\NewsService;
use App\Services\WebContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NewsController extends Controller
{
    private const READER_COOKIE = 'ak_lector';

    /** Dos años, en minutos. */
    private const READER_MINUTES = 60 * 24 * 730;

    public function __construct(private NewsService $news, private WebContentService $content) {}

    /** Listado con la destacada arriba (solo en la primera página sin filtros). */
    public function index(Request $request): View
    {
        $category = array_key_exists((string) $request->query('categoria'), News::CATEGORIES) ? (string) $request->query('categoria') : null;
        $search = trim(mb_substr((string) $request->query('q', ''), 0, 80)) ?: null;
        $plain = ! $category && ! $search && (int) $request->query('page', 1) <= 1;
        $lead = $plain ? $this->news->lead() : null;
        $texts = $this->content->page('actualidad');

        return view('web.news.index', [
            'texts' => $texts,
            'lead' => $lead,
            'posts' => $this->news->feed($category, $search, $lead?->id),
            'categories' => $this->news->categoriesInUse(),
            'category' => $category,
            'search' => $search,
            'title' => $category ? News::categoryLabel($category).' · Actualidad' : 'Actualidad',
            'description' => $texts['seo'],
        ]);
    }

    /** Publicación con su galería, Me gusta, comentarios y "Sigue leyendo". */
    public function show(Request $request, string $slug): View
    {
        $post = $this->news->findPublished($slug);
        abort_unless($post, 404);
        $this->countView($request, $post);

        return view('web.news.show', [
            'post' => $post,
            'related' => $this->news->related($post),
            'comments' => $this->news->approvedComments($post),
            'liked' => $this->news->hasLiked($post, $this->reader($request)),
            'preview' => false,
        ]);
    }

    /** Da o quita el Me gusta (JSON: { liked, count }). */
    public function like(Request $request, string $slug): JsonResponse
    {
        $post = $this->news->findPublished($slug);
        abort_unless($post, 404);
        [$reader, $cookie] = $this->ensureReader($request);
        $result = $this->news->toggleLike($post, $reader);

        return $this->withReader(response()->json($result), $cookie);
    }

    /** Deja un comentario para revisión del estudio. */
    public function comment(CommentForm $request, string $slug): JsonResponse
    {
        $post = $this->news->findPublished($slug);
        abort_unless($post, 404);
        $data = $request->validated();
        [$reader, $cookie] = $this->ensureReader($request);
        $this->news->addComment($post, $data['name'], $data['body'], $reader, $request->ip());

        return $this->withReader(response()->json([
            'status' => 'saved',
            'message' => '¡Gracias! Tu comentario se publicará cuando el estudio lo revise.',
        ], 201), $cookie);
    }

    /** Fuente RSS de las últimas 20 publicaciones. */
    public function feed(): Response
    {
        $site = $this->content->site();
        $posts = Post::query()->published()->orderByDesc('published_at')->limit(20)->get();

        return response()->view('web.news.feed', ['posts' => $posts, 'site' => $site], 200)
            ->header('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    /** /blog/… del WordPress → Actualidad. */
    public function legacy(): RedirectResponse
    {
        return redirect()->route('news', [], 301);
    }

    // ───────────────────────── Lector anónimo ─────────────────────────

    /** Huella del lector si ya tiene cookie. */
    private function reader(Request $request): ?string
    {
        $cookie = $request->cookie(self::READER_COOKIE);

        return is_string($cookie) && strlen($cookie) >= 32 ? NewsService::readerHash($cookie) : null;
    }

    /**
     * Huella del lector, creando la cookie si aún no la tiene.
     *
     * @return array{0: string, 1: ?string} huella y cookie nueva (o null)
     */
    private function ensureReader(Request $request): array
    {
        if ($hash = $this->reader($request)) {
            return [$hash, null];
        }
        $cookie = Str::random(40);

        return [NewsService::readerHash($cookie), $cookie];
    }

    private function withReader(JsonResponse $response, ?string $cookie): JsonResponse
    {
        return $cookie ? $response->withCookie(Cookie::make(self::READER_COOKIE, $cookie, self::READER_MINUTES, sameSite: 'lax')) : $response;
    }

    /**
     * Suma una lectura por visita (una vez por sesión y publicación), sin
     * contar al equipo del panel ni a los robots de buscadores.
     */
    private function countView(Request $request, Post $post): void
    {
        if ($request->user() || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp/i', (string) $request->userAgent())) {
            return;
        }
        $seen = (array) $request->session()->get('news_seen', []);
        if (in_array($post->id, $seen, true)) {
            return;
        }
        $request->session()->put('news_seen', array_slice([...$seen, $post->id], -50));
        $this->news->addView($post);
    }
}
