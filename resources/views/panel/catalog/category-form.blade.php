{{-- Servicio nuevo o editado: nombre, descripción corta, foto de la tarjeta, orden y visibilidad. Traslado de CategoryForm.tsx. --}}
@extends('layouts.panel', ['title' => $category ? $category->name : 'Nuevo servicio'])

@section('content')
    <x-panel.page-title :title="$category ? $category->name : 'Nuevo servicio'">
        <x-slot:back><x-panel.back-link :href="route('panel.categories')">Servicios</x-panel.back-link></x-slot:back>
    </x-panel.page-title>
    <form method="POST" action="{{ $category ? route('panel.categories.update', $category) : route('panel.categories.store') }}" novalidate class="max-w-3xl space-y-6">
        @csrf
        @if ($category) @method('PUT') @endif
        <x-panel.card title="Datos del servicio">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-panel.field label="Nombre" name="name" :value="$category?->name" placeholder="Bodas, Sesiones en estudio…" class="sm:col-span-2" />
                <x-panel.field label="Descripción corta" name="summary" hint="Aparece en la tarjeta del servicio." class="sm:col-span-2">
                    <textarea id="field-summary" name="summary" rows="3" maxlength="200" class="{{ \App\Support\Ui::PANEL_INPUT }}">{{ old('summary', $category?->summary) }}</textarea>
                </x-panel.field>
                <x-panel.image-field name="image" label="Foto de la tarjeta" :value="$category?->image" aspect="aspect-[4/5]" class="sm:col-span-2" />
                <x-panel.field label="Orden" name="sortOrder" type="number" min="0" :value="$category?->sort_order ?? 10" hint="Menor número = aparece primero." />
                <x-panel.check name="active" label="Visible en la web" hint="Si lo ocultas, también se ocultan sus paquetes." :checked="$category?->active ?? true" class="self-end pb-2" />
            </div>
        </x-panel.card>
        <div class="flex gap-3">
            <button type="submit" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar</button>
            <a href="{{ route('panel.categories') }}" class="{{ \App\Support\Ui::panelButton('outline') }}">Cancelar</a>
        </div>
    </form>
    @if ($category)
        @php $why = \App\Services\CatalogService::usageText($usage); @endphp
        <div class="mt-6 max-w-3xl">
            @if ($why)
                <p class="rounded-xl border border-border bg-surface px-4 py-3 text-sm text-muted">
                    <x-lucide-lock class="mr-1 inline size-4 align-[-3px]" aria-hidden="true" />
                    No se puede eliminar porque tiene {{ $why }}. Para que no se vea en la web (ni sus paquetes), desmarca «Visible en la web» y guarda.
                </p>
            @else
                <x-panel.delete-button :action="route('panel.categories.destroy', $category)"
                    :what="match ($usage['packages']) { 0 => 'este servicio', 1 => 'este servicio y su paquete', default => 'este servicio y sus '.$usage['packages'].' paquetes' }" />
            @endif
        </div>
    @endif
@endsection
