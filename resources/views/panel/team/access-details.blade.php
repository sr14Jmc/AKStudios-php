{{--
    Datos de ingreso de una cuenta nueva o restablecida (correo y contraseña
    temporal), con botones para enviarlos por WhatsApp o copiarlos.
    Variable: $access = [name, email, password].
--}}
@php
    $message = \App\Services\TeamService::accessMessage($access['name'], $access['email'], $access['password'], route('panel.login'));
@endphp
<div class="mt-4 space-y-3" x-data="{ copied: false, async copy() { try { await navigator.clipboard.writeText(@js($message)); this.copied = true; setTimeout(() => this.copied = false, 2500); } catch { /* sin permiso: los datos siguen a la vista */ } } }">
    <dl class="grid gap-3 rounded-xl bg-elevated p-4 text-sm sm:grid-cols-2">
        <div class="min-w-0">
            <dt class="text-xs text-muted">Correo</dt>
            <dd class="mt-0.5 truncate font-medium">{{ $access['email'] }}</dd>
        </div>
        <div>
            <dt class="text-xs text-muted">Contraseña temporal</dt>
            <dd class="mt-0.5 select-all font-mono font-medium" data-temp-password>{{ $access['password'] }}</dd>
        </div>
    </dl>
    <div class="flex flex-wrap gap-2">
        <a href="https://wa.me/?text={{ rawurlencode($message) }}" target="_blank" rel="noreferrer" class="{{ \App\Support\Ui::panelButton('primary', 'px-3 py-1.5 text-sm') }}">
            <x-lucide-message-circle class="size-4" aria-hidden="true" /> Enviar por WhatsApp
        </a>
        <button type="button" @click="copy()" class="{{ \App\Support\Ui::panelButton('outline', 'px-3 py-1.5 text-sm') }}">
            <x-lucide-copy class="size-4" aria-hidden="true" /> <span x-text="copied ? 'Copiado' : 'Copiar datos'">Copiar datos</span>
        </button>
    </div>
</div>
