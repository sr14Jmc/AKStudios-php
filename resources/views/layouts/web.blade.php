{{--
    Plantilla de la web pública: metadatos para buscadores y al compartir,
    cabecera fija (opaca al hacer scroll; menú a pantalla completa en el
    celular), pie con datos del estudio y botón flotante de WhatsApp.
    Variables: $title, $description y $ogImage (imagen al compartir) opcionales, $noindex y $raiseWhatsapp (sube el botón de WhatsApp sobre una barra fija inferior).
--}}
@php
    $content = app(\App\Services\WebContentService::class);
    $site = $content->site();
    $nav = [
        ['/servicios', 'Servicios'],
        ['/portafolio', 'Portafolio'],
        ['/actualidad', 'Actualidad'],
        ['/nuestra-historia', 'Nuestra historia'],
        ['/paquetes', 'Paquetes'],
        ['/contacto', 'Contacto'],
    ];
    $pageTitle = isset($title) ? "{$title} · AK Studios" : "{$site['name']} — {$site['tagline']}";
    $pageDescription = $description ?? $site['description'];
    $wa = fn (string $message, ?string $phone = null) => \App\Domain\Contact::whatsappUrl($phone ?? $content->mainWhatsapp(), $message);
    $socialLabels = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'youtube' => 'YouTube'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B0B0C">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="es_PE">
    <meta property="og:site_name" content="{{ $site['name'] }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:image" content="{{ isset($ogImage) && $ogImage ? url(\App\Support\Img::social($ogImage)) : asset('images/brand/opengraph.png') }}">
    @isset($noindex)
        <meta name="robots" content="noindex, nofollow">
    @endisset
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('icon-192.png') }}" type="image/png" sizes="192x192">
    <link rel="apple-touch-icon" href="{{ asset('apple-icon.png') }}">
    @foreach (\App\Support\Fonts::preloads() as $font)
        <link rel="preload" href="{{ $font }}" as="font" type="font/woff2" crossorigin>
    @endforeach
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-dvh">
    <a href="#contenido" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] focus:rounded focus:bg-primary focus:px-3 focus:py-2 focus:text-on-primary">Saltar al contenido</a>

    <header x-data="{ open: false, scrolled: false }" x-init="scrolled = window.scrollY > 24" @scroll.window="scrolled = window.scrollY > 24"
        x-effect="document.body.style.overflow = open ? 'hidden' : ''"
        :class="scrolled || open ? 'border-b border-border bg-background/95 lg:bg-background/85 lg:backdrop-blur-xl' : 'bg-transparent'"
        class="fixed inset-x-0 top-0 z-50 transition-all duration-300">
        <div class="mx-auto flex h-20 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a href="/" aria-label="Inicio — AK JhamilMc Studios">
                <img src="{{ asset('images/brand/logo-horizontal-blanco-480.webp') }}" alt="AK JhamilMc Studios — Fotografía que cuenta historias" width="480" height="129" class="h-11 w-auto sm:h-13 lg:h-12 xl:h-14">
            </a>
            {{-- Entre 1024 y 1279 px el menú es más compacto ("Historia") para que todo entre en una línea. --}}
            <nav aria-label="Principal" class="hidden items-center gap-5 lg:flex xl:gap-8">
                @foreach ($nav as [$href, $label])
                    <a href="{{ $href }}" class="whitespace-nowrap text-sm transition-colors hover:text-primary {{ request()->is(ltrim($href, '/').'*') ? 'text-primary' : 'text-text/80' }}">@if ($label === 'Nuestra historia')<span class="xl:hidden">Historia</span><span class="hidden xl:inline">{{ $label }}</span>@else{{ $label }}@endif</a>
                @endforeach
                <div class="flex items-center gap-2">
                    <x-web.button href="/cotizar" variant="outline">Cotizar</x-web.button>
                    <x-web.button href="/reservar-sesion"><x-lucide-calendar-check class="size-4" aria-hidden="true" /> Reservar</x-web.button>
                </div>
            </nav>
            {{-- En celular y tablet: acceso directo a reservar junto al menú. --}}
            <a href="/reservar-sesion" aria-label="Reservar sesión"
                class="mr-2 ml-auto inline-flex items-center gap-1.5 rounded-full bg-primary px-3 py-2 text-sm font-semibold text-on-primary shadow-[0_8px_24px_-8px_rgba(229,174,47,.6)] min-[360px]:px-3.5 lg:hidden">
                <x-lucide-calendar-check class="size-4" aria-hidden="true" />
                <span class="hidden min-[360px]:inline">Reservar</span>
            </a>
            <button type="button" class="rounded-full p-2 lg:hidden" @click="open = !open" :aria-label="open ? 'Cerrar menú' : 'Abrir menú'" :aria-expanded="open" aria-controls="menu-movil">
                <x-lucide-menu class="size-6" x-show="!open" />
                <x-lucide-x class="size-6" x-show="open" x-cloak />
            </button>
        </div>
        <nav id="menu-movil" aria-label="Móvil" x-show="open" x-cloak class="h-[calc(100dvh-5rem)] overflow-y-auto px-6 pb-10 lg:hidden">
            <ul class="flex flex-col gap-1 pt-4">
                @foreach ($nav as [$href, $label])
                    <li><a href="{{ $href }}" class="block border-b border-border py-4 font-display text-2xl">{{ $label }}</a></li>
                @endforeach
            </ul>
            <div class="mt-8 flex flex-col gap-3">
                <x-web.button href="/cotizar" size="lg">Cotizar mi evento</x-web.button>
                <x-web.button href="/reservar-sesion" size="lg" variant="outline">Reservar sesión</x-web.button>
            </div>
        </nav>
    </header>

    <main id="contenido">
        @yield('content')
    </main>

    <footer class="border-t border-border bg-surface/40">
        <div class="mx-auto grid max-w-7xl gap-12 px-4 py-16 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:px-8">
            <div class="lg:col-span-2">
                <img src="{{ asset('images/brand/logo-horizontal-blanco-480.webp') }}" alt="AK JhamilMc Studios — Fotografía que cuenta historias" width="480" height="129" loading="lazy" class="h-14 w-auto sm:h-16">
                <p class="mt-6 max-w-sm text-sm text-muted">{{ $site['description'] }}</p>
            </div>
            <div>
                <h2 class="mb-4 text-xs font-semibold uppercase tracking-[0.2em] text-primary">Explora</h2>
                <ul class="space-y-2 text-sm">
                    @foreach ([...$nav, ['/cotizar', 'Cotizar'], ['/reservar-sesion', 'Reservar sesión'], ['/mi-espacio-ak', 'Mi Espacio AK']] as [$href, $label])
                        <li><a href="{{ $href }}" class="text-text/80 hover:text-primary">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <h2 class="mb-4 text-xs font-semibold uppercase tracking-[0.2em] text-primary">Contacto</h2>
                <ul class="space-y-3 text-sm">
                    @foreach ($site['phones'] as $phone)
                        <li>
                            <a href="{{ $wa('Hola, quisiera información sobre sus servicios.', $phone['e164']) }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2 text-text/80 hover:text-primary">
                                <x-lucide-message-circle class="size-4 text-primary" aria-hidden="true" />
                                <span><span class="text-muted">{{ $phone['label'] }}: </span>{{ $phone['display'] }}</span>
                            </a>
                        </li>
                    @endforeach
                    @if ($site['email'])
                        <li><a href="mailto:{{ $site['email'] }}" class="flex items-center gap-2 text-text/80 hover:text-primary"><x-lucide-mail class="size-4 text-primary" aria-hidden="true" />{{ $site['email'] }}</a></li>
                    @endif
                    @if ($site['city'])
                        <li class="flex items-center gap-2 text-text/80"><x-lucide-map-pin class="size-4 text-primary" aria-hidden="true" />{{ $site['city'] }}</li>
                    @endif
                </ul>
                @php $socials = array_filter($site['socials']); @endphp
                @if ($socials)
                    <ul class="mt-6 flex flex-wrap gap-2">
                        @foreach ($socials as $key => $url)
                            <li><a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="rounded-full border border-border px-3 py-1 text-xs text-text/80 hover:border-primary hover:text-primary">{{ $socialLabels[$key] ?? $key }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
        <div class="border-t border-border px-4 pt-6 pb-24 text-center text-xs text-muted sm:pb-6">
            © {{ date('Y') }} {{ $site['name'] }}. Todos los derechos reservados.
        </div>
    </footer>

    <a href="{{ $wa('Hola AK Studios, quisiera información para mi evento.') }}" target="_blank" rel="noopener noreferrer" aria-label="Escríbenos por WhatsApp"
        class="fixed right-4 {{ ($raiseWhatsapp ?? false) ? 'bottom-28' : 'bottom-[max(1rem,env(safe-area-inset-bottom))]' }} z-40 grid size-14 place-items-center rounded-full bg-[#25D366] text-white shadow-lg shadow-black/40 transition-transform hover:scale-105">
        <x-lucide-message-circle class="size-7" aria-hidden="true" />
    </a>
</body>
</html>
