{{--
    Portada: título grande con la parte en dorado, dos botones y el isotipo
    flotando con el diafragma que dispara cada pocos segundos.
    Recibe $hero (textos de Panel → Textos de la web).
--}}
@php
    $highlight = $hero['highlight'];
    [$before, $after] = $highlight !== '' && str_contains($hero['title'], $highlight)
        ? explode($highlight, $hero['title'], 2)
        : [$hero['title'], ''];
@endphp
<section class="grain relative isolate flex min-h-[100dvh] items-center overflow-hidden pt-24">
    <div aria-hidden="true" class="absolute top-1/4 right-[-10%] -z-10 size-[42rem] glow-gold"></div>
    <div aria-hidden="true" class="absolute inset-x-0 bottom-0 -z-10 h-40 bg-gradient-to-t from-background to-transparent"></div>

    <div class="mx-auto grid w-full max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-[1.2fr_1fr] lg:px-8">
        <div>
            @if ($hero['eyebrow'])
                <p class="mb-6 inline-flex items-center gap-2 rounded-full border border-primary/30 bg-primary/10 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.2em] text-primary">{{ $hero['eyebrow'] }}</p>
            @endif
            <h1 class="font-display text-5xl leading-[1.05] font-bold sm:text-6xl lg:text-7xl">
                {{ $before }}@if ($highlight !== '' && str_contains($hero['title'], $highlight))<span class="text-gold italic">{{ $highlight }}</span>@endif{{ $after }}
            </h1>
            <p class="mt-6 max-w-xl text-lg text-muted sm:text-xl">{{ $hero['subtitle'] }}</p>
            <div class="mt-10 flex flex-col gap-3 sm:flex-row">
                <x-web.button :href="$hero['primaryCta']['href']" size="lg">{{ $hero['primaryCta']['label'] }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></x-web.button>
                <x-web.button :href="$hero['secondaryCta']['href']" size="lg" variant="outline">{{ $hero['secondaryCta']['label'] }}</x-web.button>
            </div>
        </div>

        {{-- Marco cuadrado: así los anillos son círculos aunque el logo sea apaisado. --}}
        <div class="relative mx-auto grid aspect-square w-full max-w-[17rem] place-items-center sm:max-w-sm lg:max-w-md">
            <div aria-hidden="true" class="absolute inset-[8%] rounded-full border border-primary/20"></div>
            <div aria-hidden="true" class="absolute inset-0 rounded-full border border-primary/10"></div>
            {{-- Brillo fijo en vez de drop-shadow: el diafragma se anima y una sombra desenfocada se recalcularía en cada cuadro. --}}
            <div aria-hidden="true" class="glow-gold-soft absolute inset-[12%] translate-y-[6%]"></div>
            <x-web.aperture-logo loop eager sizes="(min-width: 1024px) 23rem, (min-width: 640px) 20rem, 14rem" class="animate-float w-[82%]" />
        </div>
    </div>
</section>
