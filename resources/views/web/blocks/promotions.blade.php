{{-- Promociones publicadas y vigentes (SPEC cap. 8.2), cada una con su página y botón «Compartir» (redes). Sin ninguna, la sección no aparece. Recibe $section (títulos). --}}
@php $promos = app(\App\Services\WebContentService::class)->promotions(); @endphp
@if ($promos->isNotEmpty())
    <x-web.section id="promociones" :eyebrow="$section['eyebrow'] ?: null" :title="$section['title']" :description="$section['description'] ?: null">
        <div class="grid gap-6 {{ $promos->count() > 1 ? 'md:grid-cols-2' : '' }}">
            @foreach ($promos as $i => $promo)
                <x-web.reveal :delay="$i * 100" class="h-full">
                    <article class="group relative flex h-full flex-col overflow-hidden rounded-[var(--radius-card)] border border-primary/30 bg-surface sm:flex-row">
                        <x-web.photo :src="$promo->image" :alt="$promo->title" sizes="(min-width: 768px) 20vw, (min-width: 640px) 40vw, calc(100vw - 2rem)" tone="from-primary/40 via-amber-900/30 to-stone-950" class="aspect-[16/9] shrink-0 sm:aspect-auto sm:w-2/5" />
                        <div class="relative flex flex-1 flex-col p-6 sm:p-8">
                            <x-lucide-sparkles aria-hidden="true" class="absolute top-5 right-5 size-6 text-primary/40" />
                            <span class="mb-3 w-fit rounded-full bg-primary/15 px-3 py-1 text-xs font-semibold text-primary">Promoción</span>
                            <h3 class="font-display text-2xl font-bold sm:text-3xl"><a href="{{ $promo->url() }}" class="hover:text-primary">{{ $promo->title }}</a></h3>
                            <p class="mt-3 flex-1 text-muted">{{ $promo->description }}</p>
                            @if ($promo->dates_confirmed)
                                <p class="mt-3 text-xs text-muted">Válido hasta el {{ \App\Support\Ui::date($promo->ends_on) }}.</p>
                            @endif
                            <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                                @if ($promo->price_cents !== null)
                                    <x-web.price :cents="$promo->price_cents" :regular="$promo->regular_price_cents" />
                                @endif
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-web.share compact :url="$promo->url()" :title="$promo->title" :text="'✨ '.$promo->title.' — '.\Illuminate\Support\Str::limit(trim((string) $promo->description), 110)" />
                                    <x-web.button :href="$promo->cta_href">{{ $promo->cta_label }}</x-web.button>
                                </div>
                            </div>
                        </div>
                    </article>
                </x-web.reveal>
            @endforeach
        </div>
    </x-web.section>
@endif
