{{--
    Actualidad AK (/actualidad): encabezado editable (Panel → Textos de la
    web), categorías con publicaciones, buscador, la destacada en grande (solo
    en la primera página sin filtros), tarjetas y páginas.
    Recibe $texts, $lead, $posts (paginador), $categories, $category, $search.
--}}
@extends('layouts.web')

@push('head')
    <link rel="alternate" type="application/rss+xml" title="Actualidad AK" href="{{ route('news.feed') }}">
    @if ($posts->currentPage() > 1 || $category || $search)
        <link rel="canonical" href="{{ route('news') }}">
    @endif
@endpush

@section('content')
    <x-web.page-header :eyebrow="$texts['eyebrow']" :title="$texts['title']" :description="$texts['description']" />

    @php $hasAny = $lead || $posts->total() > 0 || $category || $search; @endphp

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        @if ($hasAny)
            {{-- Categorías y buscador --}}
            <div class="mb-10 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <nav aria-label="Categorías" class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
                    @php $chip = fn (bool $on) => 'shrink-0 whitespace-nowrap rounded-full border px-4 py-2 text-sm transition-colors '.($on ? 'border-primary bg-primary font-semibold text-on-primary' : 'border-border text-text/80 hover:border-primary/60 hover:text-primary'); @endphp
                    <a href="{{ route('news', array_filter(['q' => $search])) }}" class="{{ $chip(! $category) }}" @if (! $category) aria-current="page" @endif>Todo</a>
                    @foreach ($categories as $key => $c)
                        <a href="{{ route('news', array_filter(['categoria' => $key, 'q' => $search])) }}" class="{{ $chip($category === $key) }}" @if ($category === $key) aria-current="page" @endif>
                            {{ $c['label'] }} <span class="{{ $category === $key ? 'text-on-primary/70' : 'text-muted' }}">{{ $c['count'] }}</span>
                        </a>
                    @endforeach
                </nav>
                <form method="GET" action="{{ route('news') }}" role="search" class="relative w-full lg:w-80">
                    @if ($category)<input type="hidden" name="categoria" value="{{ $category }}">@endif
                    <label for="buscar" class="sr-only">Buscar en Actualidad</label>
                    <x-lucide-search class="pointer-events-none absolute left-4 top-1/2 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                    <input id="buscar" name="q" type="search" value="{{ $search }}" maxlength="80" placeholder="Buscar historias, consejos…"
                        class="w-full rounded-full border border-border bg-surface py-2.5 pr-4 pl-11 text-sm placeholder:text-muted focus:border-primary focus:outline-none">
                </form>
            </div>

            @if ($category || $search)
                <p class="mb-8 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted" role="status">
                    <span>
                        {{ $posts->total() }} {{ $posts->total() === 1 ? 'publicación' : 'publicaciones' }}@if ($category) en <strong class="text-text">{{ \App\Domain\News::categoryLabel($category) }}</strong>@endif @if ($search) para «<strong class="text-text">{{ $search }}</strong>»@endif
                    </span>
                    <a href="{{ route('news') }}" class="inline-flex items-center gap-1 text-primary hover:underline"><x-lucide-x class="size-3.5" aria-hidden="true" /> Quitar filtros</a>
                </p>
            @endif

            {{-- Destacada --}}
            @if ($lead)
                <x-web.reveal class="mb-10">
                    <x-web.news-card :post="$lead" lead eager />
                </x-web.reveal>
            @endif

            @if ($posts->isNotEmpty())
                <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($posts as $i => $post)
                        <li><x-web.reveal :delay="($i % 3) * 100" class="h-full"><x-web.news-card :post="$post" /></x-web.reveal></li>
                    @endforeach
                </ul>
            @elseif ($category || $search)
                <div class="rounded-[var(--radius-card)] border border-dashed border-border px-6 py-16 text-center">
                    <x-lucide-search-x class="mx-auto size-8 text-muted" aria-hidden="true" />
                    <p class="mt-3 font-medium">No encontramos publicaciones con ese filtro.</p>
                    <a href="{{ route('news') }}" class="mt-2 inline-block text-sm text-primary hover:underline">Ver todas</a>
                </div>
            @endif

            {{-- Páginas --}}
            @if ($posts->hasPages())
                <nav aria-label="Páginas" class="mt-12 flex items-center justify-between gap-4 border-t border-border pt-6 text-sm">
                    @if ($posts->previousPageUrl())
                        <a href="{{ $posts->previousPageUrl() }}" class="inline-flex items-center gap-2 text-primary hover:underline" rel="prev"><x-lucide-arrow-left class="size-4" aria-hidden="true" /> Más recientes</a>
                    @else
                        <span></span>
                    @endif
                    <span class="text-muted">Página {{ $posts->currentPage() }} de {{ $posts->lastPage() }}</span>
                    @if ($posts->nextPageUrl())
                        <a href="{{ $posts->nextPageUrl() }}" class="inline-flex items-center gap-2 text-primary hover:underline" rel="next">Anteriores <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
                    @else
                        <span></span>
                    @endif
                </nav>
            @endif
        @else
            {{-- Aún no hay publicaciones --}}
            <div class="relative overflow-hidden rounded-[var(--radius-card)] border border-border bg-surface px-6 py-16 text-center sm:py-20">
                <div aria-hidden="true" class="absolute -top-24 left-1/2 -z-0 size-80 -translate-x-1/2 rounded-full bg-primary/10 blur-[90px]"></div>
                <div class="relative">
                    <x-lucide-newspaper class="mx-auto size-10 text-primary" aria-hidden="true" />
                    <h2 class="mt-4 font-display text-3xl font-bold">Muy pronto, nuestras historias</h2>
                    <p class="mx-auto mt-3 max-w-lg text-muted">Estamos preparando consejos para tu sesión, historias detrás de cámaras y novedades del estudio. Mientras tanto, mira los trabajos que ya contamos.</p>
                    <div class="mt-8 flex flex-wrap justify-center gap-3">
                        <x-web.button href="/portafolio" size="lg"><x-lucide-images class="size-5" aria-hidden="true" /> Ver portafolio</x-web.button>
                        <x-web.button href="/reservar-sesion" variant="outline" size="lg">Reservar sesión</x-web.button>
                    </div>
                </div>
            </div>
        @endif

        @if ($hasAny)
            <p class="mt-14 text-center text-xs text-muted">
                <a href="{{ route('news.feed') }}" class="inline-flex items-center gap-1.5 hover:text-primary"><x-lucide-rss class="size-3.5" aria-hidden="true" /> Sigue Actualidad AK por RSS</a>
            </p>
        @endif
    </div>
@endsection
