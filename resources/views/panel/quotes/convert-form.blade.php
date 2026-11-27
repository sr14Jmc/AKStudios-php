{{--
    "Convertir en reserva" (SPEC cap. 12.7): alternativa aceptada, extras que
    se mantienen, descuento adicional o recargo, adelanto y hora. Crea UNA
    reserva "Pendiente de confirmación". La vista previa del total usa la
    misma regla que el servidor (que es la autoridad).
    Variables: $quote, $options. Traslado de ConvertQuoteForm.tsx.
--}}
@php
    $input = \App\Support\Ui::PANEL_INPUT;
    $config = [
        'options' => collect($options)->map(fn ($o) => [
            'id' => $o['id'], 'label' => $o['label'], 'packageName' => $o['packageName'],
            'packagePriceCents' => $o['packagePriceCents'], 'extras' => $o['extras'],
            'discountCents' => $o['discountCents'], 'depositPercent' => $o['depositPercent'],
        ])->values(),
        'optionId' => old('optionId'),
        'override' => (bool) old('override'),
    ];
    $err = fn (string $f) => $errors->first($f);
@endphp
<form method="POST" action="{{ route('panel.quotes.convert', $quote) }}" novalidate class="space-y-4" x-data="convertForm(@js($config))">
    @csrf
    <input type="hidden" name="keepExtrasSent" value="1">

    <template x-if="options.length > 1">
        <fieldset>
            <legend class="mb-2 text-sm font-medium">¿Qué alternativa aceptó?</legend>
            <div class="space-y-2">
                <template x-for="o in options" :key="o.id">
                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border p-3 text-sm" :class="o.id === optionId ? 'border-primary bg-primary/10' : 'border-border'">
                        <input type="radio" name="optionId" :value="o.id" :checked="o.id === optionId" @change="choose(o.id)" class="size-4 accent-[var(--ak-primary)]">
                        <span><span class="block font-medium" x-text="o.label"></span><span class="block text-xs text-muted" x-text="o.packageName"></span></span>
                    </label>
                </template>
            </div>
        </fieldset>
    </template>
    @if ($err('optionId'))<p class="text-sm text-danger">{{ $err('optionId') }}</p>@endif

    <div x-show="isCustom" x-cloak>
        <label for="field-basePrice" class="mb-1.5 block text-sm font-medium">Precio acordado (S/)</label>
        <input id="field-basePrice" name="basePrice" inputmode="decimal" x-model="base" class="{{ $input }}" @if ($err('basePrice')) aria-invalid="true" @endif>
        @if ($err('basePrice'))<p class="mt-1.5 text-sm text-danger">{{ $err('basePrice') }}</p>@else<p class="mt-1.5 text-xs text-muted">Es una propuesta a medida: escribe el precio pactado.</p>@endif
    </div>

    <fieldset x-show="option.extras.length > 0">
        <legend class="mb-2 text-sm font-medium">Extras que se mantienen</legend>
        <ul class="space-y-1.5 text-sm">
            <template x-for="e in option.extras" :key="e.id">
                <li><label class="flex items-center gap-2">
                    <input type="checkbox" name="keepExtra[]" :value="e.id" x-model="kept" class="size-4 accent-[var(--ak-primary)]">
                    <span x-text="`${e.name} × ${e.quantity}`"></span>
                </label></li>
            </template>
        </ul>
    </fieldset>

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="field-discount" class="mb-1.5 block text-sm font-medium" x-text="option.discountCents > 0 ? `Descuento adicional (S/) · ya incluye ${money(option.discountCents)}` : 'Descuento (S/)'">Descuento (S/)</label>
            <input id="field-discount" name="discount" inputmode="decimal" x-model="discount" placeholder="0" class="{{ $input }}">
            @if ($err('discount'))<p class="mt-1.5 text-sm text-danger">{{ $err('discount') }}</p>@endif
        </div>
        <div>
            <label for="field-surcharge" class="mb-1.5 block text-sm font-medium">Recargo (S/)</label>
            <input id="field-surcharge" name="surcharge" inputmode="decimal" x-model="surcharge" placeholder="0" class="{{ $input }}">
            @if ($err('surcharge'))<p class="mt-1.5 text-sm text-danger">{{ $err('surcharge') }}</p>@endif
        </div>
        <div>
            <label for="field-depositPercent" class="mb-1.5 block text-sm font-medium">Adelanto (%)</label>
            <input id="field-depositPercent" name="depositPercent" type="number" min="0" max="100" x-model="deposit" class="{{ $input }}">
            @if ($err('depositPercent'))<p class="mt-1.5 text-sm text-danger">{{ $err('depositPercent') }}</p>@endif
        </div>
        <div>
            <label for="field-startTime" class="mb-1.5 block text-sm font-medium">Hora (opcional)</label>
            <input id="field-startTime" name="startTime" type="time" value="{{ old('startTime') }}" class="{{ $input }}">
            @if ($err('startTime'))<p class="mt-1.5 text-sm text-danger">{{ $err('startTime') }}</p>@endif
        </div>
    </div>
    <x-panel.field label="Motivo del descuento o recargo (opcional)" name="note" maxlength="300" />

    <template x-if="preview">
        <dl class="space-y-1 rounded-xl bg-elevated p-3 text-sm">
            <div class="flex justify-between"><dt class="text-muted">Total acordado</dt><dd class="font-display text-lg font-bold tabular-nums text-primary" x-text="money(preview.total)"></dd></div>
            <div class="flex justify-between"><dt class="text-muted">Adelanto</dt><dd class="tabular-nums" x-text="money(preview.deposit)"></dd></div>
        </dl>
    </template>
    <p x-show="!preview" x-cloak class="text-sm text-danger">El descuento supera el precio.</p>

    <label class="flex items-start gap-2 text-sm">
        <input type="checkbox" name="override" value="1" x-model="override" class="mt-0.5 size-4 accent-[var(--ak-primary)]">
        <span>Usar la fecha aunque esté bloqueada o sin cupos <span class="text-muted">(queda registrado con el motivo)</span></span>
    </label>
    <div x-show="override" x-cloak>
        <x-panel.field label="Motivo de la excepción" name="overrideReason" maxlength="300" />
    </div>
    @if ($err('eventDate'))<p class="text-sm text-danger">{{ session('error') ?: $err('eventDate') }}</p>@endif

    <button type="submit" class="{{ \App\Support\Ui::panelButton('primary', 'w-full') }}">
        <x-lucide-arrow-right-left class="size-4" aria-hidden="true" /> Convertir en reserva
    </button>
</form>
