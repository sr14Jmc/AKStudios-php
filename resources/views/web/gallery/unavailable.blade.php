{{-- Galería en borrador o cerrada: el cliente no puede verla. --}}
@extends('layouts.web', ['title' => 'Galería privada', 'noindex' => true])

@section('content')
    <section class="mx-auto flex min-h-[70dvh] max-w-lg flex-col items-center justify-center px-4 pt-28 text-center">
        <x-web.aperture-logo eager sizes="8rem" class="w-32 opacity-60" />
        <h1 class="mt-8 font-display text-3xl font-bold">Galería no disponible</h1>
        <p class="mt-3 text-muted">Esta galería no está disponible en este momento. Si crees que es un error, escríbenos por WhatsApp.</p>
    </section>
@endsection
