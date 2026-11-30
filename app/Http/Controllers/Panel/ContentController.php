<?php

/**
 * Contenido de la web en el panel: promociones, testimonios, portafolio
 * (listas, alta, edición y eliminación, y la galería de fotos de cada
 * trabajo), textos de la web y datos y redes.
 * Los cambios se ven en la web en la siguiente visita.
 */

namespace App\Http\Controllers\Panel;

use App\Domain\CalendarDate;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\PagesForm;
use App\Http\Requests\Panel\PortfolioForm;
use App\Http\Requests\Panel\PromotionForm;
use App\Http\Requests\Panel\SiteForm;
use App\Http\Requests\Panel\TestimonialForm;
use App\Models\PortfolioItem;
use App\Models\PortfolioPhoto;
use App\Models\Promotion;
use App\Models\Testimonial;
use App\Services\ContentService;
use App\Services\PortfolioService;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentController extends Controller
{
    private const SAVED = 'Cambios guardados. La web ya los muestra.';

    public function __construct(private ContentService $content, private SettingsService $settings, private PortfolioService $portfolio) {}

    // ───────────────────────── Promociones ─────────────────────────

    /** Promociones (las más recientes primero). */
    public function promotions(): View
    {
        return view('panel.content.promotions', [
            'items' => Promotion::query()->orderByDesc('ends_on')->orderBy('sort_order')->get(),
            'today' => CalendarDate::today(now()),
        ]);
    }

    /** Alta o edición de una promoción. */
    public function promotionForm(?Promotion $promotion = null): View
    {
        return view('panel.content.promotion-form', ['promotion' => $promotion, 'today' => CalendarDate::today(now())]);
    }

    /** Guarda una promoción. */
    public function savePromotion(PromotionForm $form, ?Promotion $promotion = null): RedirectResponse
    {
        $this->content->savePromotion($promotion, $form->payload());

        return redirect()->route('panel.promotions')->with('success', self::SAVED);
    }

    /** Elimina una promoción. */
    public function deletePromotion(Promotion $promotion): RedirectResponse
    {
        $promotion->delete();

        return redirect()->route('panel.promotions')->with('success', 'Promoción eliminada.');
    }

    // ───────────────────────── Testimonios ─────────────────────────

    /** Testimonios. */
    public function testimonials(): View
    {
        return view('panel.content.testimonials', ['items' => Testimonial::query()->orderBy('sort_order')->orderBy('created_at')->get()]);
    }

    /** Alta o edición de un testimonio. */
    public function testimonialForm(?Testimonial $testimonial = null): View
    {
        return view('panel.content.testimonial-form', ['testimonial' => $testimonial]);
    }

    /** Guarda un testimonio. */
    public function saveTestimonial(TestimonialForm $form, ?Testimonial $testimonial = null): RedirectResponse
    {
        $this->content->saveTestimonial($testimonial, $form->payload());

        return redirect()->route('panel.testimonials')->with('success', self::SAVED);
    }

    /** Elimina un testimonio. */
    public function deleteTestimonial(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();

        return redirect()->route('panel.testimonials')->with('success', 'Testimonio eliminado.');
    }

    // ───────────────────────── Portafolio ─────────────────────────

    /** Trabajos del portafolio. */
    public function portfolio(): View
    {
        return view('panel.content.portfolio', ['items' => PortfolioItem::query()->with('photos')->orderBy('sort_order')->orderBy('created_at')->get()]);
    }

    /** Alta o edición de un trabajo. */
    public function portfolioForm(?PortfolioItem $item = null): View
    {
        return view('panel.content.portfolio-form', [
            'item' => $item,
            'categories' => $this->content->portfolioCategories(),
            'photos' => $item ? $item->photos()->get() : collect(),
        ]);
    }

    /** Guarda un trabajo. */
    public function savePortfolio(PortfolioForm $form, ?PortfolioItem $item = null): RedirectResponse
    {
        $saved = $this->content->savePortfolioItem($item, $form->payload());

        // Al crearlo se queda en su ficha para subir las fotos de la galería.
        return $item
            ? redirect()->route('panel.portfolio')->with('success', self::SAVED)
            : redirect()->route('panel.portfolio.edit', $saved)->with('success', 'Trabajo creado. Ahora sube las fotos de su galería.');
    }

    /** Elimina un trabajo con su galería (la portada sigue en la biblioteca). */
    public function deletePortfolio(PortfolioItem $item): RedirectResponse
    {
        $this->portfolio->deleteItem($item);

        return redirect()->route('panel.portfolio')->with('success', 'Trabajo eliminado.');
    }

    /** Sube una foto a la galería del trabajo (JSON; el panel sube una por una). */
    public function uploadPortfolioPhoto(Request $request, PortfolioItem $item): JsonResponse
    {
        $request->validate(['file' => ['required', 'file']], ['file.*' => 'Elige una foto']);
        $photo = $this->portfolio->upload($item, $request->file('file'));

        return response()->json(['id' => $photo->id, 'thumb' => $photo->thumbUrl()], 201);
    }

    /** Mueve una foto antes o después. */
    public function movePortfolioPhoto(Request $request, PortfolioItem $item, PortfolioPhoto $photo): RedirectResponse
    {
        abort_unless($photo->portfolio_item_id === $item->id, 404);
        $this->portfolio->move($photo, $request->integer('dir') < 0 ? -1 : 1);

        return redirect()->to(route('panel.portfolio.edit', $item).'#galeria');
    }

    /** Quita una foto de la galería. */
    public function deletePortfolioPhoto(PortfolioItem $item, PortfolioPhoto $photo): RedirectResponse
    {
        abort_unless($photo->portfolio_item_id === $item->id, 404);
        $this->portfolio->deletePhoto($photo);

        return redirect()->to(route('panel.portfolio.edit', $item).'#galeria')->with('success', 'Foto quitada.');
    }

    // ───────────────────────── Textos y datos ─────────────────────────

    /** Textos de la web. */
    public function pages(): View
    {
        return view('panel.content.pages', ['pages' => $this->settings->pages()]);
    }

    /** Guarda los textos de la web. */
    public function savePages(PagesForm $form): RedirectResponse
    {
        $this->content->savePages($form->payload(), $form->user()->id);

        return redirect()->route('panel.pages')->with('success', 'Textos guardados. La web ya los muestra.');
    }

    /** Datos y redes. */
    public function site(): View
    {
        return view('panel.content.site', ['site' => $this->settings->site()]);
    }

    /** Guarda los datos y redes. */
    public function saveSite(SiteForm $form): RedirectResponse
    {
        $this->content->saveSite($form->payload(), $form->user()->id);

        return redirect()->route('panel.site')->with('success', 'Datos guardados. La web ya los muestra.');
    }
}
