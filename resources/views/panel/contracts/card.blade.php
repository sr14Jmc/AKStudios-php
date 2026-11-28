{{--
    Tarjeta "Contrato" en la ficha de una reserva: estado, PDF, editar,
    enviar por WhatsApp (lo marca como enviado), marcar como aceptado (lo
    bloquea) y anular con motivo. Variables: $r (reserva), $contract (o null).
    Traslado de ContractCard.tsx.
--}}
@php
    $tones = ['borrador' => 'bg-elevated text-muted', 'enviado' => 'bg-primary/15 text-primary', 'aceptado' => 'bg-success/15 text-success', 'anulado' => 'bg-danger/15 text-danger'];
    $editUrl = route('panel.contracts.edit', $r);
    $btn = fn (string $v, string $extra = 'w-full') => \App\Support\Ui::panelButton($v, $extra);
@endphp
@if (! $contract)
    <p class="text-sm text-muted">Arma el contrato con la plantilla del estudio: se llena con los datos de esta reserva.</p>
    <a href="{{ $editUrl }}" class="{{ $btn('primary', 'mt-4 w-full') }}"><x-lucide-file-signature class="size-4" aria-hidden="true" /> Preparar contrato</a>
@else
    @php
        $locked = $contract->status === 'aceptado';
        $message = implode("\n", [
            'Hola '.explode(' ', $contract->data['client']['name'])[0].", te saludamos de {$contract->data['studio']['name']} 📸",
            "Te compartimos el contrato {$contract->code} de tu evento. Te adjuntamos el PDF para que lo revises.",
            'La aceptación se realiza de manera virtual al hacer la primera transferencia (el adelanto). ¡Cualquier duda nos escribes!',
        ]);
    @endphp
    <div x-data="{ open: @js($errors->has('note') ? old('status') : null) }">
        @if (session('contractSaved'))
            <p class="mb-3 rounded-xl border border-success/40 bg-success/10 p-3 text-sm" role="status">Contrato guardado. Revisa el PDF antes de enviarlo.</p>
        @endif
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="font-medium">{{ $contract->code }}@if ($contract->version > 1)<span class="text-muted"> · v{{ $contract->version }}</span>@endif</span>
            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $tones[$contract->status] }}">{{ \App\Domain\Contracts::STATUS_LABELS[$contract->status] }}</span>
        </div>
        @if ($contract->data['client']['code'] ?? '')<p class="mt-1 text-xs text-muted">Código Cliente AK: {{ $contract->data['client']['code'] }}</p>@endif
        @if ($locked && $contract->accepted_at)
            <p class="mt-2 flex items-start gap-1.5 text-xs text-success">
                <x-lucide-circle-check class="mt-px size-3.5 shrink-0" aria-hidden="true" />
                <span>Aceptado el {{ \App\Support\Ui::dateTime($contract->accepted_at, false) }}{{ $contract->accepted_note ? ' · '.$contract->accepted_note : '' }}. Bloqueado: para cambiarlo hay que anularlo.</span>
            </p>
        @endif
        @if ($contract->status === 'anulado')
            <p class="mt-2 text-xs text-danger">Anulado: {{ $contract->void_reason }}. Puedes rehacerlo (será la versión {{ $contract->version + 1 }}).</p>
        @endif

        <div class="mt-4 grid gap-2">
            <a href="{{ route('panel.contracts.pdf', $contract) }}" target="_blank" rel="noopener" class="{{ $btn('outline') }}"><x-lucide-file-down class="size-4" aria-hidden="true" /> Ver PDF</a>
            @unless ($locked)
                <a href="{{ $editUrl }}" class="{{ $btn('outline') }}"><x-lucide-file-pen class="size-4" aria-hidden="true" /> {{ $contract->status === 'anulado' ? 'Rehacer contrato' : 'Editar contrato' }}</a>
            @endunless
            @if ($contract->status !== 'anulado' && ! $locked)
                {{-- Al abrir WhatsApp, un borrador pasa a "enviado". --}}
                <a href="{{ \App\Domain\Contact::whatsappUrl($r->client_phone, $message) }}" target="_blank" rel="noopener noreferrer" class="{{ $btn('primary') }}"
                    @if ($contract->status === 'borrador')
                        @click="fetch(@js(route('panel.contracts.status', $contract)), { method: 'PUT', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ status: 'enviado' }) })"
                    @endif>
                    <x-lucide-message-circle class="size-4" aria-hidden="true" /> Enviar por WhatsApp
                </a>
            @endif
        </div>

        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm">
            @if (! $locked && $contract->status !== 'anulado')
                <button type="button" @click="open = open === 'aceptado' ? null : 'aceptado'" class="text-primary hover:underline">Marcar como aceptado</button>
            @endif
            @if ($contract->status !== 'anulado')
                <button type="button" @click="open = open === 'anulado' ? null : 'anulado'" class="text-danger hover:underline">Anular</button>
            @endif
        </div>
        @foreach (['aceptado' => ['Confirmar: contrato aceptado', 'primary', 'Nota (opcional): p. ej. aceptado con el adelanto por Yape'], 'anulado' => ['Anular contrato', 'danger', 'Motivo (obligatorio)']] as $status => [$label, $variant, $placeholder])
            <form x-cloak x-show="open === '{{ $status }}'" method="POST" action="{{ route('panel.contracts.status', $contract) }}" class="mt-3 space-y-2">
                @csrf
                @method('PUT')
                <input type="hidden" name="status" value="{{ $status }}">
                <input name="note" maxlength="300" placeholder="{{ $placeholder }}" aria-label="Nota" class="{{ \App\Support\Ui::PANEL_INPUT }}"
                    @if ($status === 'anulado' && $errors->has('note')) aria-invalid="true" @endif>
                @if ($status === 'anulado' && $errors->has('note'))<p class="text-sm text-danger">{{ $errors->first('note') }}</p>@endif
                <button type="submit" class="{{ $btn($variant) }}">{{ $label }}</button>
            </form>
        @endforeach
    </div>
@endif
