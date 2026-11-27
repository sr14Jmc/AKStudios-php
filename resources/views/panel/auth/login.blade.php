{{-- Ingresar al panel (solo el equipo del estudio). --}}
@extends('layouts.panel-auth', ['title' => 'Ingresar', 'subtitle' => 'Acceso exclusivo del equipo.'])

@section('content')
    <form method="POST" action="{{ route('panel.login.attempt') }}" class="space-y-5" novalidate x-data="{ sending: false }" @submit="sending = true">
        @csrf
        <x-panel.flash />
        <x-panel.field label="Correo" name="email" type="email" autocomplete="username" required autofocus />
        <x-panel.field label="Contraseña" name="password" type="password" autocomplete="current-password" required />
        <button type="submit" :disabled="sending" class="{{ \App\Support\Ui::panelButton('primary', 'w-full py-3') }}">
            <x-lucide-log-in class="size-4" aria-hidden="true" /> <span x-text="sending ? 'Ingresando…' : 'Ingresar'">Ingresar</span>
        </button>
    </form>
@endsection

@section('footer')
    ¿Eres parte del equipo y no tienes cuenta?
    <a href="{{ route('panel.register') }}" class="whitespace-nowrap font-medium text-primary hover:underline">Solicitar acceso</a>
@endsection
