<?php

/**
 * Catálogo en el panel: servicios, paquetes y extras (listas, alta,
 * edición, y en paquetes los atajos "destacar" y "mostrar/ocultar").
 * Los cambios se ven en la web en la siguiente visita.
 */

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\CategoryForm;
use App\Http\Requests\Panel\ExtraForm;
use App\Http\Requests\Panel\PackageForm;
use App\Models\Category;
use App\Models\Extra;
use App\Models\Package;
use App\Services\CatalogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CatalogController extends Controller
{
    private const SAVED = 'Cambios guardados. La web ya los muestra.';

    public function __construct(private CatalogService $catalog) {}

    /** Servicios (todos, también los ocultos). */
    public function categories(): View
    {
        return view('panel.catalog.categories', ['items' => Category::query()->orderBy('sort_order')->get()]);
    }

    /** Alta o edición de un servicio. */
    public function categoryForm(?Category $category = null): View
    {
        return view('panel.catalog.category-form', ['category' => $category]);
    }

    /** Guarda un servicio. */
    public function saveCategory(CategoryForm $form, ?Category $category = null): RedirectResponse
    {
        $this->catalog->saveCategory($category, $form->payload());

        return redirect()->route('panel.categories')->with('success', self::SAVED);
    }

    /** Paquetes agrupados por servicio. */
    public function packages(): View
    {
        return view('panel.catalog.packages', [
            'categories' => Category::query()->orderBy('sort_order')->get(),
            'packages' => Package::query()->orderBy('sort_order')->get(),
        ]);
    }

    /** Alta o edición de un paquete. */
    public function packageForm(?Package $package = null): View
    {
        return view('panel.catalog.package-form', [
            'package' => $package,
            'categories' => Category::query()->orderBy('sort_order')->get(),
        ]);
    }

    /** Guarda un paquete. */
    public function savePackage(PackageForm $form, ?Package $package = null): RedirectResponse
    {
        $this->catalog->savePackage($package, $form->payload());

        return redirect()->route('panel.packages')->with('success', 'Paquete guardado. La web ya lo muestra.');
    }

    /** Atajo: destacar o quitar el destacado. */
    public function toggleFeatured(Package $package): RedirectResponse
    {
        $this->catalog->toggleFeatured($package);

        return back();
    }

    /** Atajo: mostrar u ocultar en la web. */
    public function toggleActive(Package $package): RedirectResponse
    {
        $this->catalog->toggleActive($package);

        return back();
    }

    /** Extras (todos, también los ocultos). */
    public function extras(): View
    {
        return view('panel.catalog.extras', ['items' => Extra::query()->orderBy('sort_order')->orderBy('name')->get()]);
    }

    /** Alta o edición de un extra. */
    public function extraForm(?Extra $extra = null): View
    {
        return view('panel.catalog.extra-form', ['extra' => $extra]);
    }

    /** Guarda un extra. */
    public function saveExtra(ExtraForm $form, ?Extra $extra = null): RedirectResponse
    {
        $this->catalog->saveExtra($extra, $form->payload());

        return redirect()->route('panel.extras')->with('success', self::SAVED);
    }
}
