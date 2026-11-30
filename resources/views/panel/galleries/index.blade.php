{{--
    Galerías: todas, con su estado, avance de la selección y cliente. Se crean
    con «Nueva galería» (cliente sin reserva) o desde la ficha de la reserva.
    Traslado de GalleriesView.
--}}
@extends('layouts.panel', ['title' => 'Galerías'])

@section('content')
    <x-panel.page-title title="Galerías" description="Fotos de prueba para que cada cliente elija las suyas con su enlace y su clave, y la entrega final.">
        <x-slot:actions>
            <a href="{{ route('panel.galleries.create') }}" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nueva galería</a>
        </x-slot:actions>
    </x-panel.page-title>
    @if ($galleries->isEmpty())
        <x-panel.empty-state title="Aún no hay galerías">Usa «Nueva galería» o créala desde la ficha de una reserva.</x-panel.empty-state>
    @else
        <ul class="divide-y divide-border rounded-2xl border border-border bg-surface">
            @foreach ($galleries as $g)
                <li>
                    <a href="{{ route('panel.galleries.show', $g) }}" class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-elevated/50 sm:p-5">
                        <span class="min-w-0">
                            <span class="block truncate font-medium">{{ $g->title }}</span>
                            <span class="block truncate text-sm text-muted">
                                {{ $g->clientName() }} · {{ $g->reservation?->code ?? 'Sin reserva' }} · {{ $g->counts['prueba'] }} fotos de prueba ·
                                {{ $g->selection_limit > 0 ? $g->counts['picked'].' de '.$g->selection_limit.' elegidas' : $g->counts['picked'].' elegidas' }}
                            </span>
                        </span>
                        <x-panel.gallery-status :status="$g->status" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
