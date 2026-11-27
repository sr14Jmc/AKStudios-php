{{--
    Nueva cotización (panel), SPEC cap. 12.2 y 12.5:
    1. Cliente: del directorio (búsqueda) o nuevo (se crea su ficha).
    2. Evento: tipo, fecha, lugar, invitados, notas y vigencia.
    3. Alternativas (1 a 4): paquete o propuesta a medida, extras, descuento
       y nota, con el total en vivo. Se pueden duplicar.
    Lógica en resources/js/panel.js (staffQuoteBuilder).
    Traslado de QuoteBuilder.tsx y OptionEditor.tsx.
--}}
@extends('layouts.panel', ['title' => 'Nueva cotización'])
@use('App\Support\Ui')

@section('content')
    @php
        $input = Ui::PANEL_INPUT;
        $custom = \App\Services\WebContentService::CUSTOM_PACKAGE_ID;
        $config = [
            'max' => \App\Services\StaffQuoteService::MAX_OPTIONS,
            'custom' => $custom,
            'searchUrl' => route('panel.clients.search'),
            'packages' => $packages->mapWithKeys(fn ($p) => [$p->id => [
                'name' => $p->name, 'priceCents' => $p->price_cents, 'regularPriceCents' => $p->regular_price_cents,
                'depositPercent' => $p->deposit_percent,
                'detail' => $p->duration.' · Entrega en '.$p->delivery.(count($p->deliverables ?? []) ? ' · '.implode(' · ', $p->deliverables) : ''),
            ]]),
            'extras' => $extras->mapWithKeys(fn ($e) => [$e->id => ['name' => $e->name, 'unitPriceCents' => $e->unit_price_cents, 'allowsQuantity' => $e->allows_quantity]]),
            'client' => $client ? ['id' => $client->id, 'fullName' => $client->full_name, 'phone' => $client->phone, 'email' => $client->email] : (old('clientId') ? ['id' => old('clientId'), 'fullName' => old('clientName'), 'phone' => '', 'email' => ''] : null),
            'old' => ['clientMode' => old('clientMode'), 'options' => old('options', [])],
            'errors' => $errors->getMessages(),
        ];
        $err = fn (string $f) => $errors->first($f);
        $small = 'mb-1 block text-xs font-medium';
    @endphp

    <x-panel.page-title title="Nueva cotización" description="Para clientes que te escriben por WhatsApp, llaman o vienen al estudio. Arma hasta 4 alternativas.">
        <x-slot:back><x-panel.back-link :href="route('panel.quotes')">Cotizaciones</x-panel.back-link></x-slot:back>
    </x-panel.page-title>

    <form method="POST" action="{{ route('panel.quotes.store') }}" novalidate class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_320px]" x-data="staffQuoteBuilder(@js($config))">
        @csrf
        <input type="hidden" name="idempotencyKey" value="{{ $idempotencyKey }}">
        <input type="hidden" name="clientMode" :value="mode">
        <input type="hidden" name="clientId" :value="mode === 'buscar' && client ? client.id : ''">
        <input type="hidden" name="clientName" :value="client ? client.fullName : ''">

        <div class="min-w-0 space-y-6">
            {{-- 1. Cliente --}}
            <x-panel.card title="1. Cliente">
                <div class="mb-4 flex gap-2" role="tablist" aria-label="Cliente">
                    @foreach (['buscar' => 'Cliente del directorio', 'nuevo' => 'Cliente nuevo'] as $m => $label)
                        <button type="button" role="tab" :aria-selected="mode === '{{ $m }}'" @click="mode = '{{ $m }}'"
                            :class="mode === '{{ $m }}' ? 'border-primary bg-primary text-on-primary' : 'border-border text-text/80 hover:border-primary/60'"
                            class="rounded-full border px-4 py-1.5 text-sm">{{ $label }}</button>
                    @endforeach
                </div>

                <div x-show="mode === 'buscar'">
                    <template x-if="client">
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-primary/40 bg-primary/10 p-3">
                            <span class="flex min-w-0 items-center gap-3">
                                <x-lucide-user-round class="size-5 shrink-0 text-primary" aria-hidden="true" />
                                <span class="min-w-0">
                                    <span class="block truncate font-medium" x-text="client.fullName"></span>
                                    <span class="block truncate text-xs text-muted" x-text="[client.phone, client.email].filter(Boolean).join(' · ')"></span>
                                </span>
                            </span>
                            <button type="button" @click="client = null" class="rounded-lg p-2 text-muted hover:text-text" aria-label="Cambiar cliente"><x-lucide-x class="size-4" /></button>
                        </div>
                    </template>
                    <div x-show="!client" class="relative">
                        <label for="buscar-cliente" class="sr-only">Buscar cliente</label>
                        <x-lucide-search class="pointer-events-none absolute left-3 top-3 size-4 text-muted" aria-hidden="true" />
                        <input id="buscar-cliente" x-model="query" placeholder="Nombre, WhatsApp, DNI o correo…" autocomplete="off" class="{{ $input }} pl-9">
                        <ul x-show="hits.length > 0" class="absolute z-20 mt-1 w-full overflow-hidden rounded-xl border border-border bg-elevated shadow-xl">
                            <template x-for="h in hits" :key="h.id">
                                <li><button type="button" @click="client = h; query = ''" class="w-full px-4 py-2.5 text-left hover:bg-primary/10">
                                    <span class="block text-sm font-medium" x-text="h.fullName"></span>
                                    <span class="block text-xs text-muted" x-text="h.phone + (h.email ? ' · ' + h.email : '')"></span>
                                </button></li>
                            </template>
                        </ul>
                        <p x-show="searched && hits.length === 0" class="mt-2 text-xs text-muted">
                            Sin resultados. <button type="button" @click="mode = 'nuevo'" class="text-primary hover:underline">Crear cliente nuevo</button>
                        </p>
                        @if ($err('clientId'))<p class="mt-1 text-sm text-danger">{{ $err('clientId') }}</p>@endif
                    </div>
                </div>

                <div x-show="mode === 'nuevo'" x-cloak class="grid gap-4 sm:grid-cols-2">
                    <x-panel.field label="Nombre completo" name="fullName" autocomplete="off" class="sm:col-span-2" />
                    <x-panel.field label="WhatsApp" name="phone" type="tel" placeholder="+51 9…" />
                    <x-panel.field label="Correo (opcional)" name="email" type="email" />
                </div>
            </x-panel.card>

            {{-- 2. Evento --}}
            <x-panel.card title="2. Evento">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-panel.field label="Tipo de evento o sesión" name="eventType" placeholder="Boda, quinceaños, sesión familiar…" />
                    <x-panel.field label="Fecha" name="eventDate" type="date" :min="$today" />
                    <x-panel.field label="Lugar (opcional)" name="location" />
                    <x-panel.field label="Invitados aprox. (opcional)" name="guests" type="number" min="1" inputmode="numeric" />
                    <x-panel.field label="Notas del pedido (salen en el PDF)" name="notes" class="sm:col-span-2">
                        <textarea id="field-notes" name="notes" rows="2" maxlength="1000" class="{{ $input }}">{{ old('notes') }}</textarea>
                    </x-panel.field>
                    <x-panel.field label="Válida hasta" name="validUntil" type="date" :min="$today" :value="\App\Domain\CalendarDate::addDays($today, 15)" hint="Sugerido: 15 días. Puedes cambiarlo o dejarlo vacío." />
                </div>
            </x-panel.card>

            {{-- 3. Alternativas --}}
            <section aria-labelledby="alternativas" class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 id="alternativas" class="text-base font-semibold">3. Alternativas</h2>
                        <p class="text-sm text-muted">Hasta {{ \App\Services\StaffQuoteService::MAX_OPTIONS }} opciones para que el cliente compare (por ejemplo, Básico, Plus y Premium).</p>
                    </div>
                    <button type="button" @click="add()" :disabled="drafts.length >= max" class="{{ Ui::panelButton('outline') }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Agregar alternativa</button>
                </div>
                @if ($err('options'))<p class="text-sm text-danger">{{ $err('options') }}</p>@endif

                <template x-for="(d, i) in drafts" :key="d.key">
                    <section class="overflow-hidden rounded-2xl border border-border bg-surface">
                        <header class="flex flex-wrap items-center gap-3 border-b border-border bg-elevated/60 px-4 py-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-primary text-xs font-bold text-on-primary" x-text="i + 1"></span>
                            <label :for="`op${i}-label`" class="sr-only">Nombre de la alternativa</label>
                            <input :id="`op${i}-label`" :name="`options[${i}][label]`" x-model="d.label" maxlength="40"
                                class="min-w-0 flex-1 rounded-lg border border-transparent bg-transparent px-2 py-1 font-semibold hover:border-border focus:border-primary focus:outline-none">
                            <div class="flex gap-1">
                                <button type="button" @click="duplicate(i)" :disabled="drafts.length >= max" title="Duplicar" :aria-label="`Duplicar ${d.label}`" class="rounded-lg p-2 text-muted hover:bg-elevated hover:text-text disabled:opacity-30"><x-lucide-copy class="size-4" /></button>
                                <button type="button" @click="remove(i)" :disabled="drafts.length <= 1" title="Quitar" :aria-label="`Quitar ${d.label}`" class="rounded-lg p-2 text-muted hover:bg-danger/10 hover:text-danger disabled:opacity-30"><x-lucide-trash-2 class="size-4" /></button>
                            </div>
                        </header>
                        <div class="grid gap-5 p-4 lg:grid-cols-[1fr_220px]">
                            <div class="min-w-0 space-y-4">
                                <div>
                                    <label :for="`op${i}-pkg`" class="mb-1.5 block text-sm font-medium">Paquete</label>
                                    <select :id="`op${i}-pkg`" :name="`options[${i}][packageId]`" x-model="d.packageId" class="{{ $input }}">
                                        <option value="" disabled>Elige un paquete…</option>
                                        @foreach ($categories as $c)
                                            @php $list = $packages->where('category_id', $c->id); @endphp
                                            @if ($list->isNotEmpty())
                                                <optgroup label="{{ $c->name }}">
                                                    @foreach ($list as $p)
                                                        <option value="{{ $p->id }}">{{ $p->name }} — {{ Ui::soles($p->price_cents) }}{{ $p->active ? '' : ' (oculto en la web)' }}</option>
                                                    @endforeach
                                                </optgroup>
                                            @endif
                                        @endforeach
                                        <option value="{{ $custom }}">✦ Propuesta a medida</option>
                                    </select>
                                    <p x-show="optionError(i, 'packageId')" x-text="optionError(i, 'packageId')" class="mt-1 text-sm text-danger"></p>
                                    <p x-show="pkg(d)" x-text="pkg(d)?.detail" class="mt-1.5 text-xs text-muted"></p>
                                </div>

                                <div x-show="d.packageId === custom" class="grid gap-3 rounded-xl border border-dashed border-primary/40 bg-primary/5 p-3 sm:grid-cols-[1fr_150px]">
                                    <p class="flex items-center gap-2 text-xs text-primary sm:col-span-2"><x-lucide-sparkles class="size-4" aria-hidden="true" /> Nombre, precio y entregables los defines tú.</p>
                                    <div>
                                        <label :for="`op${i}-cname`" class="{{ $small }}">Nombre</label>
                                        <input :id="`op${i}-cname`" :name="`options[${i}][customName]`" x-model="d.customName" maxlength="80" placeholder="Cobertura completa de boda" class="{{ $input }}">
                                        <p x-show="optionError(i, 'customName')" x-text="optionError(i, 'customName')" class="mt-1 text-xs text-danger"></p>
                                    </div>
                                    <div>
                                        <label :for="`op${i}-cprice`" class="{{ $small }}">Precio (S/)</label>
                                        <input :id="`op${i}-cprice`" :name="`options[${i}][customPrice]`" x-model="d.customPrice" inputmode="decimal" placeholder="2500" class="{{ $input }}">
                                        <p x-show="optionError(i, 'customPrice')" x-text="optionError(i, 'customPrice')" class="mt-1 text-xs text-danger"></p>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label :for="`op${i}-cdeliv`" class="{{ $small }}">Qué incluye (uno por línea)</label>
                                        <textarea :id="`op${i}-cdeliv`" :name="`options[${i}][customDeliverables]`" x-model="d.customDeliverables" rows="3" class="{{ $input }}"></textarea>
                                    </div>
                                </div>

                                <div class="rounded-xl border border-border">
                                    <button type="button" @click="d.showExtras = !d.showExtras" class="flex w-full items-center justify-between px-3 py-2.5 text-sm font-medium" :aria-expanded="d.showExtras">
                                        Extras
                                        <span class="text-xs text-muted" x-text="`${chosenCount(d) || 'ninguno'} elegido(s) · tocar para ver`"></span>
                                    </button>
                                    <ul x-show="d.showExtras" class="divide-y divide-border border-t border-border">
                                        @foreach ($extras as $e)
                                            <li class="flex items-center justify-between gap-3 px-3 py-2">
                                                <span class="min-w-0 text-sm">
                                                    <span :class="qty(d, @js($e->id)) > 0 && 'font-medium text-primary'">{{ $e->name }}</span>
                                                    <span class="block text-xs text-muted">{{ Ui::soles($e->unit_price_cents) }} {{ $e->unit }}</span>
                                                </span>
                                                <span class="flex shrink-0 items-center gap-1.5" role="group" aria-label="Cantidad de {{ $e->name }}">
                                                    <input type="hidden" :name="`options[${i}][extras][{{ $e->id }}]`" :value="qty(d, @js($e->id))">
                                                    <button type="button" @click="setQty(d, @js($e->id), qty(d, @js($e->id)) - 1)" :disabled="qty(d, @js($e->id)) === 0" class="grid size-7 place-items-center rounded-full border border-border disabled:opacity-30" aria-label="Quitar uno"><x-lucide-minus class="size-3.5" /></button>
                                                    <span class="w-5 text-center text-sm tabular-nums" x-text="qty(d, @js($e->id))"></span>
                                                    <button type="button" @click="setQty(d, @js($e->id), qty(d, @js($e->id)) + 1)" @if (! $e->allows_quantity) :disabled="qty(d, @js($e->id)) >= 1" @endif class="grid size-7 place-items-center rounded-full border border-primary/60 text-primary disabled:opacity-30" aria-label="Agregar uno"><x-lucide-plus class="size-3.5" /></button>
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <div class="grid gap-3 sm:grid-cols-[150px_1fr]">
                                    <div>
                                        <label :for="`op${i}-disc`" class="{{ $small }}">Descuento (S/)</label>
                                        <input :id="`op${i}-disc`" :name="`options[${i}][discount]`" x-model="d.discount" inputmode="decimal" placeholder="0" class="{{ $input }}">
                                    </div>
                                    <div>
                                        <label :for="`op${i}-note`" class="{{ $small }}">Nota para el cliente (opcional)</label>
                                        <input :id="`op${i}-note`" :name="`options[${i}][note]`" x-model="d.note" maxlength="300" placeholder="Ej.: incluye sesión pre-boda" class="{{ $input }}">
                                    </div>
                                </div>
                            </div>

                            <aside class="self-start rounded-xl bg-elevated p-4" aria-live="polite">
                                <p class="text-xs text-muted">Total de esta alternativa</p>
                                <p class="mt-1 font-display text-3xl font-bold tabular-nums text-primary" x-text="totals(d) ? money(totals(d).total) : '—'"></p>
                                <p x-show="pkg(d)?.regularPriceCents > pkg(d)?.priceCents" class="text-xs text-muted line-through" x-text="money(pkg(d)?.regularPriceCents ?? 0)"></p>
                                <template x-if="totals(d)">
                                    <dl class="mt-3 space-y-1 text-xs">
                                        <div x-show="totals(d).extrasTotal > 0" class="flex justify-between"><dt class="text-muted">Extras</dt><dd class="tabular-nums" x-text="money(totals(d).extrasTotal)"></dd></div>
                                        <div x-show="totals(d).discount > 0" class="flex justify-between"><dt class="text-muted">Descuento</dt><dd class="tabular-nums" x-text="'−' + money(totals(d).discount)"></dd></div>
                                        <div class="flex justify-between"><dt class="text-muted" x-text="`Adelanto (${totals(d).depositPercent} %)`"></dt><dd class="tabular-nums" x-text="money(totals(d).deposit)"></dd></div>
                                    </dl>
                                </template>
                                <p x-show="discountTooBig(d)" class="mt-2 text-xs text-danger">El descuento supera el precio.</p>
                                <p x-show="optionError(i, 'discount')" x-text="optionError(i, 'discount')" class="mt-2 text-xs text-danger"></p>
                            </aside>
                        </div>
                    </section>
                </template>
            </section>
        </div>

        {{-- Resumen fijo --}}
        <aside class="xl:sticky xl:top-6 xl:self-start">
            <div class="rounded-2xl border border-primary/30 bg-gradient-to-b from-primary/10 to-surface p-5">
                <h2 class="font-display text-xl font-bold">Resumen</h2>
                <p class="mt-1 text-xs text-muted" x-text="client && mode === 'buscar' ? client.fullName : (mode === 'nuevo' ? 'Cliente nuevo' : 'Sin cliente elegido')"></p>
                <ul class="mt-4 space-y-3">
                    <template x-for="(d, i) in drafts" :key="d.key">
                        <li class="flex items-start justify-between gap-3 text-sm">
                            <span class="min-w-0">
                                <span class="block truncate font-medium" x-text="d.label || `Opción ${i + 1}`"></span>
                                <span class="block truncate text-xs text-muted" x-text="packageName(d)"></span>
                            </span>
                            <span class="shrink-0 font-semibold tabular-nums text-primary" x-text="totals(d) ? money(totals(d).total) : '—'"></span>
                        </li>
                    </template>
                </ul>
                <button type="submit" class="{{ Ui::panelButton('primary', 'mt-6 w-full py-3') }}"><x-lucide-file-text class="size-4" aria-hidden="true" /> Crear cotización</button>
                <p class="mt-3 text-xs text-muted">Al crearla podrás enviarla por WhatsApp. Los precios se toman del catálogo vigente.</p>
            </div>
        </aside>
    </form>
@endsection
