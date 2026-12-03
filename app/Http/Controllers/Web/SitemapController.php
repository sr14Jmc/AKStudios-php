<?php

/**
 * Mapa del sitio para buscadores (/sitemap.xml): las páginas de la web, los
 * trabajos visibles del portafolio, las promociones vigentes y las
 * publicaciones de Actualidad AK, con su fecha de última modificación.
 * robots.txt lo anuncia.
 */

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Models\Post;
use App\Services\WebContentService;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    /** Páginas fijas: [ruta, prioridad]. */
    private const PAGES = [
        ['/', '1.0'], ['/servicios', '0.9'], ['/paquetes', '0.9'], ['/portafolio', '0.8'], ['/actualidad', '0.8'],
        ['/nuestra-historia', '0.6'], ['/contacto', '0.6'], ['/cotizar', '0.7'], ['/reservar-sesion', '0.7'],
    ];

    public function __invoke(WebContentService $content): Response
    {
        $urls = array_map(fn ($p) => ['loc' => url($p[0]), 'lastmod' => null, 'priority' => $p[1]], self::PAGES);
        foreach (PortfolioItem::query()->where('active', true)->orderBy('sort_order')->get(['slug', 'updated_at']) as $item) {
            $urls[] = ['loc' => route('portfolio.show', $item->slug), 'lastmod' => $item->updated_at?->toAtomString(), 'priority' => '0.6'];
        }
        foreach ($content->promotions() as $promo) {
            $urls[] = ['loc' => $promo->url(), 'lastmod' => $promo->updated_at?->toAtomString(), 'priority' => '0.7'];
        }
        foreach (Post::query()->published()->orderByDesc('published_at')->get(['slug', 'updated_at', 'published_at']) as $post) {
            $urls[] = ['loc' => route('news.show', $post->slug), 'lastmod' => ($post->updated_at ?? $post->published_at)?->toAtomString(), 'priority' => '0.6'];
        }

        return response()->view('web.sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
