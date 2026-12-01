{{--
    Tarjeta de una publicación de Actualidad AK (listado, inicio y "Sigue
    leyendo"): portada, categoría, fecha, tiempo de lectura, título, resumen
    y contadores. `lead`: versión grande y horizontal para la destacada.
--}}
@props(['post', 'lead' => false, 'eager' => false])
@php
    $cover = $post->coverUrl(thumb: true);
    $date = \App\Support\Ui::longDate($post->published_at);
@endphp
<article {{ $attributes->merge(['class' => 'group relative flex h-full overflow-hidden rounded-[var(--radius-card)] border border-border bg-surface transition-colors hover:border-primary/50 '.($lead ? 'flex-col lg:flex-row' : 'flex-col')]) }}>
    <div class="relative shrink-0 overflow-hidden {{ $lead ? 'aspect-[16/10] lg:aspect-auto lg:min-h-[26rem] lg:w-3/5' : 'aspect-[16/10]' }}">
        <x-web.photo :src="$cover" :alt="$post->cover_alt ?: $post->title" :eager="$eager" :sizes="$lead ? '(min-width: 1024px) 60vw, calc(100vw - 2rem)' : \App\Support\Img::CARD_SIZES" class="size-full transition-transform duration-700 group-hover:scale-105" />
        <span class="absolute left-4 top-4 rounded-full bg-background/90 px-3 py-1 text-xs font-semibold text-primary">{{ $post->categoryLabel() }}</span>
        @if ($lead && $post->featured)
            <span class="absolute right-4 top-4 inline-flex items-center gap-1 rounded-full bg-primary px-3 py-1 text-xs font-semibold text-on-primary"><x-lucide-star class="size-3.5" aria-hidden="true" /> Destacado</span>
        @endif
        @if ($post->video_url)
            <span class="absolute bottom-4 left-4 grid size-11 place-items-center rounded-full bg-black/70 text-white" title="Incluye video"><x-lucide-play class="size-5 translate-x-px" aria-hidden="true" /><span class="sr-only">Incluye video</span></span>
        @endif
    </div>
    <div class="flex flex-1 flex-col {{ $lead ? 'p-6 sm:p-8 lg:justify-center lg:p-10' : 'p-6' }}">
        <p class="text-xs text-muted">
            <time datetime="{{ $post->published_at?->toDateString() }}">{{ $date }}</time> · {{ $post->readingMinutes() }} min de lectura
        </p>
        <h3 class="mt-2 font-display font-bold leading-tight {{ $lead ? 'text-3xl sm:text-4xl' : 'text-xl' }}">
            {{-- Toda la tarjeta es el enlace (el ::after cubre la tarjeta). --}}
            <a href="{{ $post->url() }}" class="after:absolute after:inset-0 hover:text-primary focus-visible:outline-none after:focus-visible:rounded-[var(--radius-card)] after:focus-visible:ring-2 after:focus-visible:ring-primary">{{ $post->title }}</a>
        </h3>
        <p class="mt-3 text-muted {{ $lead ? 'line-clamp-4 text-lg' : 'line-clamp-3 text-sm' }}">{{ $post->summary($lead ? 260 : 160) }}</p>
        <div class="mt-auto flex items-center gap-4 pt-5 text-sm text-muted">
            <span class="inline-flex items-center gap-1.5" title="Me gusta"><x-lucide-heart class="size-4 {{ $post->likes_count ? 'fill-primary text-primary' : '' }}" aria-hidden="true" />{{ $post->likes_count }}<span class="sr-only"> Me gusta</span></span>
            @if ($post->allow_comments || $post->comments_count)
                <span class="inline-flex items-center gap-1.5" title="Comentarios"><x-lucide-message-circle class="size-4" aria-hidden="true" />{{ $post->comments_count }}<span class="sr-only"> comentarios</span></span>
            @endif
            <span class="ml-auto inline-flex items-center gap-1 font-medium text-primary">Leer <x-lucide-arrow-right class="size-4 transition-transform group-hover:translate-x-1" aria-hidden="true" /></span>
        </div>
    </div>
</article>
