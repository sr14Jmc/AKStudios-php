{{-- Contacto (/contacto): canales oficiales, editables en el panel → "Datos y redes". --}}
@extends('layouts.web')

@section('content')
    @php
        $site = app(\App\Services\WebContentService::class)->site();
        $card = 'rounded-[var(--radius-card)] border border-border bg-surface p-7';
    @endphp
    <x-web.page-header :eyebrow="$texts['eyebrow']" :title="$texts['title']" :description="$texts['description']" />
    <section class="mx-auto grid max-w-7xl gap-6 px-4 py-20 sm:px-6 md:grid-cols-2 lg:grid-cols-4 lg:px-8">
        @foreach ($site['phones'] as $phone)
            <article class="{{ $card }}">
                <x-lucide-message-circle class="size-7 text-primary" aria-hidden="true" />
                <h2 class="mt-4 text-sm uppercase tracking-[0.2em] text-muted">{{ $phone['label'] }}</h2>
                <p class="mt-1 font-display text-2xl font-bold">{{ $phone['display'] }}</p>
                <x-web.button :href="\App\Domain\Contact::whatsappUrl($phone['e164'], 'Hola AK Studios, quisiera información.')" external variant="outline" class="mt-6">Escribir por WhatsApp</x-web.button>
            </article>
        @endforeach
        <article class="{{ $card }}">
            <x-lucide-mail class="size-7 text-primary" aria-hidden="true" />
            <h2 class="mt-4 text-sm uppercase tracking-[0.2em] text-muted">Correo</h2>
            <a href="mailto:{{ $site['email'] }}" class="mt-1 block font-display text-xl font-bold break-all hover:text-primary">{{ $site['email'] }}</a>
        </article>
        <article class="{{ $card }}">
            <x-lucide-map-pin class="size-7 text-primary" aria-hidden="true" />
            <h2 class="mt-4 text-sm uppercase tracking-[0.2em] text-muted">Ubicación</h2>
            <p class="mt-1 font-display text-2xl font-bold">{{ $site['city'] }}</p>
            <p class="mt-2 text-sm text-muted">Sesiones y coberturas en Cajamarca. Consúltanos por otros lugares.</p>
        </article>
    </section>
@endsection
