{{--
    Registrar contratación (Panel → Reservas → Registrar contratación): para
    clientes que ya contrataron por WhatsApp, por teléfono o en el estudio,
    sin pasar por una cotización. En una sola pantalla:
    1. Cliente: del directorio (búsqueda) o nuevo (se crea su ficha).
    2. Servicio y fecha.
    3. Precio y pago: cuánto se acordó, cuánto dio de adelanto y cuánto falta.
    Lógica en resources/js/panel.js (directReservation); las reglas, en
    ReservationService::createDirect.
--}}
@extends('layouts.panel', ['title' => 'Registrar contratación'])
@use('App\Support\Ui')
@use('App\Domain\Payments')

@section('content')
    @php
        $input = Ui::PANEL_INPUT;
        $config = [
            'searchUrl' => route('panel.clients.search'),
            'packages' => $packages->map(fn ($p) => ['id' => $p->id, 'categoryId' => $p->category_id, 'name' => $p->name.($p->active ? '' : ' (oculto en la web)'), 'priceCents' => $p->price_cents])->values(),
            'client' => $client ? ['id' => $client->id, 'fullName' => $client->full_name, 'phone' => $client->phone, 'email' => $client->email] : (old('clientId') ? ['id' => old('clientId'), 'fullName' => old('clientName'), 'phone' => '', 'email' => ''] : null),
            'old' => [
                'clientMode' => old('clientMode'), 'serviceId' => old('serviceId', ''), 'packageId' => old('packageId', ''),
                'total' => old('total', ''), 'deposit' => old('deposit', ''), 'status' => old('status', 'confirmada'), 'override' => (bool) old('override'),
            ],
        ];
        $err = fn (string $f) => $errors->first($f);
    @endphp

    <x-panel.page-title title="Registrar contratación" description="Para clientes que ya contrataron por WhatsApp, por teléfono o en el estudio. Sin cotización: anotas lo acordado y lo que te pagaron, y listo.">
        <x-slot:back><x-panel.back-link :href="$client ? route('panel.clients.show', $client) : route('panel.reservations')">{{ $client ? $client->full_name : 'Reservas' }}</x-panel.back-link></x-slot:back>
    </x-panel.page-title>

    <form method="POST" action="{{ route('panel.reservations.store') }}" novalidate class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_320px]" x-data="directReservation(@js($config))">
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
                    <x-panel.field label="WhatsApp" name="phone" type="tel" placeholder="+51 9…" hint="Si ese número ya tiene ficha, se usa la misma." />
                    <x-panel.field label="Correo (opcional)" name="email" type="email" />
                </div>
            </x-panel.card>

            {{-- 2. Servicio y fecha --}}
            <x-panel.card title="2. Servicio y fecha">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-panel.field label="Servicio" name="serviceId">
                        <select id="field-serviceId" name="serviceId" x-model="serviceId" @change="packageId = ''" class="{{ $input }}">
                            <option value="">Elige…</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}{{ $c->active ? '' : ' (oculto en la web)' }}</option>
                            @endforeach
                        </select>
                    </x-panel.field>
                    <x-panel.field label="Paquete (opcional)" name="packageId">
                        <select id="field-packageId" name="packageId" x-model="packageId" @change="choosePackage()" :disabled="!serviceId" class="{{ $input }}">
                            <option value="">A medida / sin paquete</option>
                            <template x-for="p in servicePackages" :key="p.id">
                                <option :value="p.id" x-text="`${p.name} · ${money(p.priceCents)}`" :selected="p.id === packageId"></option>
                            </template>
                        </select>
                    </x-panel.field>
                    <x-panel.field label="Qué contrató (opcional)" name="detail" class="sm:col-span-2" maxlength="120"
                        placeholder="Ej.: Fotos + video de la fiesta, 4 horas" hint="Se muestra como nombre del paquete si no elegiste uno; si elegiste, queda como nota." />
                    <x-panel.field label="Fecha del evento" name="eventDate" type="date" />
                    <x-panel.field label="Hora (opcional)" name="startTime" type="time" />
                    <x-panel.field label="Lugar (opcional)" name="location" class="sm:col-span-2" maxlength="160" />
                    <x-panel.field label="Notas internas (opcional)" name="notes" class="sm:col-span-2">
                        <textarea id="field-notes" name="notes" rows="2" maxlength="1000" class="{{ $input }}">{{ old('notes') }}</textarea>
                    </x-panel.field>
                    <label class="flex items-start gap-3 text-sm sm:col-span-2">
                        <input type="checkbox" name="override" value="1" x-model="override" class="mt-0.5 size-4 shrink-0 accent-[var(--ak-primary)]">
                        <span><strong class="block">Registrar aunque el día esté lleno, bloqueado o ya haya pasado</strong>
                            <span class="text-muted">Por ejemplo, un contrato antiguo que quieres tener en el sistema, o un segundo evento el mismo día.</span></span>
                    </label>
                </div>
            </x-panel.card>

            {{-- 3. Precio y pago --}}
            <x-panel.card title="3. Precio y pago">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-panel.field label="Precio acordado (S/)" name="total" hint="El total que pagará el cliente.">
                        <input id="field-total" name="total" x-model="total" inputmode="decimal" placeholder="Ej.: 1800" class="{{ $input }}" @if ($err('total')) aria-invalid="true" @endif>
                    </x-panel.field>
                    <x-panel.field label="Adelanto recibido (S/)" name="deposit" hint="Déjalo vacío si aún no te pagó. Si pagó todo, escribe el total.">
                        <input id="field-deposit" name="deposit" x-model="deposit" inputmode="decimal" placeholder="Ej.: 500" class="{{ $input }}" @if ($err('deposit')) aria-invalid="true" @endif>
                    </x-panel.field>
                </div>

                <div x-show="paidCents > 0" x-cloak class="mt-4 grid gap-4 rounded-xl bg-elevated p-4 sm:grid-cols-3">
                    <x-panel.field label="Fecha del pago" name="paidOn" type="date" :value="$today" :max="$today" />
                    <x-panel.field label="Medio" name="method">
                        <select id="field-method" name="method" class="{{ $input }}">
                            @foreach (Payments::METHOD_LABELS as $value => $label)
                                <option value="{{ $value }}" @selected(old('method', 'yape') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-panel.field>
                    <x-panel.field label="N.º de operación (opcional)" name="operationNumber" maxlength="60" />
                </div>

                <fieldset class="mt-5">
                    <legend class="mb-2 text-sm font-medium">Estado de la fecha</legend>
                    <div class="flex flex-wrap gap-2">
                        @foreach (['confirmada' => 'Confirmada', 'pendiente' => 'Pendiente de confirmación'] as $value => $label)
                            <label class="cursor-pointer rounded-full border px-4 py-1.5 text-sm" :class="status === '{{ $value }}' ? 'border-primary bg-primary text-on-primary' : 'border-border text-text/80 hover:border-primary/60'">
                                <input type="radio" name="status" value="{{ $value }}" x-model="status" class="sr-only"> {{ $label }}
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-2 text-xs text-muted">Confirmada: la fecha queda separada en el calendario.</p>
                </fieldset>
            </x-panel.card>
        </div>

        {{-- Resumen fijo --}}
        <aside class="xl:sticky xl:top-6 xl:self-start">
            <div class="rounded-2xl border border-primary/30 bg-gradient-to-b from-primary/10 to-surface p-5" aria-live="polite">
                <h2 class="font-display text-xl font-bold">Resumen</h2>
                <p class="mt-1 truncate text-xs text-muted" x-text="client && mode === 'buscar' ? client.fullName : (mode === 'nuevo' ? 'Cliente nuevo' : 'Sin cliente elegido')"></p>
                <dl class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Precio acordado</dt><dd class="font-semibold tabular-nums" x-text="totalCents !== null ? money(totalCents) : '—'"></dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-muted">Adelanto recibido</dt><dd class="font-semibold tabular-nums" x-text="money(paidCents)"></dd></div>
                    <div class="flex justify-between gap-3 border-t border-border pt-2"><dt class="font-medium">Falta pagar</dt>
                        <dd class="font-display text-2xl font-bold tabular-nums" :class="balance < 0 ? 'text-danger' : 'text-primary'" x-text="totalCents !== null ? money(Math.max(balance, 0)) : '—'"></dd></div>
                </dl>
                <p x-show="balance < 0" x-cloak class="mt-2 text-xs text-danger">El adelanto es mayor que el precio acordado.</p>
                <button type="submit" class="{{ Ui::panelButton('primary', 'mt-6 w-full py-3') }}"><x-lucide-calendar-check class="size-4" aria-hidden="true" /> Registrar contratación</button>
                <p class="mt-3 text-xs text-muted">Se crea la reserva con su código y, si hay adelanto, el pago queda registrado. Luego puedes sumar pagos, contrato y galería desde la reserva.</p>
            </div>
        </aside>
    </form>
@endsection
