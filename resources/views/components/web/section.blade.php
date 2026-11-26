{{-- Contenedor estándar de sección: ancho máximo, espaciado y encabezado opcional (antetítulo, título, descripción). --}}
@props(['id' => null, 'eyebrow' => null, 'title' => null, 'description' => null, 'centered' => false])
<section @if ($id) id="{{ $id }}" @endif {{ $attributes->merge(['class' => 'relative py-20 sm:py-28']) }}>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        @if ($eyebrow || $title || $description)
            <x-web.reveal class="mb-12 max-w-2xl {{ $centered ? 'mx-auto text-center' : '' }}">
                @if ($eyebrow)
                    <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-primary">{{ $eyebrow }}</p>
                @endif
                @if ($title)
                    <h2 class="font-display text-3xl font-bold leading-tight sm:text-5xl">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="mt-4 text-lg text-muted">{{ $description }}</p>
                @endif
            </x-web.reveal>
        @endif
        {{ $slot }}
    </div>
</section>
