{{--
    Preparar o editar el contrato de una reserva con la plantilla del
    estudio. Viene lleno con lo sugerido (reserva, paquete y estudio); el
    equipo completa lo que falta: DNI, lugares y horario, lo que se entregará
    y, si hace falta, cláusulas adicionales. Las cláusulas fijas no se editan.
    Las listas se escriben una línea por elemento.
    Variables: $r, $contract, $draft, $missing. Traslado de ContractForm.tsx.
--}}
@extends('layouts.panel', ['title' => 'Contrato'])
@use('App\Support\Ui')

@section('content')
    @php
        $input = Ui::PANEL_INPUT;
        $area = $input.' min-h-24 leading-relaxed';
        $p = $draft['payment'];
        $noPrice = $r->pricing === null;
        $lines = fn (string $key, array $items) => old($key) !== null ? (is_array(old($key)) ? implode("\n", old($key)) : old($key)) : implode("\n", $items);
        $err = fn (string $f) => $errors->first($f) ?: $errors->first($f.'.*');
        $section = fn (string $title, ?string $hint = null) => '<h2 class="font-semibold">'.e($title).'</h2>'.($hint ? '<p class="mt-0.5 text-xs text-muted">'.e($hint).'</p>' : '');
    @endphp

    <x-panel.page-title :title="$contract ? 'Contrato '.$contract->code : 'Preparar contrato'"
        :description="$draft['client']['name'].' · Plantilla del estudio: las cláusulas no cambian, solo los datos de este evento.'">
        <x-slot:back><x-panel.back-link :href="route('panel.reservations.show', $r)">Volver a la reserva</x-panel.back-link></x-slot:back>
    </x-panel.page-title>

    @if ($missing)
        <div class="mb-6 rounded-2xl border border-warning/40 bg-warning/10 p-4 text-sm">
            <p class="flex items-center gap-2 font-semibold text-warning"><x-lucide-triangle-alert class="size-4" aria-hidden="true" /> Antes de enviarlo</p>
            <ul class="mt-2 list-disc space-y-1 pl-5 text-text/85">
                @foreach ($missing as $m)
                    <li>
                        @if (str_contains($m, 'Ajustes') && auth()->user()->isAdmin())
                            {{ str_replace(' (Ajustes → Contrato).', '', $m) }} — <a href="{{ route('panel.contract') }}" class="text-primary underline">completar en Ajustes → Contrato</a>
                        @else
                            {{ $m }}
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($noPrice)
        <a href="{{ route('panel.reservations.show', $r) }}" class="text-primary underline">Ir a la reserva a definir el precio acordado</a>
    @else
        <form method="POST" action="{{ route('panel.contracts.save', $r) }}" novalidate class="space-y-6"
            x-data x-init="$nextTick(() => { const f = document.querySelector('[aria-invalid=true]'); if (f) { f.scrollIntoView({ block: 'center' }); f.focus({ preventScroll: true }); } })">
            @csrf
            @method('PUT')

            <section class="rounded-2xl border border-border bg-surface p-5">
                {!! $section('Cliente que firma', 'Escríbelos como figuran en su DNI. También se guardan en su ficha de cliente.') !!}
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-panel.field label="Nombre completo" name="clientName" :value="$draft['client']['name']" autocomplete="off" hint="Nombres y apellidos completos" />
                    <x-panel.field label="DNI" name="clientDocument" :value="$draft['client']['document']" inputmode="numeric" maxlength="20" placeholder="Ej.: 71234567" hint="8 dígitos (también carné de extranjería o pasaporte)" />
                </div>
            </section>

            <section class="rounded-2xl border border-border bg-surface p-5">
                {!! $section('Partes') !!}
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-panel.field label="Fecha del contrato" name="contractDate" type="date" :value="$draft['contractDate']" />
                    <x-panel.field label="Se le nombra como" name="treatment">
                        <select id="field-treatment" name="treatment" class="{{ $input }}">
                            <option value="la" @selected(old('treatment', $draft['client']['treatment']) === 'la')>«la cliente»</option>
                            <option value="el" @selected(old('treatment', $draft['client']['treatment']) === 'el')>«el cliente»</option>
                        </select>
                    </x-panel.field>
                    <x-panel.field label="Quiénes usan el material" name="protagonists" :value="$draft['protagonists']" hint="Ej.: los novios, la quinceañera y su familia" />
                    <x-panel.field label="Con motivo de la celebración de…" name="occasion" :value="$draft['occasion']" hint="Ej.: su matrimonio, sus quince años" />
                </div>
            </section>

            <section class="rounded-2xl border border-border bg-surface p-5">
                {!! $section('Evento', 'Así sale el cuadro del contrato. La fecha del evento es la de la reserva.') !!}
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-panel.field label="Título del cuadro" name="eventTitle" :value="$draft['event']['title']" class="sm:col-span-2" />
                    <div class="sm:col-span-2">
                        <label for="field-eventDetails" class="mb-1.5 block text-sm font-medium">Lugares y momentos (una línea cada uno)</label>
                        <textarea id="field-eventDetails" name="eventDetails" rows="4" class="{{ $area }}" @if ($err('eventDetails')) aria-invalid="true" @endif>{{ $lines('eventDetails', $draft['event']['details']) }}</textarea>
                        @if ($err('eventDetails'))<p class="mt-1.5 text-sm text-danger">{{ $err('eventDetails') }}</p>@else<p class="mt-1.5 text-xs text-muted">Ej.: Previas mientras los novios se preparan · Ceremonia religiosa: La Catedral · Recepción: Salón…</p>@endif
                    </div>
                    <x-panel.field label="Cobertura" name="coverage" :value="$draft['event']['coverage']" hint="Ej.: 5 horas" />
                    <div class="grid grid-cols-2 gap-3">
                        <x-panel.field label="Desde" name="startTime" type="time" :value="$draft['event']['startTime']" />
                        <x-panel.field label="Hasta" name="endTime" type="time" :value="$draft['event']['endTime']" />
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-border bg-surface p-5">
                {!! $section('Servicios y entregables', 'Una línea por elemento. Salen como viñetas en la cláusula PRIMERO.') !!}
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-panel.field label="Nombre del paquete en el contrato" name="packageLabel" :value="$draft['packageLabel']" class="sm:col-span-2" />
                    @foreach (['services' => ['Servicios contratados', $draft['services'], null], 'deliverables' => ['Se entregará', $draft['deliverables'], 'Ej.: 120 fotos digitales editadas · USB con los archivos']] as $key => [$label, $items, $hint])
                        <div>
                            <label for="field-{{ $key }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
                            <textarea id="field-{{ $key }}" name="{{ $key }}" rows="9" class="{{ $area }}" @if ($err($key)) aria-invalid="true" @endif>{{ $lines($key, $items) }}</textarea>
                            @if ($err($key))<p class="mt-1.5 text-sm text-danger">{{ $err($key) }}</p>@elseif ($hint)<p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>@endif
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="rounded-2xl border border-border bg-surface p-5">
                {!! $section('Entrega', 'Vienen de Ajustes → Contrato; aquí puedes ajustarlas solo para este contrato.') !!}
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach (['videoFormat' => 'Formato de entrega video', 'photoFormat' => 'Formato de entrega fotografía'] as $key => $label)
                        <x-panel.field :label="$label" :name="$key">
                            <textarea id="field-{{ $key }}" name="{{ $key }}" rows="4" class="{{ $area }}" @error($key) aria-invalid="true" @enderror>{{ old($key, $draft['delivery'][$key]) }}</textarea>
                        </x-panel.field>
                    @endforeach
                    <div class="sm:col-span-2">
                        <label for="field-deadlines" class="mb-1.5 block text-sm font-medium">Plazos de entrega (una línea cada uno)</label>
                        <textarea id="field-deadlines" name="deadlines" rows="4" class="{{ $area }}" @if ($err('deadlines')) aria-invalid="true" @endif>{{ $lines('deadlines', $draft['delivery']['deadlines']) }}</textarea>
                        @if ($err('deadlines'))<p class="mt-1.5 text-sm text-danger">{{ $err('deadlines') }}</p>@endif
                    </div>
                </div>
            </section>

            <section class="rounded-2xl border border-border bg-surface p-5">
                {!! $section('Pago', 'El total y el adelanto salen del precio acordado de la reserva.') !!}
                <dl class="mt-4 grid grid-cols-3 gap-3 text-sm">
                    @foreach (['Total' => $p['totalCents'], 'Adelanto ('.$p['depositPercent'].' %)' => $p['depositCents'], 'Saldo' => $p['balanceCents']] as $label => $value)
                        <div class="rounded-xl bg-elevated p-3"><dt class="text-xs text-muted">{{ $label }}</dt><dd class="mt-0.5 font-semibold tabular-nums">{{ Ui::soles($value) }}</dd></div>
                    @endforeach
                </dl>
                <x-panel.field label="El saldo se paga…" name="balanceMoment" :value="$p['balanceMoment']" class="mt-4" />
            </section>

            <section class="rounded-2xl border border-border bg-surface p-5">
                {!! $section('Cláusulas opcionales') !!}
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <label class="flex items-start gap-2 text-sm">
                        <input type="checkbox" name="meal" value="1" @checked(old('_token') ? old('meal') : $draft['options']['meal']) class="mt-0.5 size-4 accent-[var(--ak-primary)]">
                        <span>Comida para el equipo durante el evento <span class="text-muted">(cláusula CUARTO)</span></span>
                    </label>
                    <label class="flex items-start gap-2 text-sm">
                        <input type="checkbox" name="referralProgram" value="1" @checked(old('_token') ? old('referralProgram') : $draft['options']['referralProgram']) class="mt-0.5 size-4 accent-[var(--ak-primary)]">
                        <span>Programa de beneficios «Cliente AK» <span class="text-muted">(asigna el código de cliente)</span></span>
                    </label>
                    <x-panel.field label="Cláusulas adicionales (opcional)" name="extraClauses" class="sm:col-span-2" hint="Solo para este contrato. Cada línea es un párrafo; van antes de la cláusula final.">
                        <textarea id="field-extraClauses" name="extraClauses" rows="3" class="{{ $area }}">{{ old('extraClauses', $draft['options']['extraClauses']) }}</textarea>
                    </x-panel.field>
                </div>
            </section>

            <div class="sticky bottom-4 flex justify-end">
                <button type="submit" class="{{ Ui::panelButton('primary', 'shadow-lg') }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar contrato</button>
            </div>
        </form>
    @endif
@endsection
