{{--
    Mi Espacio AK — acceso: código de reserva + WhatsApp registrado (completo
    o últimos 4 dígitos). Textos del portal de la Suite V4.8 del WordPress.
--}}
@extends('layouts.web', ['title' => 'Mi Espacio AK', 'noindex' => true])
@use('App\Support\Ui')

@section('content')
    @php $input = Ui::INPUT; @endphp
    <section class="grain relative overflow-hidden px-4 pb-20 pt-32 sm:px-6 lg:px-8">
        <div aria-hidden="true" class="absolute left-1/4 top-1/3 -z-10 size-[34rem] -translate-x-1/2 rounded-full bg-primary/10 blur-[120px]"></div>
        <div class="mx-auto grid max-w-6xl items-center gap-12 lg:grid-cols-[1.1fr_1fr]">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.25em] text-primary">Mi Espacio AK Studios</p>
                <h1 class="mt-4 font-display text-4xl font-bold leading-tight sm:text-6xl">Todo tu proceso, <em class="text-primary">en un solo lugar.</em></h1>
                <p class="mt-5 max-w-xl text-lg text-muted">Consulta tu reserva, pagos, avance de edición, galería y entrega final desde un espacio privado.</p>
                <ul class="mt-8 flex flex-wrap gap-2 text-sm">
                    @foreach (['calendar-check' => 'Reserva', 'wallet' => 'Pagos', 'images' => 'Galería', 'download' => 'Entrega'] as $icon => $label)
                        <li class="inline-flex items-center gap-2 rounded-full border border-border bg-surface/70 px-4 py-2">
                            <x-dynamic-component :component="'lucide-'.$icon" class="size-4 text-primary" aria-hidden="true" /> {{ $label }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <form method="POST" action="{{ route('portal.login') }}" novalidate x-data="{ sending: false }" @submit="sending = true"
                class="rounded-[var(--radius-card)] border border-border bg-surface p-7 shadow-2xl shadow-black/40 sm:p-9">
                @csrf
                <span class="grid size-12 place-items-center rounded-2xl bg-primary/15 text-primary"><x-lucide-lock-keyhole class="size-6" aria-hidden="true" /></span>
                <p class="mt-5 text-xs font-semibold uppercase tracking-[0.25em] text-primary">Acceso privado</p>
                <h2 class="mt-2 font-display text-3xl font-bold">Ingresa a tu espacio privado</h2>
                <p class="mt-2 text-sm text-muted">Utiliza el código de tu reserva y el WhatsApp registrado. También puedes escribir solamente los últimos cuatro dígitos.</p>

                @if (session('error'))
                    <p class="mt-5 rounded-xl border border-danger/40 bg-danger/10 p-3 text-sm" role="alert">{{ session('error') }}</p>
                @elseif (session('success'))
                    <p class="mt-5 rounded-xl border border-success/40 bg-success/10 p-3 text-sm" role="status">{{ session('success') }}</p>
                @endif

                <div class="mt-6 space-y-4">
                    <div>
                        <label for="portal-code" class="mb-2 block text-sm font-medium">Código de reserva</label>
                        <input id="portal-code" name="code" value="{{ old('code') }}" required autocomplete="off" autocapitalize="characters"
                            placeholder="AK-261130-001" class="{{ $input }} font-mono uppercase" @error('code') aria-invalid="true" @enderror>
                        @error('code')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="portal-phone" class="mb-2 block text-sm font-medium">WhatsApp o últimos 4 dígitos</label>
                        <input id="portal-phone" name="phone" type="tel" required inputmode="numeric" autocomplete="tel"
                            placeholder="9385" class="{{ $input }}" @error('phone') aria-invalid="true" @enderror>
                        @error('phone')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@enderror
                    </div>
                </div>
                <button type="submit" :disabled="sending" class="{{ Ui::button('primary', 'lg', 'mt-6 w-full') }}">
                    <x-web.aperture-spinner x-show="sending" x-cloak class="size-5" />
                    <x-lucide-arrow-right x-show="!sending" class="size-5" aria-hidden="true" />
                    <span x-text="sending ? 'Abriendo…' : 'Abrir mi espacio'">Abrir mi espacio</span>
                </button>
                <p class="mt-4 text-center text-xs text-muted">La información es privada y esta página no aparece en buscadores.</p>
                <a href="{{ \App\Domain\Contact::whatsappUrl(app(\App\Services\WebContentService::class)->mainWhatsapp(), 'Hola, necesito ayuda para ingresar a mi espacio privado de AK JhamilMc Studios.') }}"
                    target="_blank" rel="noopener noreferrer" class="mt-4 flex items-center justify-center gap-2 text-sm font-semibold text-primary hover:underline">
                    <x-lucide-message-circle class="size-4" aria-hidden="true" /> Solicitar ayuda por WhatsApp
                </a>
            </form>
        </div>
    </section>
@endsection
