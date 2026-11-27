{{-- Enlace "volver" de las pantallas de detalle. --}}
@props(['href'])
<a href="{{ $href }}" class="inline-flex items-center gap-1 text-muted hover:text-text">
    <x-lucide-arrow-left class="size-4" aria-hidden="true" /> {{ $slot }}
</a>
