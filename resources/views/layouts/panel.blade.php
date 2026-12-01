{{--
    Estructura del panel (SPEC cap. 22.2 y 36):
    - escritorio: menú lateral fijo a la izquierda;
    - celular y tablet: barra superior con botón que abre el menú como panel lateral.
    Variables: $title (pestaña del navegador). Contenido en @section('content').
    Traslado de AdminShell.tsx.
--}}
@php
    $user = auth()->user();
    // El contador del menú no debe tumbar el panel si algo falla al calcularlo.
    try {
        $reminderCount = app(\App\Services\ReminderService::class)->count();
        $commentCount = app(\App\Services\NewsService::class)->pendingCount();
    } catch (\Throwable) {
        $reminderCount = $reminderCount ?? 0;
        $commentCount = 0;
    }
    // Actualidad muestra cuántos comentarios esperan revisión.
    $nav = \App\Support\PanelNav::for($user, ['panel.reminders' => $reminderCount, 'panel.news' => $commentCount]);
    $logo = asset('images/brand/logo-horizontal-blanco-480.webp');
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B0B0C">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ isset($title) ? $title.' · ' : '' }}Panel AK Studios</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-dvh" x-data="{ menu: false }" @keydown.escape.window="menu = false">
    @php
        // Menú y cuenta: se usan en el lateral de escritorio y en el desplegable del celular.
        $navHtml = view('panel.partials.nav', ['nav' => $nav, 'user' => $user])->render();
    @endphp
    <div class="min-h-dvh lg:grid lg:grid-cols-[260px_1fr]">
        {{-- Menú lateral: escritorio --}}
        <aside class="sticky top-0 hidden h-dvh flex-col gap-8 border-r border-border bg-surface/60 p-5 lg:flex">
            <a href="{{ route('panel.home') }}" aria-label="Resumen"><img src="{{ $logo }}" alt="AK JhamilMc Studios" class="h-10 w-auto"></a>
            {!! $navHtml !!}
        </aside>

        {{-- Barra superior: celular y tablet --}}
        <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-border bg-background/90 px-4 backdrop-blur lg:hidden">
            <a href="{{ route('panel.home') }}" aria-label="Resumen"><img src="{{ $logo }}" alt="AK JhamilMc Studios" class="h-9 w-auto"></a>
            <button type="button" @click="menu = true" class="rounded-xl p-2 hover:bg-elevated" aria-label="Abrir menú" :aria-expanded="menu" aria-controls="menu-panel">
                <x-lucide-menu class="size-6" aria-hidden="true" />
            </button>
        </header>

        {{-- Menú desplegable: celular y tablet --}}
        <div x-cloak x-show="menu" class="fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true" aria-label="Menú">
            <button type="button" class="absolute inset-0 bg-black/60" aria-label="Cerrar menú" @click="menu = false"></button>
            <div id="menu-panel" class="absolute inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col gap-8 border-r border-border bg-surface p-5">
                <div class="flex items-center justify-between">
                    <img src="{{ $logo }}" alt="AK JhamilMc Studios" class="h-9 w-auto">
                    <button type="button" @click="menu = false" class="rounded-xl p-2 hover:bg-elevated" aria-label="Cerrar menú">
                        <x-lucide-x class="size-5" aria-hidden="true" />
                    </button>
                </div>
                {!! $navHtml !!}
            </div>
        </div>

        <main id="contenido" class="min-w-0 px-4 py-6 sm:px-6 lg:px-10 lg:py-10">
            <x-panel.flash />
            @yield('content')
        </main>
    </div>
</body>
</html>
