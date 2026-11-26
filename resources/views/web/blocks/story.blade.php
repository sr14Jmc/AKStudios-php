{{--
    "Nuestra historia": tarjeta inclinada con el logo (el diafragma dispara al
    aparecer y al pasar el mouse), sello "AK", dos pilares y una cita.
    Recibe $story; $featured = es lo principal de la página.
--}}
<x-web.section id="historia">
    <div class="grid items-center gap-16 lg:grid-cols-[0.9fr_1.1fr]">
        <x-web.reveal class="relative mx-auto w-full max-w-sm px-4 pb-16 sm:max-w-md lg:pb-0">
            <div class="-rotate-3 rounded-[2rem] border border-border bg-gradient-to-br from-elevated to-background p-3 shadow-2xl shadow-black/60 transition-transform duration-700 hover:rotate-0">
                <div class="grid aspect-[4/5] place-items-center rounded-[1.5rem] border border-border/70 p-8">
                    <x-web.aperture-logo :eager="$featured ?? false" class="w-full" />
                </div>
            </div>
            <div class="absolute right-0 bottom-0 grid size-36 place-items-center rounded-full bg-gradient-to-br from-accent to-primary p-4 text-center text-on-primary shadow-[0_20px_60px_-10px_rgba(229,174,47,.6)] sm:size-44 lg:-right-6 lg:-bottom-8">
                <div>
                    <p class="font-display text-4xl font-bold sm:text-5xl">{{ $story['badge']['title'] }}</p>
                    <p class="mt-1 text-[11px] leading-tight font-medium sm:text-xs">{{ $story['badge']['text'] }}</p>
                </div>
            </div>
        </x-web.reveal>
        <div>
            <x-web.reveal>
                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-primary">{{ $story['eyebrow'] }}</p>
                <h2 class="font-display text-4xl leading-tight font-bold sm:text-6xl">{{ $story['title'] }} <span class="text-gold italic">{{ $story['highlight'] }}</span></h2>
                <p class="mt-6 text-lg text-muted">{{ $story['intro'] }}</p>
            </x-web.reveal>
            <div class="mt-10 grid gap-5 sm:grid-cols-2">
                @foreach ($story['pillars'] as $i => $pillar)
                    <x-web.reveal :delay="$i * 120" class="h-full">
                        <article class="h-full rounded-[var(--radius-card)] border border-border bg-surface p-6">
                            <p class="text-xs font-semibold text-primary">{{ sprintf('%02d', $i + 1) }}</p>
                            <h3 class="mt-3 text-xl font-semibold">{{ $pillar['title'] }}</h3>
                            <p class="mt-3 text-sm leading-relaxed text-text/80">{{ $pillar['text'] }}</p>
                        </article>
                    </x-web.reveal>
                @endforeach
            </div>
            @if ($story['quote'])
                <x-web.reveal>
                    <blockquote class="mt-10 border-l-2 border-primary pl-6 font-display text-xl text-text/90 italic sm:text-2xl">“{{ $story['quote'] }}”</blockquote>
                </x-web.reveal>
            @endif
        </div>
    </div>
</x-web.section>
