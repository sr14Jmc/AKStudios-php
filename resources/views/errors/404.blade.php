{{-- Página 404 con la marca (el diafragma dispara al cargar), en lugar de un error genérico. --}}
@extends('layouts.web', ['title' => 'Página no encontrada', 'noindex' => true])

@section('content')
    <section class="flex min-h-[80dvh] flex-col items-center justify-center px-4 pt-24 text-center">
        <x-web.aperture-logo eager sizes="10rem" class="w-40 opacity-60" />
        <h1 class="mt-8 font-display text-4xl font-bold">Esta foto no salió</h1>
        <p class="mt-3 text-muted">La página que buscas no existe o cambió de lugar.</p>
        <x-web.button href="/" class="mt-8">Volver al inicio</x-web.button>
    </section>
@endsection
