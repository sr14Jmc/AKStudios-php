{{--
    Detalle de una reserva: cliente (con enlace a su ficha), evento, pagos,
    precio acordado, cambio de estado e historial. Confirmar la reserva es una
    decisión del equipo. Contrato y galería llegan en las etapas 4 y 5.
    Traslado de ReservationDetailView.tsx, PaymentsCard.tsx, PaymentForm.tsx,
    VoidPaymentButton.tsx y PricingForm.tsx.
--}}
@extends('layouts.panel', ['title' => $r->code])
@use('App\Support\Ui')
@use('App\Domain\Payments')

@section('content')
    @php
        $input = Ui::PANEL_INPUT;
        $whatsapp = \App\Domain\Contact::whatsappUrl($r->client_phone, 'Hola '.explode(' ', $r->client_name)[0].", te escribimos de AK JhamilMc Studios sobre tu solicitud de reserva {$r->code}.");
        $p = $payments;
        $pricing = $r->pricing;
        $tone = [
            'sin_precio' => 'bg-elevated text-muted', 'pendiente' => 'bg-warning/15 text-warning', 'parcial' => 'bg-primary/15 text-primary',
            'pagado' => 'bg-success/15 text-success', 'saldo_a_favor' => 'bg-sky-400/15 text-sky-300',
        ];
        $money = fn (?int $c) => $c === null ? '—' : Ui::soles($c);
    @endphp

    <x-panel.page-title :title="$r->code">
        <x-slot:back><x-panel.back-link :href="route('panel.reservations')">Reservas</x-panel.back-link></x-slot:back>
        <x-slot:actions>
            <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="{{ Ui::panelButton() }}"><x-lucide-message-circle class="size-4" aria-hidden="true" /> Escribir por WhatsApp</a>
        </x-slot:actions>
    </x-panel.page-title>
    <div class="-mt-6 mb-8"><x-panel.status-badge :status="$r->status" /></div>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_360px]">
        <div class="min-w-0 space-y-6">
            <x-panel.card title="Cliente">
                @if ($r->client_id && Route::has('panel.clients.show'))
                    <x-slot:actions><a href="{{ route('panel.clients.show', $r->client_id) }}" class="text-sm text-primary hover:underline">Ver ficha</a></x-slot:actions>
                @endif
                <x-panel.detail-list :items="['Nombre' => $r->client_name, 'WhatsApp' => $r->client_phone, 'Correo' => $r->client_email, 'Recibida' => Ui::dateTime($r->created_at)]" />
            </x-panel.card>

            <x-panel.card title="Evento">
                <x-panel.detail-list :items="[
                    'Servicio' => $r->service_name ?? $r->service_id,
                    'Paquete' => $r->package_name ?? 'Aún no lo decide',
                    'Vale canjeado' => $r->voucher_code
                        ? $r->voucher_code.(($vd = \App\Models\Voucher::query()->where('code', $r->voucher_code)->value('description')) ? ' · '.$vd : '')
                        : null,
                    'Recomendado por' => \App\Models\Client::referrerLabel($r->referral_code),
                    'Fecha' => Ui::date($r->event_date),
                    'Hora aprox.' => $r->start_time ?? 'Por definir',
                    'Lugar' => $r->location,
                    'Invitados aprox.' => $r->guests,
                ]" />
                @if ($r->notes)
                    <div class="mt-5 rounded-xl bg-elevated p-4 text-sm">
                        <p class="mb-1 text-xs text-muted">Idea del cliente</p>
                        <p class="whitespace-pre-line">{{ $r->notes }}</p>
                    </div>
                @endif
                @if ($r->quote_id)
                    <p class="mt-4 text-sm"><a href="{{ route('panel.quotes.show', $r->quote_id) }}" class="text-primary hover:underline">Ver la cotización de origen</a></p>
                @endif
            </x-panel.card>

            {{-- Pagos --}}
            <x-panel.card title="Pagos" id="pagos" class="scroll-mt-24">
                <x-slot:actions><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $tone[$p['status']] }}">{{ Payments::STATUS_LABELS[$p['status']] }}</span></x-slot:actions>
                <dl class="grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
                    @foreach (['Acordado' => $p['totalCents'], 'Adelanto requerido' => $p['depositCents'], 'Cobrado' => $p['netCents'], 'Saldo' => $p['balanceCents']] as $label => $value)
                        <div class="rounded-xl bg-elevated p-3"><dt class="text-xs text-muted">{{ $label }}</dt><dd class="mt-0.5 font-semibold tabular-nums">{{ $money($value) }}</dd></div>
                    @endforeach
                </dl>
                @if ($p['depositMet'] === false)<p class="mt-3 text-xs text-warning">Aún no se cubre el adelanto requerido.</p>@endif

                @if ($p['movements']->isNotEmpty())
                    <ul class="mt-5 divide-y divide-border text-sm">
                        @foreach ($p['movements'] as $m)
                            <li class="py-3">
                                <div class="flex flex-wrap items-baseline justify-between gap-2 {{ $m->voided_at ? 'text-muted line-through' : '' }}">
                                    <span>
                                        {{ Payments::KIND_LABELS[$m->kind] }} · {{ Payments::METHOD_LABELS[$m->method] ?? $m->method }} · {{ Ui::date($m->paid_on) }}
                                        @if ($m->operation_number)<span class="text-muted"> · Op. {{ $m->operation_number }}</span>@endif
                                    </span>
                                    <span class="font-semibold tabular-nums {{ $m->kind === 'reembolso' ? 'text-danger' : '' }}">{{ $m->kind === 'reembolso' ? '−' : '' }}{{ Ui::soles($m->amount_cents) }}</span>
                                </div>
                                <p class="mt-0.5 text-xs text-muted">{{ $m->user?->name ?? '—' }}{{ $m->note ? ' · '.$m->note : '' }}{{ $m->voided_at ? ' · Anulado: '.$m->void_reason : '' }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1">
                                    {{-- Constancia en PDF (también de los anulados, marcada como ANULADO). --}}
                                    <a href="{{ route('panel.payments.receipt', $m) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs text-primary hover:underline">
                                        <x-lucide-file-down class="size-3.5" aria-hidden="true" /> Constancia PDF
                                    </a>
                                @if (! $m->voided_at)
                                    <div x-data="{ open: false }">
                                        <button type="button" x-show="!open" @click="open = true" class="text-xs text-danger hover:underline">Anular</button>
                                        <form x-cloak x-show="open" method="POST" action="{{ route('panel.payments.void', $m) }}" class="mt-2 flex flex-wrap items-center gap-2">
                                            @csrf
                                            @method('PUT')
                                            <label for="reason-{{ $m->id }}" class="sr-only">Motivo de la anulación</label>
                                            <input id="reason-{{ $m->id }}" name="reason" placeholder="Motivo de la anulación" maxlength="300" required minlength="3" class="{{ $input }} min-w-0 flex-1 py-1.5 text-sm">
                                            <button type="submit" class="{{ Ui::panelButton('danger', 'py-1.5') }}">Confirmar</button>
                                            <button type="button" @click="open = false" class="text-xs text-muted hover:text-text">Cancelar</button>
                                        </form>
                                    </div>
                                @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($errors->has('reason'))<p class="mt-2 text-sm text-danger">{{ $errors->first('reason') }}</p>@endif

                <div class="mt-5 border-t border-border pt-5">
                    <h3 class="mb-3 text-sm font-semibold">Registrar pago o reembolso</h3>
                    <form method="POST" action="{{ route('panel.reservations.payments.store', $r) }}" novalidate class="space-y-3">
                        @csrf
                        <input type="hidden" name="idempotencyKey" value="{{ old('idempotencyKey', $paymentKey) }}">
                        <div class="grid grid-cols-2 gap-3">
                            <x-panel.field label="Tipo" name="kind">
                                <select id="field-kind" name="kind" class="{{ $input }}">
                                    @foreach (Payments::KIND_LABELS as $value => $label)
                                        <option value="{{ $value }}" @selected(old('kind', 'pago') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </x-panel.field>
                            <x-panel.field label="Importe (S/)" name="amount" inputmode="decimal" :value="$suggested" placeholder="435" />
                            <x-panel.field label="Fecha del pago" name="paidOn" type="date" :value="$today" :max="$today" />
                            <x-panel.field label="Medio" name="method">
                                <select id="field-method" name="method" class="{{ $input }}">
                                    @foreach (Payments::METHOD_LABELS as $value => $label)
                                        <option value="{{ $value }}" @selected(old('method', 'yape') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </x-panel.field>
                            <x-panel.field label="N.º de operación" name="operationNumber" maxlength="60" />
                            <x-panel.field label="Nota" name="note" maxlength="300" />
                        </div>
                        <button type="submit" class="{{ Ui::panelButton('primary', 'w-full') }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Registrar movimiento</button>
                    </form>
                </div>
            </x-panel.card>
        </div>

        <div class="space-y-6">
            <x-panel.card title="Precio acordado">
                @if ($pricing)
                    <dl class="mb-4 space-y-1 text-sm">
                        <div class="flex justify-between"><dt class="text-muted">{{ $pricing['packageName'] ?? 'Precio base' }}</dt><dd class="tabular-nums">{{ Ui::soles($pricing['basePriceCents']) }}</dd></div>
                        @foreach ($pricing['extras'] ?? [] as $e)
                            <div class="flex justify-between text-text/80"><dt>{{ $e['name'] }} × {{ $e['quantity'] }}</dt><dd class="tabular-nums">{{ Ui::soles($e['unitPriceCents'] * $e['quantity']) }}</dd></div>
                        @endforeach
                        @if ($pricing['discountCents'] > 0)
                            <div class="flex justify-between text-text/80"><dt>Descuento</dt><dd class="tabular-nums">−{{ Ui::soles($pricing['discountCents']) }}</dd></div>
                        @endif
                        @if ($pricing['surchargeCents'] > 0)
                            <div class="flex justify-between text-text/80"><dt>Recargo</dt><dd class="tabular-nums">+{{ Ui::soles($pricing['surchargeCents']) }}</dd></div>
                        @endif
                        <div class="flex justify-between border-t border-border pt-2 font-semibold"><dt>Total</dt><dd class="font-display text-lg tabular-nums text-primary">{{ Ui::soles($pricing['totalCents']) }}</dd></div>
                    </dl>
                @else
                    <p class="mb-4 text-sm text-muted">Esta solicitud llegó sin precio. Defínelo para poder controlar pagos y saldo.</p>
                @endif
                <form method="POST" action="{{ route('panel.reservations.pricing', $r) }}" novalidate class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <x-panel.field label="Precio base (S/)" name="basePrice" class="col-span-2" inputmode="decimal" placeholder="1800" :value="$pricing ? \App\Domain\Money::toInput($pricing['basePriceCents']) : ''" />
                        <x-panel.field label="Descuento (S/)" name="discount" inputmode="decimal" placeholder="0" :value="! empty($pricing['discountCents']) ? \App\Domain\Money::toInput($pricing['discountCents']) : ''" />
                        <x-panel.field label="Recargo (S/)" name="surcharge" inputmode="decimal" placeholder="0" :value="! empty($pricing['surchargeCents']) ? \App\Domain\Money::toInput($pricing['surchargeCents']) : ''" />
                        <x-panel.field label="Adelanto (%)" name="depositPercent" type="number" min="0" max="100" :value="$pricing['depositPercent'] ?? 50" />
                        <x-panel.field label="Motivo (opcional)" name="note" maxlength="300" :value="$pricing['note'] ?? ''" />
                    </div>
                    @if (! empty($pricing['extras']))
                        <p class="text-xs text-muted">Se mantienen los extras acordados: {{ collect($pricing['extras'])->map(fn ($e) => $e['name'].' × '.$e['quantity'])->join(', ') }}.</p>
                    @endif
                    <button type="submit" class="{{ Ui::panelButton('outline', 'w-full') }}"><x-lucide-save class="size-4" aria-hidden="true" /> {{ $pricing ? 'Actualizar precio' : 'Guardar precio' }}</button>
                </form>
            </x-panel.card>
            <x-panel.card title="Contrato" id="contrato" class="scroll-mt-24">
                @include('panel.contracts.card', ['contract' => $r->contract])
            </x-panel.card>
            <x-panel.card title="Mi Espacio AK" id="mi-espacio" class="scroll-mt-6">
                @php
                    $portalUrl = rtrim((string) config('app.url'), '/').'/mi-espacio-ak';
                    $portalMessage = 'Hola '.explode(' ', trim($r->client_name))[0].", puedes seguir tu reserva, pagos y galería en tu espacio privado:\n{$portalUrl}\n\nCódigo de reserva: {$r->code}\nWhatsApp: el número con el que reservaste (o solo sus últimos 4 dígitos).";
                @endphp
                <p class="mb-3 text-sm text-muted">El cliente entra con su código y su WhatsApp y ve el estado, sus pagos, su galería y este mensaje.</p>
                <form method="POST" action="{{ route('panel.reservations.clientMessage', $r) }}" class="space-y-3">
                    @csrf @method('PUT')
                    <x-panel.field label="Mensaje para el cliente" name="clientMessage" hint="Opcional. Ej.: «Tu sesión está confirmada. Nos vemos pronto.»">
                        <textarea id="field-clientMessage" name="clientMessage" rows="3" maxlength="500" class="{{ Ui::PANEL_INPUT }}">{{ old('clientMessage', $r->client_message) }}</textarea>
                    </x-panel.field>
                    <div class="flex flex-wrap gap-2">
                        <button type="submit" class="{{ Ui::panelButton('outline') }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar mensaje</button>
                        <a href="{{ \App\Domain\Contact::whatsappUrl($r->client_phone, $portalMessage) }}" target="_blank" rel="noreferrer" class="{{ Ui::panelButton() }}">
                            <x-lucide-message-circle class="size-4" aria-hidden="true" /> Enviar acceso por WhatsApp
                        </a>
                    </div>
                </form>
            </x-panel.card>
            <x-panel.card title="Galería">
                @php $galleries = app(\App\Services\GalleryService::class)->list($r->id); @endphp
                @if ($galleries->isNotEmpty())
                    <ul class="mb-4 divide-y divide-border">
                        @foreach ($galleries as $g)
                            <li><a href="{{ route('panel.galleries.show', $g) }}" class="flex items-center justify-between gap-3 py-2.5 hover:text-primary">
                                <span class="min-w-0"><span class="block truncate font-medium">{{ $g->title }}</span>
                                    <span class="block text-xs text-muted">{{ $g->counts['prueba'] }} fotos · {{ $g->counts['picked'] }} elegidas</span></span>
                                <x-panel.gallery-status :status="$g->status" />
                            </a></li>
                        @endforeach
                    </ul>
                @else
                    <form method="POST" action="{{ route('panel.galleries.store', $r) }}" novalidate class="space-y-3">
                        @csrf
                        <x-panel.field label="Título de la galería" name="title" :value="($r->package_name ?? $r->service_name ?? 'Sesión').' de '.explode(' ', $r->client_name)[0]" />
                        <x-panel.field label="Fotos que elige el cliente" name="selectionLimit" type="number" min="0" :value="0" hint="Las que incluye su paquete. 0 = sin límite." />
                        <button type="submit" class="{{ Ui::panelButton('primary', 'w-full') }}"><x-lucide-images class="size-4" aria-hidden="true" /> Crear galería</button>
                    </form>
                @endif
            </x-panel.card>
            <x-panel.card title="Entrega de videos" id="entrega" class="scroll-mt-6">
                @include('panel.reservations.delivery')
            </x-panel.card>
            <x-panel.card title="Cambiar estado">
                <x-panel.status-changer :action="route('panel.reservations.status', $r)" :options="\App\Domain\RequestStatus::nextReservation($r->status)" />
            </x-panel.card>
            <x-panel.card title="Historial">
                <x-panel.event-timeline :events="$events" />
            </x-panel.card>
        </div>
    </div>
@endsection
