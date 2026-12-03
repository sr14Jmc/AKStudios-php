<?php

/**
 * Contenido publicado para la web pública: catálogo activo, promociones
 * vigentes, testimonios y portafolio visibles, datos del estudio y textos.
 * Cada consulta se hace una sola vez por visita (se guarda en memoria).
 *
 * Traslado de `apps/web/src/services/{catalog,content}.ts` (en PHP la web
 * lee la base directamente: no hay una API aparte).
 */

namespace App\Services;

use App\Domain\CalendarDate;
use App\Models\Category;
use App\Models\Extra;
use App\Models\Package;
use App\Models\PortfolioItem;
use App\Models\Promotion;
use App\Models\Testimonial;
use Illuminate\Support\Collection;

class WebContentService
{
    /** Id especial para pedir una propuesta a medida (la opción "Otros" de V4). */
    public const CUSTOM_PACKAGE_ID = 'personalizado';

    /** @var array<string, mixed> */
    private array $memo = [];

    public function __construct(private SettingsService $settings) {}

    /** Guarda en memoria el resultado de `$fn` durante la visita. */
    private function once(string $key, callable $fn): mixed
    {
        return $this->memo[$key] ??= $fn();
    }

    /** Datos y redes del estudio. */
    public function site(): array
    {
        return $this->once('site', fn () => $this->settings->site());
    }

    /** Textos de la web (portada, historia, proceso, FAQ, páginas). */
    public function pages(): array
    {
        return $this->once('pages', fn () => $this->settings->pages());
    }

    /** Textos de una página interna. */
    public function page(string $id): array
    {
        return $this->pages()['pages'][$id];
    }

    /** Número principal de WhatsApp (el primero). */
    public function mainWhatsapp(): string
    {
        return $this->site()['phones'][0]['e164'] ?? '';
    }

    /**
     * Servicios activos en su orden.
     *
     * @return Collection<int, Category>
     */
    public function categories(): Collection
    {
        return $this->once('categories', fn () => Category::query()->where('active', true)->orderBy('sort_order')->get());
    }

    /**
     * Paquetes activos (de servicios activos) en su orden.
     *
     * @return Collection<int, Package>
     */
    public function packages(): Collection
    {
        return $this->once('packages', fn () => Package::query()
            ->where('active', true)
            ->whereIn('category_id', $this->categories()->pluck('id'))
            ->orderBy('sort_order')->get());
    }

    /** @return Collection<int, Extra> Extras activos del cotizador. */
    public function extras(): Collection
    {
        return $this->once('extras', fn () => Extra::query()->where('active', true)->orderBy('sort_order')->get());
    }

    /** @return Collection<int, Package> Paquetes de un servicio. */
    public function packagesOf(string $categoryId): Collection
    {
        return $this->packages()->where('category_id', $categoryId)->values();
    }

    /** Precio más bajo de un servicio, en céntimos (null si no tiene paquetes). */
    public function startingPrice(string $categoryId): ?int
    {
        return $this->packagesOf($categoryId)->min('price_cents');
    }

    /** @return Collection<int, Promotion> Promociones publicadas y vigentes hoy (hora de Lima). */
    public function promotions(): Collection
    {
        return $this->once('promotions', function () {
            $today = CalendarDate::today(now());

            return Promotion::query()->where('status', 'publicada')
                ->where('starts_on', '<=', $today)->where('ends_on', '>=', $today)
                ->orderBy('sort_order')->get();
        });
    }

    /** @return Collection<int, Testimonial> Testimonios visibles. */
    public function testimonials(): Collection
    {
        return $this->once('testimonials', fn () => Testimonial::query()->where('active', true)->orderBy('sort_order')->get());
    }

    /**
     * Portafolio visible. En la portada, solo los marcados (hasta 8).
     *
     * @return Collection<int, PortfolioItem>
     */
    public function portfolio(bool $all = true): Collection
    {
        // Con sus fotos: para el contador y la portada de respaldo (la primera foto).
        $items = $this->once('portfolio', fn () => PortfolioItem::query()->with('photos')->where('active', true)->orderBy('sort_order')->orderBy('created_at')->get());

        return $all ? $items : $items->where('on_home', true)->take(8)->values();
    }
}
