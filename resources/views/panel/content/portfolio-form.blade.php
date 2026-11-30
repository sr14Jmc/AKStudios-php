{{-- Trabajo del portafolio nuevo o editado: foto, título, tipo, forma en el mosaico, orden y visibilidad. Traslado de PortfolioForm.tsx. --}}
@extends('layouts.panel', ['title' => $item ? $item->title : 'Nuevo trabajo'])

@section('content')
    @php $shape = old('shape', $item?->shape ?? 'square'); @endphp
    <x-panel.page-title :title="$item ? $item->title : 'Nuevo trabajo'">
        <x-slot:back><x-panel.back-link :href="route('panel.portfolio')">Portafolio</x-panel.back-link></x-slot:back>
    </x-panel.page-title>
    <form method="POST" action="{{ $item ? route('panel.portfolio.update', $item) : route('panel.portfolio.store') }}" novalidate class="max-w-3xl space-y-6">
        @csrf
        @if ($item) @method('PUT') @endif
        <x-panel.card title="Trabajo">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-panel.image-field name="image" label="Foto" :value="$item?->image" hint="Elige una de la biblioteca o súbela aquí." class="sm:col-span-2" />
                <x-panel.field label="Título" name="title" :value="$item?->title" placeholder="Pre boda en el bosque" hint="Lo que se lee sobre la foto" />
                <x-panel.field label="Tipo de trabajo" name="category" list="portfolio-categories" :value="$item?->category" placeholder="Bodas" />
                <datalist id="portfolio-categories">@foreach ($categories as $c)<option value="{{ $c }}"></option>@endforeach</datalist>
                <fieldset class="sm:col-span-2">
                    <legend class="mb-2 text-sm font-medium">Forma en el mosaico</legend>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @foreach (\App\Http\Requests\Panel\PortfolioForm::SHAPES as $value => [$label, $hint, $box])
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-border p-3 has-[:checked]:border-primary has-[:checked]:bg-primary/10 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary">
                                <input type="radio" name="shape" value="{{ $value }}" @checked($shape === $value) class="sr-only">
                                <span class="grid size-9 shrink-0 place-items-center"><span class="{{ $box }} rounded-sm border-2 border-current text-primary" aria-hidden="true"></span></span>
                                <span><span class="block text-sm font-medium">{{ $label }}</span><span class="block text-xs text-muted">{{ $hint }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <x-panel.field label="Orden" name="sortOrder" type="number" min="0" :value="$item?->sort_order ?? 1" hint="Los números menores salen primero" />
                <div class="space-y-3 self-end pb-2">
                    <x-panel.check name="active" label="Visible en la web" hint="Con autorización del cliente." :checked="$item?->active ?? true" />
                    <x-panel.check name="onHome" label="También en el inicio" hint="La portada muestra hasta 8; en Portafolio salen todos." :checked="$item?->on_home ?? true" />
                </div>
            </div>
        </x-panel.card>
        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar</button>
            <a href="{{ route('panel.portfolio') }}" class="{{ \App\Support\Ui::panelButton('outline') }}">Cancelar</a>
        </div>
    </form>
    @if ($item)
        <div class="mt-6"><x-panel.delete-button :action="route('panel.portfolio.destroy', $item)" what="este trabajo" /></div>
    @endif
@endsection
