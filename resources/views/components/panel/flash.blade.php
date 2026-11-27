{{-- Aviso de la última acción (éxito o error), guardado en la sesión por el controlador. --}}
@if (session('error'))
    <p class="mb-6 rounded-xl border border-danger/40 bg-danger/10 p-3 text-sm" role="alert">{{ session('error') }}</p>
@elseif (session('success'))
    <p class="mb-6 rounded-xl border border-success/40 bg-success/10 p-3 text-sm" role="status">{{ session('success') }}</p>
@endif
