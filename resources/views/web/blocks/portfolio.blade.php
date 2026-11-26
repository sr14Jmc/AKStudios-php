{{--
    Mosaico del portafolio. En la portada salen los marcados "en el inicio"
    (hasta 8); con $all, todos los visibles (página /portafolio). Sin ninguno,
    no aparece. Solo fotos con autorización del cliente (SPEC cap. 16.1).
--}}
@php
    $items = app(\App\Services\WebContentService::class)->portfolio($all ?? false);
    $shapes = ['tall' => 'row-span-2', 'wide' => 'sm:col-span-2', 'square' => ''];
    $tones = ['from-yellow-200/25 to-stone-950', 'from-amber-400/30 to-stone-950', 'from-orange-300/30 to-stone-950', 'from-yellow-600/30 to-neutral-950', 'from-rose-300/30 to-stone-950', 'from-amber-200/25 to-zinc-950'];
@endphp
@if ($items->isNotEmpty())
    <x-web.section id="portafolio" :eyebrow="($section['eyebrow'] ?? '') ?: null" :title="$section['title']" :description="($section['description'] ?? '') ?: null">
        <div class="grid grid-flow-dense auto-rows-[220px] grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($items as $i => $item)
                <x-web.reveal :delay="$i * 60" class="{{ $shapes[$item->shape] ?? '' }} h-full">
                    <figure class="group relative h-full overflow-hidden rounded-[var(--radius-card)] border border-border">
                        <x-web.photo :src="$item->image" :alt="$item->title" :tone="$tones[$i % count($tones)]" :eager="($all ?? false) && $i < 2" class="h-full transition-transform duration-700 group-hover:scale-105" />
                        <figcaption class="absolute inset-x-0 bottom-0 translate-y-2 bg-gradient-to-t from-black/90 to-transparent p-5 opacity-90 transition-all group-hover:translate-y-0 group-hover:opacity-100">
                            <span class="text-xs uppercase tracking-[0.2em] text-primary">{{ $item->category }}</span>
                            <p class="font-display text-lg font-semibold">{{ $item->title }}</p>
                        </figcaption>
                    </figure>
                </x-web.reveal>
            @endforeach
        </div>
    </x-web.section>
@endif
