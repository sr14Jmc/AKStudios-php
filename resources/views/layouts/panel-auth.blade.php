{{--
    Marco de las pantallas de acceso al panel ("Ingresar" y "Solicitar acceso"):
    logo, título, tarjeta con el formulario y enlace inferior.
    Variables: $title, $subtitle; secciones "content" y "footer".
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B0B0C">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Panel AK Studios</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh">
    <main class="grid min-h-dvh place-items-center px-4 py-10">
        <div class="w-full max-w-sm">
            <div class="mb-8 text-center">
                <img src="{{ asset('images/brand/isotipo-blanco-800.webp') }}" alt="AK JhamilMc Studios" class="mx-auto h-20 w-auto">
                <h1 class="mt-6 font-display text-3xl font-bold">Panel AK Studios</h1>
                <p class="mt-2 text-sm text-muted">{{ $subtitle }}</p>
            </div>
            <div class="rounded-2xl border border-border bg-surface p-6">
                @yield('content')
            </div>
            <p class="mt-6 text-center text-sm text-muted">@yield('footer')</p>
        </div>
    </main>
</body>
</html>
