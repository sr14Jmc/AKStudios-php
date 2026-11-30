{{-- Extra nuevo o editado (horas extra, photobook, drone…). Traslado de ExtraForm.tsx. --}}
@extends('layouts.panel', ['title' => $extra ? $extra->name : 'Nuevo extra'])

@section('content')
    <x-panel.page-title :title="$extra ? $extra->name : 'Nuevo extra'">
        <x-slot:back><x-panel.back-link :href="route('panel.extras')">Extras</x-panel.back-link></x-slot:back>
    </x-panel.page-title>
    <form method="POST" action="{{ $extra ? route('panel.extras.update', $extra) : route('panel.extras.store') }}" novalidate class="max-w-2xl space-y-6">
        @csrf
        @if ($extra) @method('PUT') @endif
        <x-panel.card title="Datos del extra">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-panel.field label="Nombre" name="name" :value="$extra?->name" placeholder="Hora extra de fotografía" class="sm:col-span-2" />
                <x-panel.field label="Precio (S/)" name="price" inputmode="decimal" placeholder="80" :value="$extra ? \App\Domain\Money::toInput($extra->unit_price_cents) : ''" />
                <x-panel.field label="Unidad" name="unit" :value="$extra?->unit ?? 'c/u'" hint="Ej.: «c/u», «por hora»." />
                <x-panel.field label="Orden" name="sortOrder" type="number" min="0" :value="$extra?->sort_order ?? 10" />
                <div class="space-y-3 sm:col-span-2">
                    <x-panel.check name="allowsQuantity" label="Permite cantidad" hint="El cliente puede elegir más de uno (p. ej. 3 horas extra)." :checked="$extra?->allows_quantity ?? false" />
                    <x-panel.check name="active" label="Visible en el cotizador" :checked="$extra?->active ?? true" />
                </div>
            </div>
        </x-panel.card>
        <div class="flex gap-3">
            <button type="submit" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar</button>
            <a href="{{ route('panel.extras') }}" class="{{ \App\Support\Ui::panelButton('outline') }}">Cancelar</a>
        </div>
    </form>
@endsection
