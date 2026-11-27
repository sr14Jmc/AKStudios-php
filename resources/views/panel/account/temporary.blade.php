{{-- "Crea tu contraseña": se muestra en lugar de cualquier pantalla mientras la persona use una contraseña temporal. --}}
@extends('layouts.panel', ['title' => 'Crea tu contraseña'])

@section('content')
    <x-panel.page-title title="Crea tu contraseña"
        :description="'Hola '.explode(' ', $user->name)[0].'. Entraste con una contraseña temporal: elige la tuya para seguir.'" />
    <section class="max-w-md rounded-2xl border border-border bg-surface p-5">
        @include('panel.account.password-form', ['temporary' => true])
    </section>
@endsection
