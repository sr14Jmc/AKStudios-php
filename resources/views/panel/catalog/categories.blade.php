{{--
    Servicios: las categorías que ve el cliente (Bodas, Quinceaños…), con
    atajos para mostrar u ocultar, editar y eliminar (solo si nada los usa).
    Traslado de CategoriesView.
--}}
@extends('layouts.panel', ['title' => 'Servicios'])
@use('App\Services\CatalogService')
@use('App\Support\Img')

@section('content')
    <x-panel.page-title title="Servicios" description="Las categorías que ve el cliente (Bodas, Quinceaños…). El ojo lo muestra u oculta en la web (con sus paquetes), el lápiz lo edita y la papelera lo elimina si nadie lo usó.">
        <x-slot:actions><a href="{{ route('panel.categories.create') }}" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nuevo servicio</a></x-slot:actions>
    </x-panel.page-title>

    @if ($items->isEmpty())
        <x-panel.empty-state title="Aún no hay servicios" />
    @else
        <ul class="divide-y divide-border overflow-hidden rounded-2xl border border-border">
            @foreach ($items as $c)
                @php
                    $u = $usage[$c->id];
                    $why = CatalogService::usageText($u);
                @endphp
                <li class="flex flex-wrap items-center gap-x-4 gap-y-3 bg-surface p-4">
                    <a href="{{ route('panel.categories.edit', $c) }}" class="flex min-w-0 flex-1 basis-56 items-center gap-4 {{ $c->active ? '' : 'opacity-60' }}">
                        <span class="relative size-14 shrink-0 overflow-hidden rounded-xl border border-border bg-background">
                            @if ($c->image)
                                <img src="{{ Img::src($c->image, 400) }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
                            @else
                                <x-lucide-image class="absolute inset-0 m-auto size-5 text-muted" aria-hidden="true" />
                            @endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="flex flex-wrap items-center gap-2">
                                <span class="font-medium hover:text-primary">{{ $c->name }}</span>
                                @unless ($c->active)<span class="rounded-full bg-elevated px-2 py-0.5 text-[11px] font-semibold text-muted">Oculto</span>@endunless
                                @unless ($c->image)<span class="rounded-full bg-danger/15 px-2 py-0.5 text-[11px] font-semibold text-danger">Sin foto</span>@endunless
                            </span>
                            <span class="mt-0.5 block truncate text-sm text-muted">
                                {{ $u['packages'] === 1 ? '1 paquete' : $u['packages'].' paquetes' }}@if ($c->summary) · {{ $c->summary }}@endif
                            </span>
                        </span>
                    </a>
                    <x-panel.catalog-actions :name="$c->name" :active="$c->active"
                        :toggle-url="route('panel.categories.active', $c)" :edit-url="route('panel.categories.edit', $c)" :delete-url="route('panel.categories.destroy', $c)"
                        :blocked="$why ? 'No se puede eliminar: tiene '.$why.'. Ocúltalo con el ojo y ya no se verá en la web (ni sus paquetes).' : null"
                        :delete-note="match (true) { $u['packages'] === 0 => '', $u['packages'] === 1 => ' y su paquete', default => ' y sus '.$u['packages'].' paquetes' }" />
                </li>
            @endforeach
        </ul>
    @endif
@endsection
