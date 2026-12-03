<?php

/**
 * Página de una promoción (/promociones/<id>/<titulo>): la que se comparte en
 * redes, con su foto, texto y precio como vista previa (og:image, og:title).
 * - Publicada y vigente: se ve para todos.
 * - Terminada, en borrador o inexistente: aviso «ya terminó» (404) con las
 *   promociones vigentes; el equipo del panel la ve como vista previa.
 */

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use App\Services\WebContentService;
use Illuminate\Http\Response;

class PromotionController extends Controller
{
    public function __construct(private WebContentService $content) {}

    /** Muestra la promoción (o el aviso de que terminó). */
    public function show(string $promotion): Response
    {
        $promo = Promotion::query()->find($promotion);
        $live = $promo?->isLive() ?? false;
        $preview = $promo && ! $live && auth()->check();
        $others = $this->content->promotions()->reject(fn (Promotion $p) => $p->id === $promo?->id)->values();

        if (! $live && ! $preview) {
            return response()->view('web.promotions.ended', ['others' => $others], 404);
        }

        return response()->view('web.promotions.show', ['promo' => $promo, 'preview' => $preview, 'others' => $others]);
    }
}
