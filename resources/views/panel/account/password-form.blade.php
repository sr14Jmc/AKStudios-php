{{--
    Formulario para cambiar la propia contraseña: la actual y la nueva dos veces.
    $temporary: primer ingreso con la contraseña que dio un administrador.
--}}
@php $temporary = $temporary ?? false; @endphp
<form method="POST" action="{{ route('panel.account.password') }}" novalidate class="space-y-4">
    @csrf
    @method('PUT')
    <x-panel.field :label="$temporary ? 'Contraseña temporal que te dieron' : 'Contraseña actual'" name="currentPassword" type="password" autocomplete="current-password" />
    <x-panel.field :label="$temporary ? 'Tu contraseña' : 'Contraseña nueva'" name="newPassword" type="password" autocomplete="new-password"
        :hint="'Al menos '.config('ak.min_password').' caracteres. Una frase corta es fácil de recordar y difícil de adivinar.'" />
    <x-panel.field :label="$temporary ? 'Repite tu contraseña' : 'Repite la contraseña nueva'" name="confirm" type="password" autocomplete="new-password" />
    <button type="submit" class="{{ \App\Support\Ui::panelButton() }}">
        <x-lucide-key-round class="size-4" aria-hidden="true" /> {{ $temporary ? 'Guardar y entrar' : 'Cambiar contraseña' }}
    </button>
</form>
