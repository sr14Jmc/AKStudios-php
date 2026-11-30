<?php

/**
 * Página pública de un trabajo del portafolio (/portafolio/<slug>): portada,
 * historia, galería de fotos con visor y "Más historias". También recibe las
 * direcciones de las sesiones del WordPress (/galerias/<sesión>) y las
 * lleva a su trabajo o al portafolio.
 */

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PortfolioItem;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PortfolioController extends Controller
{
    public function __construct(private PortfolioService $portfolio) {}

    /** Trabajo publicado con su galería. */
    public function show(string $slug): View
    {
        $item = $this->portfolio->published($slug);
        abort_unless($item, 404);

        return view('web.portfolio.show', ['item' => $item, 'related' => $this->portfolio->related($item)]);
    }

    /** /galerias/<sesión> del WordPress → su trabajo (si existe) o el portafolio. */
    public function legacy(?string $slug = null): RedirectResponse
    {
        $slug = strtolower(rawurldecode((string) $slug));
        $exists = $slug !== '' && PortfolioItem::query()->where('slug', $slug)->where('active', true)->exists();

        return redirect($exists ? route('portfolio.show', $slug) : route('portfolio'), 301);
    }
}
