{{-- Cotizaciones: las que piden los clientes en la web y las que arma el equipo. Traslado de QuotesView.tsx. --}}
@extends('layouts.panel', ['title' => 'Cotizaciones'])

@section('content')
    <x-panel.page-title title="Cotizaciones" description="Las que piden los clientes en la web y las que armas tú en el panel.">
        <x-slot:actions>
            <a href="{{ route('panel.quotes.create') }}" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nueva cotización</a>
        </x-slot:actions>
    </x-panel.page-title>
    <x-panel.status-filter :url="route('panel.quotes')" :statuses="array_keys(\App\Domain\RequestStatus::QUOTE_LABELS)" :current="$status" />
    <x-panel.request-list empty="No hay cotizaciones con este filtro" :rows="$quotes->map(fn ($q) => [
        'url' => route('panel.quotes.show', $q),
        'code' => $q->code,
        'status' => $q->status,
        'clientName' => $q->client_name,
        'subject' => count($q->options ?? []) > 1
            ? count($q->options).' alternativas · '.collect($q->options)->pluck('packageName')->join(' / ')
            : ($q->snapshot['packageName'] ?? 'A medida · '.($q->snapshot['categoryName'] ?? '—')),
        'eventDate' => $q->event_date,
        'amount' => isset($q->snapshot['totalCents']) ? \App\Support\Ui::soles($q->snapshot['totalCents']) : '',
        'createdAt' => $q->created_at,
    ])->all()" />
@endsection
