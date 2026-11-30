{{-- Clave de la galería privada (6 números). Al acertar se abren las fotos. Traslado de PinGate.tsx. --}}
@extends('layouts.web', ['title' => 'Galería privada', 'noindex' => true])

@section('content')
    <section class="grain relative flex min-h-[80dvh] items-center justify-center px-4 pb-16 pt-28">
        <div aria-hidden="true" class="absolute left-1/2 top-1/3 -z-10 size-[30rem] -translate-x-1/2 rounded-full bg-primary/10 blur-[120px]"></div>
        <form method="POST" action="{{ route('gallery.unlock', $token) }}" class="w-full max-w-sm rounded-[var(--radius-card)] border border-border bg-surface p-8 text-center shadow-2xl shadow-black/40"
            x-data="{ sending: false }" @submit="sending = true">
            @csrf
            <x-lucide-lock-keyhole class="mx-auto size-10 text-primary" aria-hidden="true" />
            <h1 class="mt-4 font-display text-3xl font-bold">Tu galería privada</h1>
            <p class="mt-2 text-sm text-muted">Escribe la clave de 6 números que te enviamos por WhatsApp.</p>
            <label for="pin" class="sr-only">Clave</label>
            <input id="pin" name="pin" inputmode="numeric" autocomplete="one-time-code" maxlength="7" autofocus
                @if (session('error')) aria-invalid="true" aria-describedby="pin-error" @endif
                class="mt-6 w-full rounded-xl border border-border bg-background px-4 py-3 text-center font-mono text-3xl tracking-[0.5em] focus:border-primary focus:outline-none">
            @if (session('error'))
                <p id="pin-error" class="mt-3 text-sm text-danger" role="alert">{{ session('error') }}</p>
            @endif
            <button type="submit" :disabled="sending" class="{{ \App\Support\Ui::button('primary', 'lg', 'mt-6 w-full') }}">
                <x-web.aperture-spinner x-show="sending" x-cloak class="size-5" />
                <span x-text="sending ? 'Abriendo…' : 'Ver mis fotos'">Ver mis fotos</span>
            </button>
        </form>
    </section>
@endsection
