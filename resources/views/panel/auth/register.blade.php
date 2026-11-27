{{--
    "Solicitar acceso" para nuevas personas del equipo. La cuenta queda
    pendiente: no entra al panel hasta que el titular la aprueba en Equipo.
--}}
@extends('layouts.panel-auth', ['title' => 'Solicitar acceso', 'subtitle' => 'Solicita tu cuenta. El titular del estudio la aprobará.'])

@section('content')
    @if (session('registered'))
        <div class="space-y-5 text-center" role="status">
            <x-lucide-clock class="mx-auto size-10 text-primary" aria-hidden="true" />
            <div>
                <p class="font-medium">Solicitud enviada</p>
                <p class="mt-2 text-sm text-muted">El titular del estudio debe aprobar tu cuenta. Cuando lo haga, podrás ingresar con tu correo y contraseña.</p>
            </div>
            <a href="{{ route('panel.login') }}" class="{{ \App\Support\Ui::panelButton('outline', 'w-full py-3') }}">Volver a ingresar</a>
        </div>
    @else
        <form method="POST" action="{{ route('panel.register.store') }}" class="space-y-5" novalidate>
            @csrf
            <x-panel.flash />
            <x-panel.field label="Nombre" name="name" autocomplete="name" required />
            <x-panel.field label="Correo" name="email" type="email" autocomplete="email" required />
            <x-panel.field label="Contraseña" name="password" type="password" autocomplete="new-password" required :hint="'Al menos '.config('ak.min_password').' caracteres.'" />
            <x-panel.field label="Repite la contraseña" name="confirm" type="password" autocomplete="new-password" required />
            {{-- Campo trampa: invisible para personas; los robots suelen llenarlo. --}}
            <input name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="hidden">
            <button type="submit" class="{{ \App\Support\Ui::panelButton('primary', 'w-full py-3') }}">
                <x-lucide-user-plus class="size-4" aria-hidden="true" /> Solicitar acceso
            </button>
        </form>
    @endif
@endsection

@section('footer')
    ¿Ya tienes cuenta? <a href="{{ route('panel.login') }}" class="font-medium text-primary hover:underline">Ingresar</a>
@endsection
