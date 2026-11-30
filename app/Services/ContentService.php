<?php

/**
 * Contenido editable de la web desde el panel: promociones, testimonios,
 * portafolio, textos de la web (portada, secciones, historia, pasos, FAQ,
 * encabezados) y datos y redes. La web lo lee en cada visita.
 *
 * Traslado de `promotions.service.ts`, `testimonials.service.ts`,
 * `portfolio.service.ts`, `pages.service.ts` y `site.service.ts`.
 */

namespace App\Services;

use App\Models\PortfolioItem;
use App\Models\Promotion;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;

class ContentService
{
    public function __construct(private SettingsService $settings) {}

    /**
     * Crea o actualiza una promoción.
     *
     * @param  array<string, mixed>  $input  datos validados (PromotionForm)
     */
    public function savePromotion(?Promotion $promotion, array $input): Promotion
    {
        return $this->save($promotion, Promotion::class, [
            'title' => $input['title'],
            'description' => $input['description'],
            'status' => $input['status'],
            'starts_on' => $input['startsOn'],
            'ends_on' => $input['endsOn'],
            'dates_confirmed' => $input['datesConfirmed'],
            'price_cents' => $input['priceCents'],
            'regular_price_cents' => $input['regularPriceCents'],
            'cta_label' => $input['ctaLabel'],
            'cta_href' => $input['ctaHref'],
            'image' => $input['image'] ?: null,
            'sort_order' => $input['sortOrder'],
        ]);
    }

    /**
     * Crea o actualiza un testimonio.
     *
     * @param  array<string, mixed>  $input  datos validados (TestimonialForm)
     */
    public function saveTestimonial(?Testimonial $testimonial, array $input): Testimonial
    {
        return $this->save($testimonial, Testimonial::class, [
            'name' => $input['name'],
            'event' => $input['event'],
            'quote' => $input['quote'],
            'image' => $input['image'] ?: null,
            'active' => $input['active'],
            'sort_order' => $input['sortOrder'],
        ]);
    }

    /**
     * Crea o actualiza un trabajo del portafolio.
     *
     * @param  array<string, mixed>  $input  datos validados (PortfolioForm)
     */
    public function savePortfolioItem(?PortfolioItem $item, array $input): PortfolioItem
    {
        // La dirección (/portafolio/<slug>) se fija al crearlo y no cambia, para no romper enlaces.
        $slug = $item?->slug ?: app(PortfolioService::class)->slugFor($input['title'], $item?->id);

        return $this->save($item, PortfolioItem::class, [
            'title' => $input['title'],
            'slug' => $slug,
            'category' => $input['category'],
            'story' => $input['story'] ?? null,
            'image' => $input['image'],
            'shape' => $input['shape'],
            'on_home' => $input['onHome'],
            'active' => $input['active'],
            'sort_order' => $input['sortOrder'],
        ]);
    }

    /** Tipos de trabajo ya usados en el portafolio (sugerencias del formulario). */
    public function portfolioCategories(): array
    {
        return PortfolioItem::query()->distinct()->orderBy('category')->pluck('category')->all();
    }

    /** Guarda los textos de la web (ya validados y completos). */
    public function savePages(array $pages, string $userId): void
    {
        $this->settings->put('pages', $pages, $userId);
    }

    /** Guarda los datos y redes del estudio. */
    public function saveSite(array $site, string $userId): void
    {
        $this->settings->saveSite($site, $userId);
    }

    /**
     * Crea o actualiza un registro.
     *
     * @template T of Model
     *
     * @param  T|null  $model
     * @param  class-string<T>  $class
     * @return T
     */
    private function save(?Model $model, string $class, array $row): Model
    {
        if ($model) {
            $model->update($row);

            return $model;
        }

        return $class::query()->create($row);
    }
}
