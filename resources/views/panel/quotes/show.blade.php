{{--
    Detalle de una cotización: cliente y evento, alternativas con su desglose
    (o la opción única de una solicitud web), WhatsApp con un resumen listo,
    convertir en reserva, cambio de estado e historial.
    El PDF llega en la etapa 4. Traslado de QuoteDetailView.tsx.
--}}
@extends('layouts.panel', ['title' => $quote->code])
@use('App\Support\Ui')

@section('content')
    @php
        $isPanel = $quote->source === 'panel';
        $lines = collect($options)->map(fn ($o) => "• {$o['label']}: {$o['packageName']} — ".($o['totalCents'] === null ? 'precio por confirmar' : Ui::soles($o['totalCents'])));
        $message = implode("\n", array_merge([
            'Hola '.explode(' ', $quote->client_name)[0].', te escribimos de AK JhamilMc Studios 📸',
            "Te compartimos tu cotización {$quote->code} para tu ".mb_strtolower($quote->event_type).' del '.Ui::date($quote->event_date).':',
        ], $lines->all(), ['', 'Te adjuntamos el PDF con el detalle. Para separar tu fecha se requiere un adelanto. ¡Quedamos atentos!']));
        $whatsapp = \App\Domain\Contact::whatsappUrl($quote->client_phone, $message);
    @endphp

    <x-panel.page-title :title="$quote->code">
        <x-slot:back><x-panel.back-link :href="route('panel.quotes')">Cotizaciones</x-panel.back-link></x-slot:back>
        <x-slot:actions>
            @if (Route::has('panel.quotes.pdf'))
                <a href="{{ route('panel.quotes.pdf', $quote) }}" target="_blank" rel="noopener" class="{{ Ui::panelButton('outline') }}"><x-lucide-file-down class="size-4" aria-hidden="true" /> Ver PDF</a>
            @endif
            <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="{{ Ui::panelButton() }}"><x-lucide-message-circle class="size-4" aria-hidden="true" /> Enviar por WhatsApp</a>
        </x-slot:actions>
    </x-panel.page-title>
    <div class="-mt-6 mb-8 flex flex-wrap items-center gap-2">
        <x-panel.status-badge :status="$quote->status" />
        <span class="text-xs text-muted">{{ $isPanel ? 'Armada en el panel' : 'Solicitud web' }}</span>
    </div>

    @if (session('created'))
        <p class="mb-6 rounded-xl border border-success/40 bg-success/10 p-3 text-sm" role="status">Cotización creada. Abre el PDF, descárgalo y envíalo por WhatsApp junto con el mensaje (botón de arriba).</p>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_360px]">
        <div class="min-w-0 space-y-6">
            <div class="grid gap-6 lg:grid-cols-2">
                <x-panel.card title="Cliente">
                    @if ($quote->client_id && Route::has('panel.clients.show'))
                        <x-slot:actions><a href="{{ route('panel.clients.show', $quote->client_id) }}" class="text-sm text-primary hover:underline">Ver ficha</a></x-slot:actions>
                    @endif
                    <x-panel.detail-list :items="['Nombre' => $quote->client_name, 'WhatsApp' => $quote->client_phone, 'Correo' => $quote->client_email, ($isPanel ? 'Creada' : 'Recibida') => Ui::dateTime($quote->created_at)]" />
                </x-panel.card>
                <x-panel.card title="Evento">
                    <x-panel.detail-list :items="['Tipo' => $quote->event_type, 'Fecha' => Ui::date($quote->event_date), 'Lugar' => $quote->location, 'Invitados aprox.' => $quote->guests, 'Recomendado por' => \App\Models\Client::referrerLabel($quote->referral_code), 'Válida hasta' => $quote->valid_until ? Ui::date($quote->valid_until) : null]" />
                </x-panel.card>
            </div>

            @if ($quote->notes)
                <div class="rounded-2xl border border-border bg-surface p-4 text-sm">
                    <p class="mb-1 text-xs text-muted">{{ $isPanel ? 'Notas del pedido' : 'Notas del cliente' }}</p>
                    <p class="whitespace-pre-line">{{ $quote->notes }}</p>
                </div>
            @endif

            <section aria-labelledby="alternativas">
                <h2 id="alternativas" class="mb-3 text-base font-semibold">{{ count($options) > 1 ? 'Alternativas ('.count($options).')' : 'Lo que se cotizó' }}</h2>
                <div class="grid gap-4 {{ count($options) > 1 ? 'md:grid-cols-2' : '' }}">
                    @foreach ($options as $o)
                        @php $accepted = $quote->accepted_option_id !== null && $o['id'] === $quote->accepted_option_id; @endphp
                        <article class="rounded-2xl border bg-surface p-5 {{ $accepted ? 'border-primary' : 'border-border' }}">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold uppercase tracking-[0.15em] text-primary">{{ $o['label'] }}</p>
                                    <p class="mt-1 font-display text-lg font-bold">{{ $o['packageName'] }}</p>
                                </div>
                                @if ($accepted)<span class="rounded-full bg-primary px-2.5 py-1 text-xs font-bold text-on-primary">Aceptada</span>@endif
                            </div>
                            <dl class="mt-4 space-y-1.5 text-sm">
                                <div class="flex justify-between gap-4"><dt class="text-muted">Paquete</dt><dd class="tabular-nums">{{ $o['packagePriceCents'] === null ? '—' : Ui::soles($o['packagePriceCents']) }}</dd></div>
                                @foreach ($o['extras'] as $e)
                                    <div class="flex justify-between gap-4 text-text/80"><dt>{{ $e['name'] }} × {{ $e['quantity'] }}</dt><dd class="tabular-nums">{{ Ui::soles($e['unitPriceCents'] * $e['quantity']) }}</dd></div>
                                @endforeach
                                @if ($o['discountCents'] > 0)
                                    <div class="flex justify-between gap-4 text-primary"><dt>Descuento</dt><dd class="tabular-nums">−{{ Ui::soles($o['discountCents']) }}</dd></div>
                                @endif
                                <div class="flex justify-between gap-4 border-t border-border pt-2 font-semibold"><dt>Total</dt><dd class="font-display text-xl tabular-nums text-primary">{{ $o['totalCents'] === null ? '—' : Ui::soles($o['totalCents']) }}</dd></div>
                                @if ($o['depositCents'] !== null)
                                    <div class="flex justify-between gap-4 text-muted"><dt>Adelanto ({{ $o['depositPercent'] }} %)</dt><dd class="tabular-nums">{{ Ui::soles($o['depositCents']) }}</dd></div>
                                @endif
                            </dl>
                            @if (! empty($o['note']))<p class="mt-3 text-xs italic text-muted">{{ $o['note'] }}</p>@endif
                        </article>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-muted">Precios calculados por el sistema con el catálogo del día en que se {{ $isPanel ? 'creó' : 'recibió' }}; no cambian aunque el catálogo cambie.</p>
            </section>
        </div>

        <div class="space-y-6">
            @if ($reservation)
                <x-panel.card title="Reserva">
                    <p class="text-sm text-muted">Esta cotización ya se convirtió en la reserva {{ $reservation->code }}.</p>
                    <a href="{{ route('panel.reservations.show', $reservation) }}" class="{{ Ui::panelButton('primary', 'mt-4 w-full') }}">Abrir la reserva</a>
                </x-panel.card>
            @elseif (\App\Domain\RequestStatus::canConvertQuote($quote->status))
                <x-panel.card title="Convertir en reserva">
                    @include('panel.quotes.convert-form')
                </x-panel.card>
            @endif
            <x-panel.card title="Cambiar estado">
                <x-panel.status-changer :action="route('panel.quotes.status', $quote)" :options="\App\Domain\RequestStatus::nextQuote($quote->status)" />
            </x-panel.card>
            <x-panel.card title="Historial">
                <x-panel.event-timeline :events="$events" />
            </x-panel.card>
        </div>
    </div>
@endsection
