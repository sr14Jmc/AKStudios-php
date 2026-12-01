<?php

/**
 * Catálogo en el panel: servicios (categorías), paquetes y extras.
 *
 * - Los precios se guardan en céntimos. Cambiar un precio aquí NO cambia las
 *   solicitudes ya recibidas: cada una guarda su propia copia (snapshot).
 * - El id se genera del nombre ("Boda Clásica" → "boda-clasica") y no cambia
 *   al renombrar, así las reservas y paquetes que lo usan siguen enlazados.
 * - Ocultar un servicio oculta también sus paquetes en la web.
 * - Eliminar es definitivo y solo se permite si nada lo usa: un paquete o
 *   servicio que ya aparece en cotizaciones, reservas o vales se conserva
 *   (los contratos y PDF lo vuelven a leer) y se ofrece ocultarlo.
 *   Eliminar un servicio elimina también sus paquetes (si ninguno se usó).
 *
 * Traslado de `catalog.service.ts`.
 */

namespace App\Services;

use App\Exceptions\RequestRejected;
use App\Models\Category;
use App\Models\Extra;
use App\Models\Package;
use App\Models\QuoteRequest;
use App\Models\ReservationRequest;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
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

    /** Muestra u oculta un servicio (y con él sus paquetes) en la web. */
    public function toggleCategoryActive(Category $category): void
    {
        $category->update(['active' => ! $category->active]);
    }

    /**
     * Dónde se usa cada paquete: cotizaciones (también como alternativa de
     * una cotización del panel) y reservas.
     *
     * @param  iterable<string>  $ids
     * @return array<string, array{quotes: int, reservations: int}>
     */
    public function packageUsage(iterable $ids): array
    {
        $ids = collect($ids)->values();
        if ($ids->isEmpty()) {
            return [];
        }
        $quotes = QuoteRequest::query()->whereIn('package_id', $ids)->groupBy('package_id')
            ->selectRaw('package_id, count(*) as n')->pluck('n', 'package_id');
        $reservations = ReservationRequest::query()->whereIn('package_id', $ids)->groupBy('package_id')
            ->selectRaw('package_id, count(*) as n')->pluck('n', 'package_id');

        $usage = [];
        foreach ($ids as $id) {
            $q = (int) ($quotes[$id] ?? 0);
            if ($q === 0) {
                // Alternativas de cotizaciones del panel (JSON): "packageId": "<id>".
                // Los ids son slugs (a-z, 0-9 y guiones): no hay comodines que escapar.
                $q = QuoteRequest::query()->where('options', 'like', '%"'.$id.'"%')->count();
            }
            $usage[$id] = ['quotes' => $q, 'reservations' => (int) ($reservations[$id] ?? 0)];
        }

        return $usage;
    }

    /**
     * Dónde se usa cada servicio: sus paquetes, reservas, cotizaciones, vales
     * y cuántos de sus paquetes ya se usaron.
     *
     * @param  iterable<string>  $ids
     * @return array<string, array{packages: int, packagesInUse: int, quotes: int, reservations: int, vouchers: int}>
     */
    public function categoryUsage(iterable $ids): array
    {
        $ids = collect($ids)->values();
        $count = fn ($query, string $column) => $query->whereIn($column, $ids)->groupBy($column)
            ->selectRaw("{$column} as k, count(*) as n")->pluck('n', 'k');
        $packages = Package::query()->whereIn('category_id', $ids)->get(['id', 'category_id']);
        $packageUsage = $this->packageUsage($packages->pluck('id'));
        $quotes = $count(QuoteRequest::query(), 'category_id');
        $reservations = $count(ReservationRequest::query(), 'service_id');
        $vouchers = $count(Voucher::query(), 'service_id');

        $usage = [];
        foreach ($ids as $id) {
            $own = $packages->where('category_id', $id);
            $usage[$id] = [
                'packages' => $own->count(),
                'packagesInUse' => $own->filter(fn ($p) => array_sum($packageUsage[$p->id]) > 0)->count(),
                'quotes' => (int) ($quotes[$id] ?? 0),
                'reservations' => (int) ($reservations[$id] ?? 0),
                'vouchers' => (int) ($vouchers[$id] ?? 0),
            ];
        }

        return $usage;
    }

    /**
     * Texto de por qué no se puede eliminar ("2 reservas y 1 cotización"),
     * o null si nada lo usa.
     *
     * @param  array<string, int>  $usage  de packageUsage() o categoryUsage()
     */
    public static function usageText(array $usage): ?string
    {
        $labels = [
            'reservations' => ['reserva', 'reservas'],
            'quotes' => ['cotización', 'cotizaciones'],
            'vouchers' => ['vale', 'vales'],
            'packagesInUse' => ['paquete ya usado', 'paquetes ya usados'],
        ];
        $parts = [];
        foreach ($labels as $key => [$one, $many]) {
            $n = $usage[$key] ?? 0;
            if ($n > 0) {
                $parts[] = $n.' '.($n === 1 ? $one : $many);
            }
        }
        if ($parts === []) {
            return null;
        }
        $last = array_pop($parts);

        return $parts === [] ? $last : implode(', ', $parts).' y '.$last;
    }

    /**
     * Elimina un paquete que nadie usó.
     *
     * @throws RequestRejected si aparece en cotizaciones o reservas
     */
    public function deletePackage(Package $package): void
    {
        $why = self::usageText($this->packageUsage([$package->id])[$package->id]);
        if ($why !== null) {
            throw new RequestRejected('CONFLICT', 409, "«{$package->name}» no se puede eliminar porque aparece en {$why}. Ocúltalo y ya no se verá en la web.");
        }
        $package->delete();
    }

    /**
     * Elimina un servicio que nadie usó, junto con sus paquetes. Las
     * publicaciones de Actualidad que lo tenían quedan sin servicio.
     *
     * @throws RequestRejected si él o alguno de sus paquetes ya se usó
     */
    public function deleteCategory(Category $category): void
    {
        $why = self::usageText($this->categoryUsage([$category->id])[$category->id]);
        if ($why !== null) {
            throw new RequestRejected('CONFLICT', 409, "«{$category->name}» no se puede eliminar porque tiene {$why}. Ocúltalo y ya no se verá en la web (ni sus paquetes).");
        }
        DB::transaction(function () use ($category) {
            $category->packages()->delete();
            $category->delete();
        });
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
