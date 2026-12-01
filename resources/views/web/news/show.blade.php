{{--
    Publicación de Actualidad AK (/actualidad/<slug>), con la plantilla
    editorial que se aplica sola (SPEC cap. 23.4): portada, categoría, autor,
    fecha y lectura; entradilla; video; texto; galería con visor; Me gusta y
    compartir; invitación a reservar (con el servicio de la publicación);
    comentarios revisados por el estudio y "Sigue leyendo".
    También es la vista previa del panel ($preview = true: avisa el estado y
    no cuenta ni guarda nada). Lógica en resources/js/news.js y portfolio.js.
--}}
@use('App\Support\Ui')
@php
    $cover = $post->coverUrl();
    $coverSet = \App\Support\Img::srcset($cover);
    $photos = $post->photos;
    $video = $post->video();
    $summary = $post->seo_description ?: $post->summary(155);
    $url = $preview ? route('panel.news.preview', $post) : $post->url();
    $date = Ui::longDate($post->published_at ?? now());
    $service = $post->service;
    $shareText = rawurlencode($post->title.' — '.$url);
@endphp
@extends('layouts.web', ['title' => $post->seo_title ?: $post->title, 'description' => $summary, 'ogImage' => $cover, 'noindex' => $preview ? true : null])

@push('head')
    @unless ($preview)
        <link rel="canonical" href="{{ $url }}">
        <meta property="article:published_time" content="{{ $post->published_at?->toIso8601String() }}">
        <meta property="article:section" content="{{ $post->categoryLabel() }}">
        <meta name="twitter:card" content="summary_large_image">
        <script type="application/ld+json">{!! json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $summary,
            'image' => $cover ? url($cover) : null,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'author' => ['@type' => 'Person', 'name' => $post->author_name ?: 'AK JhamilMc Studios'],
            'publisher' => ['@type' => 'Organization', 'name' => 'AK JhamilMc Studios', 'logo' => ['@type' => 'ImageObject', 'url' => asset('icon.png')]],
            'mainEntityOfPage' => $url,
            'articleSection' => $post->categoryLabel(),
        ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endunless
@endpush

@section('content')
    <div x-data="photoViewer(@js([
        'photos' => $photos->map(fn ($p) => ['full' => $p->url(), 'w' => $p->width, 'h' => $p->height])->values(),
        'title' => $post->title,
    ]))" @keydown.window="key($event)">
    <div x-data="newsArticle(@js([
        'liked' => $liked,
        'likes' => $post->likes_count,
        'likeUrl' => route('news.like', $post->slug),
        'commentUrl' => route('news.comment', $post->slug),
        'url' => $url,
        'title' => $post->title,
        'summary' => $summary,
        'preview' => $preview,
    ]))">
        @if ($preview)
            <div class="fixed inset-x-0 bottom-0 z-[60] border-t border-warning/50 bg-background/95 px-4 py-3 backdrop-blur" role="status">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 text-sm">
                    <span class="inline-flex items-center gap-2"><x-lucide-eye class="size-4 text-warning" aria-hidden="true" />
                        <strong>Vista previa</strong> · {{ \App\Domain\News::STATUS_LABELS[$post->status()] }}@if ($post->status() === 'programada') para el {{ Ui::dateTime($post->published_at) }}@endif.
                        <span class="hidden text-muted sm:inline">Así la verán tus visitantes.</span>
                    </span>
                    <a href="{{ route('panel.news.edit', $post) }}" class="{{ Ui::button('primary', 'md') }}"><x-lucide-pencil class="size-4" aria-hidden="true" /> Seguir editando</a>
                </div>
            </div>
        @endif

        {{-- Portada --}}
        <header class="relative isolate overflow-hidden border-b border-border pt-32 pb-12 sm:pt-40 sm:pb-16">
            @if ($cover)
                <img src="{{ $cover }}" @if ($coverSet) srcset="{{ $coverSet }}" sizes="100vw" @endif alt="" fetchpriority="high" class="absolute inset-0 -z-20 size-full object-cover opacity-40">
                <div aria-hidden="true" class="absolute inset-0 -z-10 bg-gradient-to-t from-background via-background/75 to-background/30"></div>
            @else
                <div aria-hidden="true" class="absolute -top-40 left-1/2 -z-10 size-[36rem] -translate-x-1/2 glow-gold"></div>
            @endif
            <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
                <nav aria-label="Ruta" class="flex flex-wrap items-center gap-2 text-sm text-muted">
                    <a href="{{ route('news') }}" class="inline-flex items-center gap-1.5 hover:text-primary"><x-lucide-arrow-left class="size-4" aria-hidden="true" /> Actualidad</a>
                    <span aria-hidden="true">/</span>
                    <a href="{{ route('news', ['categoria' => $post->category]) }}" class="font-semibold uppercase tracking-[0.2em] text-primary hover:underline">{{ $post->categoryLabel() }}</a>
                </nav>
                <h1 class="mt-5 font-display text-4xl font-bold leading-[1.1] text-balance sm:text-5xl lg:text-6xl">{{ $post->title }}</h1>
                <div class="mt-6 flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-muted">
                    <span class="inline-flex items-center gap-2">
                        <span class="grid size-8 place-items-center rounded-full bg-primary/15 font-display font-bold text-primary" aria-hidden="true">{{ mb_substr($post->author_name ?: 'AK', 0, 1) }}</span>
                        <span class="text-text">{{ $post->author_name ?: 'AK JhamilMc Studios' }}</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5"><x-lucide-calendar class="size-4" aria-hidden="true" /><time datetime="{{ $post->published_at?->toDateString() }}">{{ $date }}</time></span>
                    <span class="inline-flex items-center gap-1.5"><x-lucide-clock class="size-4" aria-hidden="true" />{{ $post->readingMinutes() }} min de lectura</span>
                </div>
            </div>
        </header>

        <article class="mx-auto max-w-3xl px-4 pt-12 sm:px-6 lg:px-8">
            {{-- Entradilla --}}
            @if ($post->excerpt)
                <p class="font-display text-xl leading-relaxed text-text sm:text-2xl">{{ $post->excerpt }}</p>
            @endif

            {{-- Video (YouTube sin cookies o Vimeo sin rastreo) --}}
            @if ($video)
                <div class="mt-10 overflow-hidden rounded-[var(--radius-card)] border border-border bg-black">
                    <iframe src="{{ $video['embed'] }}" title="Video: {{ $post->title }}" loading="lazy" class="aspect-video w-full"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                </div>
            @endif

            {{-- Texto (ya limpio al guardarse: App\Support\RichText) --}}
            @if (trim((string) $post->body) !== '')
                <div class="prose-ak has-dropcap {{ $post->excerpt || $video ? 'mt-10' : '' }}">{!! $post->body !!}</div>
            @endif
        </article>

        {{-- Galería --}}
        @if ($photos->isNotEmpty())
            <section class="mx-auto max-w-5xl px-4 pt-14 sm:px-6 lg:px-8" aria-label="Galería de fotos">
                <h2 class="mb-5 inline-flex items-center gap-2 text-sm font-semibold uppercase tracking-[0.2em] text-primary"><x-lucide-images class="size-4" aria-hidden="true" /> Galería · {{ $photos->count() }} {{ $photos->count() === 1 ? 'foto' : 'fotos' }}</h2>
                <ul class="columns-1 gap-4 {{ $photos->count() <= 2 ? 'sm:columns-2' : 'sm:columns-2 lg:columns-3' }}">
                    @foreach ($photos as $i => $p)
                        <li class="mb-4 break-inside-avoid">
                            <button type="button" @click="show({{ $i }})" class="group block w-full overflow-hidden rounded-2xl border border-border bg-surface focus-visible:ring-2 focus-visible:ring-primary"
                                aria-label="Ver foto {{ $i + 1 }} de {{ $photos->count() }} en grande">
                                <img src="{{ $p->thumbUrl() }}" alt="{{ $post->title }} — foto {{ $i + 1 }}" width="{{ $p->width }}" height="{{ $p->height }}"
                                    loading="lazy" decoding="async" class="h-auto w-full transition-transform duration-700 group-hover:scale-[1.03]">
                            </button>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        {{-- Me gusta y compartir --}}
        <div class="mx-auto max-w-3xl px-4 pt-12 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center gap-3 border-y border-border py-5">
                <button type="button" @click="toggleLike()" :aria-pressed="liked.toString()" aria-pressed="{{ $liked ? 'true' : 'false' }}"
                    :class="liked ? 'border-primary bg-primary/15 text-primary' : 'border-border hover:border-primary/60'"
                    class="inline-flex items-center gap-2 rounded-full border px-5 py-2.5 text-sm font-semibold transition-colors {{ $liked ? 'border-primary bg-primary/15 text-primary' : 'border-border' }}">
                    <x-lucide-heart class="size-5 transition-transform duration-300" ::class="[liked ? 'fill-current' : '', pop ? 'scale-125' : '']" aria-hidden="true" />
                    <span x-text="liked ? 'Te gusta' : 'Me gusta'">{{ $liked ? 'Te gusta' : 'Me gusta' }}</span>
                    <span class="tabular-nums text-muted" x-text="likes">{{ $post->likes_count }}</span>
                </button>
                <span class="text-sm text-muted">Compartir:</span>
                <a href="https://wa.me/?text={{ $shareText }}" target="_blank" rel="noopener noreferrer" class="grid size-10 place-items-center rounded-full border border-border hover:border-[#25D366] hover:text-[#25D366]" aria-label="Compartir por WhatsApp"><x-lucide-message-circle class="size-5" aria-hidden="true" /></a>
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($url) }}" target="_blank" rel="noopener noreferrer" class="grid size-10 place-items-center rounded-full border border-border hover:border-primary hover:text-primary" aria-label="Compartir en Facebook"><x-lucide-facebook class="size-5" aria-hidden="true" /></a>
                <button type="button" @click="copyLink()" class="grid size-10 place-items-center rounded-full border border-border hover:border-primary hover:text-primary" :aria-label="copied ? 'Enlace copiado' : 'Copiar enlace'" aria-label="Copiar enlace">
                    <x-lucide-link class="size-5" x-show="!copied" aria-hidden="true" />
                    <x-lucide-check class="size-5 text-success" x-show="copied" x-cloak aria-hidden="true" />
                </button>
                <button type="button" @click="share()" class="grid size-10 place-items-center rounded-full border border-border hover:border-primary hover:text-primary sm:hidden" aria-label="Más opciones para compartir"><x-lucide-share-2 class="size-5" aria-hidden="true" /></button>
                <span x-show="copied" x-cloak x-transition class="text-sm text-success" role="status">¡Enlace copiado!</span>
            </div>
        </div>

        {{-- Invitación a reservar --}}
        <section class="mx-auto max-w-3xl px-4 pt-12 sm:px-6 lg:px-8">
            <div class="flex flex-col items-start justify-between gap-6 rounded-[var(--radius-card)] border border-primary/30 bg-gradient-to-br from-primary/10 to-transparent p-7 sm:flex-row sm:items-center sm:p-8">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-primary">{{ $service ? $service->name : '¿Te imaginas la tuya?' }}</p>
                    <h2 class="mt-2 font-display text-2xl font-bold sm:text-3xl">{{ $service ? 'Vive tu propia sesión' : 'Contemos tu historia' }}</h2>
                    <p class="mt-1 text-muted">Separa tu fecha o pide una propuesta a tu medida.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <x-web.button :href="'/reservar-sesion'.($service ? '?servicio='.$service->id : '')"><x-lucide-calendar-check class="size-4" aria-hidden="true" /> Reservar</x-web.button>
                    <x-web.button :href="'/cotizar'.($service ? '?categoria='.$service->id : '')" variant="outline">Cotizar</x-web.button>
                </div>
            </div>
        </section>

        {{-- Comentarios --}}
        <section id="comentarios" class="mx-auto max-w-3xl scroll-mt-24 px-4 pt-16 sm:px-6 lg:px-8" aria-labelledby="comentarios-titulo">
            <h2 id="comentarios-titulo" class="font-display text-2xl font-bold">Comentarios @if ($comments->isNotEmpty())<span class="text-muted">· {{ $comments->count() }}</span>@endif</h2>

            @if ($comments->isNotEmpty())
                <ol class="mt-6 space-y-5">
                    @foreach ($comments as $c)
                        <li class="flex gap-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-elevated font-display font-bold text-primary" aria-hidden="true">{{ mb_strtoupper(mb_substr($c->name, 0, 1)) }}</span>
                            <div class="min-w-0 flex-1 rounded-2xl rounded-tl-sm border border-border bg-surface px-5 py-4">
                                <p class="flex flex-wrap items-baseline gap-x-2 text-sm">
                                    <strong>{{ $c->name }}</strong>
                                    <time datetime="{{ $c->created_at->toIso8601String() }}" class="text-xs text-muted">{{ Ui::dateTime($c->created_at, false) }}</time>
                                </p>
                                <p class="mt-1.5 whitespace-pre-line break-words text-text/90">{{ $c->body }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @endif

            @if ($post->allow_comments)
                <div class="mt-8 rounded-[var(--radius-card)] border border-border bg-surface p-6 sm:p-7">
                    <template x-if="notice">
                        <div class="flex items-start gap-3" role="status">
                            <x-lucide-circle-check class="size-6 shrink-0 text-success" aria-hidden="true" />
                            <div>
                                <p class="font-semibold" x-text="notice"></p>
                                <button type="button" @click="notice = null" class="mt-2 text-sm text-primary hover:underline">Escribir otro comentario</button>
                            </div>
                        </div>
                    </template>
                    <form x-show="!notice" @submit.prevent="submitComment($el)" novalidate>
                        <h3 class="font-semibold">{{ $comments->isEmpty() ? 'Sé la primera persona en comentar' : 'Deja tu comentario' }}</h3>
                        <div class="mt-4 grid gap-4">
                            <div>
                                <label for="comment-name" class="mb-1.5 block text-sm font-medium">Tu nombre</label>
                                <input id="comment-name" x-model="name" maxlength="80" autocomplete="name" class="w-full rounded-xl border border-border bg-background px-4 py-3 focus:border-primary focus:outline-none sm:max-w-sm"
                                    :aria-invalid="!!errors.name" aria-describedby="comment-name-error">
                                <p id="comment-name-error" x-cloak x-show="errors.name" x-text="errors.name" class="mt-1.5 text-sm text-danger"></p>
                            </div>
                            <div>
                                <label for="comment-body" class="mb-1.5 block text-sm font-medium">Comentario</label>
                                <textarea id="comment-body" x-model="body" rows="4" maxlength="1000" class="w-full rounded-xl border border-border bg-background px-4 py-3 focus:border-primary focus:outline-none"
                                    :aria-invalid="!!errors.body" aria-describedby="comment-body-error comment-body-count"></textarea>
                                <div class="mt-1.5 flex justify-between gap-3 text-sm">
                                    <p id="comment-body-error" x-cloak x-show="errors.body" x-text="errors.body" class="text-danger"></p>
                                    <p id="comment-body-count" class="ml-auto text-xs text-muted" x-text="`${body.length} / 1000`"></p>
                                </div>
                            </div>
                            {{-- Campo trampa antispam --}}
                            <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                        </div>
                        <p x-cloak x-show="failed" x-text="failed" class="mt-3 text-sm text-danger" role="alert"></p>
                        <div class="mt-5 flex flex-wrap items-center gap-4">
                            <button type="submit" :disabled="pending" class="{{ Ui::button('primary', 'md') }}">
                                <x-web.aperture-spinner x-show="pending" x-cloak class="size-4" />
                                <x-lucide-send class="size-4" x-show="!pending" aria-hidden="true" /> Enviar comentario
                            </button>
                            <p class="text-xs text-muted">Se publica después de que el estudio lo revise. No compartas teléfonos ni datos personales.</p>
                        </div>
                    </form>
                </div>
            @elseif ($comments->isEmpty())
                <p class="mt-4 text-sm text-muted">Los comentarios están cerrados en esta publicación.</p>
            @endif
        </section>

        {{-- Sigue leyendo --}}
        @if ($related->isNotEmpty())
            <section class="mx-auto max-w-7xl px-4 py-20 sm:px-6 lg:px-8">
                <div class="mb-8 flex items-end justify-between gap-4">
                    <h2 class="font-display text-3xl font-bold">Sigue leyendo</h2>
                    <a href="{{ route('news') }}" class="inline-flex items-center gap-1 text-sm text-primary hover:underline">Ver todo <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
                </div>
                <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($related as $r)
                        <li><x-web.news-card :post="$r" /></li>
                    @endforeach
                </ul>
            </section>
        @else
            <div class="pb-20"></div>
        @endif

        <x-web.photo-viewer />
    </div>
    </div>
@endsection
