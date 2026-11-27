{{-- Tarjeta del panel con título y botones opcionales (slot actions). --}}
@props(['title' => null])
<section {{ $attributes->merge(['class' => 'min-w-0 rounded-2xl border border-border bg-surface p-5 sm:p-6']) }}>
    @if ($title || isset($actions))
        <header class="mb-4 flex flex-wrap items-center justify-between gap-3">
            @if ($title)
                <h2 class="text-base font-semibold">{{ $title }}</h2>
            @endif
            {{ $actions ?? '' }}
        </header>
    @endif
    {{ $slot }}
</section>
