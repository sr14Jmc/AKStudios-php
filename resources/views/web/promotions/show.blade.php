{{--
    Página de una promoción (/promociones/<id>/<titulo>): la que se comparte
    en redes. Foto grande, título, descripción, vigencia, precio y botón, más
    los botones para compartir; debajo, las otras promociones vigentes.
    Al compartir el enlace, WhatsApp/Facebook muestran su foto y su título
    (og:image, og:title). $preview: la ve el equipo aunque no esté vigente.
--}}
@use('App\Support\Ui')
@use('App\Support\Img')
@php
    $url = $promo->url();
    $image = $promo->image;
    $srcset = Img::srcset($image);
    $price = $promo->price_cents !== null ? ' Precio: '.Ui::soles($promo->price_cents).'.' : '';
    $summary = \Illuminate\Support\Str::limit(trim((string) $promo->description), 150).$price;
    $shareText = '✨ '.$promo->title.' — '.\Illuminate\Support\Str::limit(trim((string) $promo->description), 110).$price;
@endphp
@extends('layouts.web', ['title' => $promo->title, 'description' => $summary, 'ogImage' => $image ? Img::src($image, 1200) : null, 'noindex' => $preview ? true : null])

@push('head')
    @unless ($preview)
        <link rel="canonical" href="{{ $url }}">
        <meta property="og:url" content="{{ $url }}">
        <meta name="twitter:card" content="summary_large_image">
    @endunless
@endpush

@section('content')
    @if ($preview)
        <div class="fixed inset-x-0 bottom-0 z-[60] border-t border-warning/50 bg-background/95 px-4 py-3 text-center text-sm" role="status">
            Vista previa: esta promoción <strong>no se ve en la web</strong> (está en borrador o fuera de sus fechas). Quien abra el enlace verá «ya terminó».
        </div>
    @endif

    <section class="relative isolate overflow-hidden pt-28 pb-12 sm:pt-32">
        <div aria-hidden="true" class="absolute -top-40 left-1/2 -z-10 size-[36rem] -translate-x-1/2 glow-gold"></div>
        <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 sm:px-6 lg:grid-cols-[1.1fr_1fr] lg:gap-12 lg:px-8">
            <div class="overflow-hidden rounded-[var(--radius-card)] border border-primary/30 bg-surface">
                @if ($image)
                    <img src="{{ $srcset ? Img::src($image, 1200) : $image }}" @if ($srcset) srcset="{{ $srcset }}" sizes="(min-width: 1024px) 560px, calc(100vw - 2rem)" @endif
                        alt="{{ $promo->title }}" fetchpriority="high" class="aspect-[4/3] w-full object-cover">
                @else
                    <div class="grain grid aspect-[4/3] place-items-center bg-gradient-to-br from-primary/40 via-amber-900/30 to-stone-950" role="img" aria-label="{{ $promo->title }}">
                        <x-lucide-sparkles class="size-12 text-primary/60" aria-hidden="true" />
                    </div>
                @endif
            </div>

            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-primary/15 px-3 py-1 text-xs font-semibold text-primary"><x-lucide-sparkles class="size-3.5" aria-hidden="true" /> Promoción</span>
                <h1 class="mt-4 font-display text-4xl font-bold leading-tight sm:text-5xl">{{ $promo->title }}</h1>
                <p class="mt-4 text-lg text-muted">{{ $promo->description }}</p>
                @if ($promo->dates_confirmed)
                    <p class="mt-4 inline-flex items-center gap-2 text-sm text-muted"><x-lucide-calendar-clock class="size-4 text-primary" aria-hidden="true" /> Válido hasta el {{ Ui::date($promo->ends_on) }}.</p>
                @endif
                <div class="mt-6 flex flex-wrap items-center gap-5">
                    @if ($promo->price_cents !== null)
                        <x-web.price :cents="$promo->price_cents" :regular="$promo->regular_price_cents" />
                    @endif
                    <x-web.button :href="$promo->cta_href" size="lg">{{ $promo->cta_label }} <x-lucide-arrow-right class="size-4" aria-hidden="true" /></x-web.button>
                </div>
                <x-web.share :url="$url" :title="$promo->title" :text="$shareText" class="mt-8 border-t border-border pt-6" />
            </div>
        </div>
    </section>

    @include('web.promotions.others', ['others' => $others, 'heading' => 'Otras promociones'])
@endsection
