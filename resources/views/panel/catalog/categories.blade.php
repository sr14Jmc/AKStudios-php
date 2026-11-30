{{-- Servicios: las categorías que ve el cliente (Bodas, Quinceaños…). Traslado de CategoriesView. --}}
@extends('layouts.panel', ['title' => 'Servicios'])

@section('content')
    <x-panel.page-title title="Servicios" description="Las categorías que ve el cliente (Bodas, Quinceaños…). Sus paquetes se editan en Paquetes.">
        <x-slot:actions><a href="{{ route('panel.categories.create') }}" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nuevo servicio</a></x-slot:actions>
    </x-panel.page-title>
    <x-panel.item-list show-image empty="Aún no hay servicios" :items="$items->map(fn ($c) => [
        'url' => route('panel.categories.edit', $c),
        'title' => $c->name,
        'detail' => $c->summary,
        'image' => $c->image,
        'dimmed' => ! $c->active,
        'badges' => array_values(array_filter([! $c->active ? ['Oculto', 'muted'] : null, ! $c->image ? ['Sin foto', 'danger'] : null])),
    ])->all()" />
@endsection
