{{-- Extras: complementos que el cliente puede sumar en el cotizador. Traslado de ExtrasView. --}}
@extends('layouts.panel', ['title' => 'Extras'])

@section('content')
    <x-panel.page-title title="Extras" description="Complementos que el cliente puede sumar en el cotizador.">
        <x-slot:actions><a href="{{ route('panel.extras.create') }}" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nuevo extra</a></x-slot:actions>
    </x-panel.page-title>
    <x-panel.item-list empty="Aún no hay extras" :items="$items->map(fn ($e) => [
        'url' => route('panel.extras.edit', $e),
        'title' => $e->name,
        'detail' => \App\Support\Ui::soles($e->unit_price_cents).' '.$e->unit.($e->allows_quantity ? ' · permite cantidad' : ''),
        'dimmed' => ! $e->active,
        'badges' => $e->active ? [] : [['Oculto', 'muted']],
    ])->all()" />
@endsection
