{{-- Encabezado de las páginas internas (todas menos el inicio). Los textos se editan en el panel. --}}
@props(['eyebrow' => '', 'title', 'description' => ''])
<header class="grain relative overflow-hidden border-b border-border pt-36 pb-16">
    <div aria-hidden="true" class="absolute -top-40 left-1/2 -z-10 size-[36rem] -translate-x-1/2 rounded-full bg-primary/15 blur-[120px]"></div>
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        @if ($eyebrow)
            <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-primary">{{ $eyebrow }}</p>
        @endif
        <h1 class="max-w-3xl font-display text-4xl font-bold sm:text-6xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-5 max-w-2xl text-lg text-muted">{{ $description }}</p>
        @endif
    </div>
</header>
