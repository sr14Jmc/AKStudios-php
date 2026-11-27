{{-- Mi cuenta: datos de ingreso y cambio de contraseña. Todo el equipo. --}}
@extends('layouts.panel', ['title' => 'Mi cuenta'])

@section('content')
    <x-panel.page-title title="Mi cuenta" description="Tus datos de ingreso al panel." />
    <div class="grid max-w-3xl gap-6">
        <section class="rounded-2xl border border-border bg-surface p-5">
            <h2 class="font-semibold">Datos</h2>
            <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-xs text-muted">Nombre</dt>
                    <dd class="mt-0.5 font-medium">{{ $user->name }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-xs text-muted">Correo de ingreso</dt>
                    <dd class="mt-0.5 truncate font-medium">{{ $user->email }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-muted">Rol</dt>
                    <dd class="mt-0.5 font-medium">{{ \App\Services\TeamService::ROLES[$user->role]['label'] }}</dd>
                </div>
            </dl>
        </section>
        <section class="rounded-2xl border border-border bg-surface p-5">
            <h2 class="font-semibold">Cambiar contraseña</h2>
            <p class="mt-0.5 text-xs text-muted">Se cerrarán tus sesiones abiertas en otros equipos; esta sigue activa.</p>
            <div class="mt-4 max-w-md">
                @include('panel.account.password-form')
            </div>
        </section>
    </div>
@endsection
