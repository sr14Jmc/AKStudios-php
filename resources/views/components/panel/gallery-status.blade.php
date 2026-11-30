{{-- Etiqueta del estado de una galería (siempre con su texto). --}}
@props(['status'])
@php
    $tones = ['borrador' => 'bg-text/10 text-muted', 'abierta' => 'bg-sky-400/15 text-sky-300', 'enviada' => 'bg-warning/15 text-warning',
        'en_edicion' => 'bg-primary/15 text-primary', 'lista' => 'bg-success/15 text-success', 'cerrada' => 'bg-text/10 text-muted'];
@endphp
<span class="inline-flex shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $tones[$status] ?? '' }}">{{ \App\Domain\Galleries::STATUS_LABELS[$status] ?? $status }}</span>
