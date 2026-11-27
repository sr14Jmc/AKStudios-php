{{-- Título de cada pantalla del panel, con descripción, enlace "volver" y botones opcionales (slots back y actions). --}}
@props(['title', 'description' => null])
<header class="mb-8">
    @isset($back)
        <div class="mb-3 text-sm">{{ $back }}</div>
    @endisset
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="min-w-0">
            <h1 class="font-display text-3xl font-bold sm:text-4xl">{{ $title }}</h1>
            @if ($description)
                <p class="mt-2 text-muted">{{ $description }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap gap-2">{{ $actions }}</div>
        @endisset
    </div>
</header>
