{{-- Portafolio: trabajos que se ven en la web (todos en Portafolio, hasta 8 en el inicio), con cuántas fotos tiene la galería de cada uno. Traslado de PortfolioView. --}}
@extends('layouts.panel', ['title' => 'Portafolio'])

@section('content')
    @php
        $shape = ['tall' => 'Vertical', 'wide' => 'Horizontal', 'square' => 'Cuadrada'];
        $onHome = $items->filter(fn ($i) => $i->active && $i->on_home)->count();
    @endphp
    <x-panel.page-title title="Portafolio" description="Trabajos que se ven en la web, publicados con autorización del cliente. En Portafolio salen todos los visibles; en el inicio, los marcados (hasta 8).">
        <x-slot:actions><a href="{{ route('panel.portfolio.create') }}" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nuevo trabajo</a></x-slot:actions>
    </x-panel.page-title>
    @if ($onHome > 8)
        <p class="mb-6 rounded-xl border border-danger/40 bg-danger/10 p-3 text-sm" role="alert">Hay {{ $onHome }} trabajos marcados para el inicio: la portada muestra solo los 8 primeros según el orden.</p>
    @endif
    <x-panel.item-list show-image empty="Aún no hay trabajos en el portafolio" :items="$items->map(fn ($p) => [
        'url' => route('panel.portfolio.edit', $p),
        'title' => $p->title,
        'detail' => $p->category.' · '.$p->photos->count().' '.($p->photos->count() === 1 ? 'foto' : 'fotos').' en su galería · '.($shape[$p->shape] ?? $p->shape).' · orden '.$p->sort_order,
        'image' => $p->coverUrl(thumb: true),
        'dimmed' => ! $p->active,
        'badges' => ! $p->active ? [['Oculto', 'muted']] : ($p->on_home ? [['En el inicio', 'gold']] : []),
    ])->all()" />
@endsection
