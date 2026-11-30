{{--
    Página de un trabajo del portafolio (/portafolio/<slug>), como las
    "sesiones" del WordPress: portada, tipo, título e historia; galería en
    mosaico con miniaturas livianas (la foto grande se descarga solo al
    abrirla en el visor); invitación a reservar y "Más historias".
    Lógica del visor en resources/js/portfolio.js.
--}}
@php
    $cover = $item->coverUrl();
    $photos = $item->photos;
    $story = trim((string) $item->story);
    $summary = $story !== '' ? \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $story), 155) : "{$item->category} · trabajo de AK JhamilMc Studios en Cajamarca.";
@endphp
@extends('layouts.web', ['title' => $item->title, 'description' => $summary, 'ogImage' => $cover])

@section('content')
    <div x-data="photoViewer(@js([
        'photos' => $photos->map(fn ($p) => ['full' => $p->url(), 'w' => $p->width, 'h' => $p->height])->values(),
        'title' => $item->title,
    ]))" @keydown.window="key($event)">
        {{-- Portada --}}
        <header class="relative isolate overflow-hidden border-b border-border pt-36 pb-16 sm:pb-24">
            @if ($cover)
                <img src="{{ $cover }}" alt="" fetchpriority="high" class="absolute inset-0 -z-20 size-full object-cover opacity-45">
            @endif
            <div aria-hidden="true" class="absolute inset-0 -z-10 bg-gradient-to-t from-background via-background/70 to-background/30"></div>
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <a href="{{ route('portfolio') }}" class="inline-flex items-center gap-2 text-sm text-muted hover:text-primary">
                    <x-lucide-arrow-left class="size-4" aria-hidden="true" /> Portafolio
                </a>
                <p class="mt-6 text-xs font-semibold uppercase tracking-[0.25em] text-primary">{{ $item->category }}</p>
                <h1 class="mt-3 max-w-3xl font-display text-4xl font-bold sm:text-6xl">{{ $item->title }}</h1>
                @if ($photos->isNotEmpty())
                    <p class="mt-4 inline-flex items-center gap-2 text-sm text-muted"><x-lucide-images class="size-4 text-primary" aria-hidden="true" /> {{ $photos->count() }} {{ $photos->count() === 1 ? 'fotografía' : 'fotografías' }}</p>
                @endif
            </div>
        </header>

        {{-- Historia --}}
        @if ($story !== '')
            <section class="mx-auto max-w-3xl px-4 pt-14 sm:px-6 lg:px-8">
                <div class="space-y-4 text-lg leading-relaxed text-text/90">
                    @foreach (preg_split('/\n\s*\n/', $story) as $paragraph)
                        <p>{!! nl2br(e(trim($paragraph))) !!}</p>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Galería --}}
        <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8" aria-label="Galería de fotos">
            @if ($photos->isEmpty())
                @if ($cover)
                    <img src="{{ $cover }}" alt="{{ $item->title }}" class="mx-auto max-h-[80vh] rounded-[var(--radius-card)] border border-border">
                @endif
            @else
                @php $cols = $photos->count() <= 2 ? 'sm:columns-2' : ($photos->count() <= 6 ? 'sm:columns-2 lg:columns-3' : 'sm:columns-2 lg:columns-3 xl:columns-4'); @endphp
                <ul class="columns-1 gap-4 {{ $cols }}">
                    @foreach ($photos as $i => $p)
                        <li class="mb-4 break-inside-avoid">
                            <button type="button" @click="show({{ $i }})" class="group block w-full overflow-hidden rounded-2xl border border-border bg-surface focus-visible:ring-2 focus-visible:ring-primary"
                                aria-label="Ver foto {{ $i + 1 }} de {{ $photos->count() }} en grande">
                                <img src="{{ $p->thumbUrl() }}" alt="{{ $item->title }} — foto {{ $i + 1 }}" width="{{ $p->width }}" height="{{ $p->height }}"
                                    loading="{{ $i < 3 ? 'eager' : 'lazy' }}" decoding="async" class="h-auto w-full transition-transform duration-700 group-hover:scale-[1.03]">
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Invitación --}}
        <section class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8">
            <div class="flex flex-col items-start justify-between gap-6 rounded-[var(--radius-card)] border border-primary/30 bg-gradient-to-br from-primary/10 to-transparent p-7 sm:flex-row sm:items-center sm:p-10">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-primary">¿Te imaginas la tuya?</p>
                    <h2 class="mt-2 font-display text-3xl font-bold">Contemos tu historia</h2>
                    <p class="mt-2 text-muted">Separa tu fecha o pide una propuesta a tu medida.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-web.button href="/reservar-sesion" size="lg"><x-lucide-calendar-check class="size-5" aria-hidden="true" /> Reservar</x-web.button>
                    <x-web.button href="/cotizar" variant="outline" size="lg">Cotizar</x-web.button>
                </div>
            </div>
        </section>

        {{-- Más historias --}}
        @if ($related->isNotEmpty())
            <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
                <h2 class="mb-6 font-display text-3xl font-bold">Más historias</h2>
                <ul class="grid gap-4 sm:grid-cols-3">
                    @foreach ($related as $r)
                        <li>
                            <a href="{{ route('portfolio.show', $r->slug) }}" class="group relative block aspect-[4/5] overflow-hidden rounded-[var(--radius-card)] border border-border">
                                <x-web.photo :src="$r->coverUrl()" :alt="$r->title" class="h-full transition-transform duration-700 group-hover:scale-105" />
                                <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/90 to-transparent p-5">
                                    <span class="text-xs uppercase tracking-[0.2em] text-primary">{{ $r->category }}</span>
                                    <span class="block font-display text-lg font-semibold">{{ $r->title }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @else
            <div class="pb-16"></div>
        @endif

        {{-- Visor a pantalla completa --}}
        <template x-if="current">
            <div class="fixed inset-0 z-50 flex flex-col bg-black" role="dialog" aria-modal="true" :aria-label="`Foto ${index + 1} de ${photos.length}`"
                @touchstart="touchStart($event)" @touchend="touchEnd($event)">
                <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm text-white/80">
                    <span x-text="`${index + 1} / ${photos.length}`"></span>
                    <button x-ref="close" type="button" @click="close()" class="grid size-10 place-items-center rounded-full hover:bg-white/10" aria-label="Cerrar"><x-lucide-x class="size-6" aria-hidden="true" /></button>
                </div>
                <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 pb-6">
                    <button type="button" @click="go(-1)" class="absolute left-2 hidden size-12 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:grid" aria-label="Foto anterior"><x-lucide-chevron-left class="size-7" aria-hidden="true" /></button>
                    <x-web.aperture-spinner x-show="loading" class="absolute size-10 text-white/60" />
                    <img :src="current.full" :alt="`${title} — foto ${index + 1}`" :width="current.w" :height="current.h" @load="loading = false"
                        class="max-h-full max-w-full object-contain transition-opacity duration-300" :class="loading ? 'opacity-0' : 'opacity-100'">
                    <button type="button" @click="go(1)" class="absolute right-2 hidden size-12 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:grid" aria-label="Foto siguiente"><x-lucide-chevron-right class="size-7" aria-hidden="true" /></button>
                </div>
            </div>
        </template>
    </div>
@endsection
