<?php

/**
 * Catálogo en el panel: servicios (categorías), paquetes y extras.
 *
 * - Los precios se guardan en céntimos. Cambiar un precio aquí NO cambia las
 *   solicitudes ya recibidas: cada una guarda su propia copia (snapshot).
 * - El id se genera del nombre ("Boda Clásica" → "boda-clasica") y no cambia
 *   al renombrar, así las reservas y paquetes que lo usan siguen enlazados.
 * - Ocultar un servicio oculta también sus paquetes en la web.
 *
 * Traslado de `catalog.service.ts`.
 */

namespace App\Services;

use App\Models\Category;
use App\Models\Extra;
use App\Models\Package;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CatalogService
{
    /** Texto por defecto de la etiqueta al destacar un paquete. */
    public const DEFAULT_BADGE = 'Más elegido';

    /** Degradado por defecto para la tarjeta de un servicio sin foto. */
    private const DEFAULT_TONE = 'from-amber-500/30 via-stone-900 to-black';

    /**
     * Crea o actualiza un servicio.
     *
     * @param  array{name: string, summary: string, image: ?string, active: bool, sortOrder: int}  $input
     */
    public function saveCategory(?Category $category, array $input): Category
    {
        $row = [
            'name' => $input['name'],
            'summary' => $input['summary'],
            'image' => $input['image'] ?: null,
            'active' => $input['active'],
            'sort_order' => $input['sortOrder'],
        ];
        if ($category) {
            $category->update($row);

            return $category;
        }

        return Category::query()->create(['id' => $this->slug($input['name'], 'servicio', Category::class), 'tone' => self::DEFAULT_TONE] + $row);
    }

    /**
     * Crea o actualiza un paquete.
     *
     * @param  array<string, mixed>  $input  datos validados (PackageForm)
     */
    public function savePackage(?Package $package, array $input): Package
    {
        $row = [
            'category_id' => $input['categoryId'],
            'name' => $input['name'],
            'price_cents' => $input['priceCents'],
            'regular_price_cents' => $input['regularPriceCents'],
            'duration' => $input['duration'],
            'delivery' => $input['delivery'],
            'deliverables' => $input['deliverables'],
            'deposit_percent' => $input['depositPercent'],
            // Texto vacío = sin destacar.
            'badge' => $input['badge'] ?: null,
            'image' => $input['image'] ?: null,
            'active' => $input['active'],
            'sort_order' => $input['sortOrder'],
        ];
        if ($package) {
            $package->update($row);

            return $package;
        }

        return Package::query()->create(['id' => $this->slug($input['name'], 'paquete', Package::class)] + $row);
    }

    /** Destaca un paquete como "Más elegido" o le quita el destacado. */
    public function toggleFeatured(Package $package): void
    {
        $package->update(['badge' => $package->badge ? null : self::DEFAULT_BADGE]);
    }

    /** Muestra u oculta un paquete en la web. */
    public function toggleActive(Package $package): void
    {
        $package->update(['active' => ! $package->active]);
    }

    /**
     * Crea o actualiza un extra. Las cotizaciones ya recibidas no cambian.
     *
     * @param  array{name: string, unitPriceCents: int, unit: string, allowsQuantity: bool, active: bool, sortOrder: int}  $input
     */
    public function saveExtra(?Extra $extra, array $input): Extra
    {
        $row = [
            'name' => $input['name'],
            'unit_price_cents' => $input['unitPriceCents'],
            'unit' => $input['unit'],
            'allows_quantity' => $input['allowsQuantity'],
            'active' => $input['active'],
            'sort_order' => $input['sortOrder'],
        ];
        if ($extra) {
            $extra->update($row);

            return $extra;
        }

        return Extra::query()->create(['id' => $this->slug($input['name'], 'extra', Extra::class)] + $row);
    }

    /**
     * Id legible a partir del nombre: "Boda Clásica" → "boda-clasica". Si ya
     * existe agrega un número ("boda-clasica-2").
     *
     * @param  class-string<Model>  $model
     */
    private function slug(string $name, string $fallback, string $model): string
    {
        $base = Str::slug(Str::ascii($name)) ?: $fallback;
        $base = substr($base, 0, 60);
        for ($i = 1; ; $i++) {
            $candidate = $i === 1 ? $base : "{$base}-{$i}";
            if (! $model::query()->whereKey($candidate)->exists()) {
                return $candidate;
            }
        }
    }
}
