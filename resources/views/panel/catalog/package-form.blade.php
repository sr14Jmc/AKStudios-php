{{--
    Paquete nuevo o editado. Las solicitudes ya recibidas no cambian: guardan
    su propia copia del precio. Traslado de PackageEditView.tsx y PackageForm.tsx.
--}}
@extends('layouts.panel', ['title' => $package ? $package->name : 'Nuevo paquete'])
@use('App\Support\Ui')
@use('App\Domain\Money')

@section('content')
    @php
        $p = $package;
        $featured = old('_token') ? (bool) old('featured') : (bool) $p?->badge;
    @endphp
    <x-panel.page-title :title="$p ? $p->name : 'Nuevo paquete'" :description="$p ? 'Los cambios se ven en la web enseguida.' : 'Completa los datos y guárdalo para publicarlo.'">
        <x-slot:back><x-panel.back-link :href="route('panel.packages')">Paquetes</x-panel.back-link></x-slot:back>
    </x-panel.page-title>

    <form method="POST" action="{{ $p ? route('panel.packages.update', $p) : route('panel.packages.store') }}" novalidate class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_340px]">
        @csrf
        @if ($p) @method('PUT') @endif
        <div class="min-w-0 space-y-6">
            <x-panel.card title="Datos del paquete">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-panel.field label="Nombre" name="name" :value="$p?->name" class="sm:col-span-2" />
                    <x-panel.field label="Categoría" name="categoryId">
                        <select id="field-categoryId" name="categoryId" class="{{ Ui::PANEL_INPUT }}">
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" @selected(old('categoryId', $p?->category_id ?? $categories->first()?->id) === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </x-panel.field>
                    <x-panel.field label="Orden dentro de la categoría" name="sortOrder" type="number" min="0" :value="$p?->sort_order ?? 1" hint="Menor número = aparece primero." />
                    <x-panel.field label="Duración" name="duration" :value="$p?->duration" hint="Ej.: «60 min», «Hasta 5 h 30 min»" />
                    <x-panel.field label="Plazo de entrega" name="delivery" :value="$p?->delivery" hint="Ej.: «7-10 días hábiles»" />
                    <x-panel.field label="Qué se entrega" name="deliverables" hint="Un elemento por línea. Vacío = «detalle en tu cotización»." class="sm:col-span-2">
                        <textarea id="field-deliverables" name="deliverables" rows="5" class="{{ Ui::PANEL_INPUT }}">{{ is_array(old('deliverables')) ? implode("\n", old('deliverables')) : old('deliverables', implode("\n", $p?->deliverables ?? [])) }}</textarea>
                    </x-panel.field>
                    <x-panel.image-field name="image" label="Foto del paquete" :value="$p?->image" hint="Opcional." class="sm:col-span-2" />
                </div>
            </x-panel.card>
        </div>
        <div class="space-y-6">
            <x-panel.card title="Precio">
                <div class="space-y-5">
                    <x-panel.field label="Precio (S/)" name="price" inputmode="decimal" placeholder="1800" :value="$p ? Money::toInput($p->price_cents) : ''" />
                    <x-panel.field label="Precio anterior (S/)" name="regularPrice" inputmode="decimal" :value="$p?->regular_price_cents !== null && $p ? Money::toInput($p->regular_price_cents) : ''" hint="Se muestra tachado. Opcional." />
                    <x-panel.field label="Adelanto (%)" name="depositPercent" type="number" min="0" max="100" :value="$p?->deposit_percent ?? 50" />
                </div>
            </x-panel.card>
            <x-panel.card title="Publicación">
                <div class="space-y-4" x-data="{ featured: @js($featured) }">
                    <x-panel.check name="active" label="Visible en la web" hint="Desmárcalo para ocultarlo sin borrarlo." :checked="$p?->active ?? true" />
                    <label class="flex items-start gap-3 text-sm">
                        <input type="checkbox" name="featured" value="1" x-model="featured" class="mt-0.5 size-4 accent-[var(--ak-primary)]">
                        <span><strong class="block">Destacar</strong><span class="text-muted">Borde dorado y etiqueta en la tarjeta.</span></span>
                    </label>
                    <div x-show="featured" x-cloak>
                        <x-panel.field label="Texto de la etiqueta" name="badge" maxlength="40" :value="$p?->badge ?? \App\Services\CatalogService::DEFAULT_BADGE" />
                    </div>
                </div>
            </x-panel.card>
            <div class="flex gap-3">
                <button type="submit" class="{{ Ui::panelButton('primary', 'flex-1') }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar</button>
                <a href="{{ route('panel.packages') }}" class="{{ Ui::panelButton('outline') }}">Cancelar</a>
            </div>
        </div>
    </form>
    @if ($p)
        @php $why = \App\Services\CatalogService::usageText($usage); @endphp
        <div class="mt-6">
            @if ($why)
                <p class="max-w-3xl rounded-xl border border-border bg-surface px-4 py-3 text-sm text-muted">
                    <x-lucide-lock class="mr-1 inline size-4 align-[-3px]" aria-hidden="true" />
                    No se puede eliminar porque aparece en {{ $why }} (sus contratos y PDF lo usan). Para que no se vea en la web, desmarca «Visible en la web» y guarda.
                </p>
            @else
                <x-panel.delete-button :action="route('panel.packages.destroy', $p)" what="este paquete" />
            @endif
        </div>
    @endif
@endsection
