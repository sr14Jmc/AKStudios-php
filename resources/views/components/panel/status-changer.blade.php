{{-- Cambiar el estado de una solicitud: un botón por cada estado permitido y una nota opcional para el historial. --}}
@props(['action', 'options'])
@if (count($options) === 0)
    <p class="text-sm text-muted">Este estado es final: ya no admite cambios.</p>
@else
    <form method="POST" action="{{ $action }}" class="space-y-3">
        @csrf
        @method('PUT')
        <label for="note" class="block text-sm font-medium">Nota para el historial (opcional)</label>
        <textarea id="note" name="note" rows="2" maxlength="300" class="{{ \App\Support\Ui::PANEL_INPUT }}" placeholder="Ej.: Enviada por WhatsApp el lunes"></textarea>
        <div class="flex flex-wrap gap-2">
            @foreach ($options as $status)
                <button type="submit" name="status" value="{{ $status }}" class="{{ \App\Support\Ui::panelButton(in_array($status, ['cancelada', 'rechazada'], true) ? 'danger' : 'outline') }}">
                    {{ \App\Domain\RequestStatus::label($status) }}
                </button>
            @endforeach
        </div>
    </form>
@endif
