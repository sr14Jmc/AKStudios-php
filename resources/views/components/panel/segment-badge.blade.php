{{-- Segmento de un cliente: Nuevo, Recurrente, Frecuente o Inactivo. --}}
@props(['segment'])
@php
    $tones = ['nuevo' => 'bg-sky-400/15 text-sky-300', 'recurrente' => 'bg-primary/15 text-primary', 'frecuente' => 'bg-success/15 text-success', 'inactivo' => 'bg-elevated text-muted'];
@endphp
<span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $tones[$segment] }}">{{ \App\Domain\Clients::SEGMENT_LABELS[$segment] }}</span>
