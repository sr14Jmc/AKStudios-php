{{--
    Ficha 360° del cliente (SPEC cap. 9.5 y 36.2): datos, totales económicos,
    cotizaciones, reservas y galerías en un solo lugar, y aviso de posibles duplicados
    (mismo teléfono) para que el equipo decida; nunca se fusionan solos.
    Traslado de ClientDetailView.tsx.
--}}
@extends('layouts.panel', ['title' => $client->full_name])
@use('App\Support\Ui')

@section('content')
    @php $s = $client->stats; @endphp
    <x-panel.page-title :title="$client->full_name">
        <x-slot:back><x-panel.back-link :href="route('panel.clients')">Clientes</x-panel.back-link></x-slot:back>
        <x-slot:actions>
            <a href="{{ \App\Domain\Contact::whatsappUrl($client->phone, 'Hola '.explode(' ', $client->full_name)[0].', te escribimos de AK JhamilMc Studios.') }}" target="_blank" rel="noopener noreferrer" class="{{ Ui::panelButton() }}"><x-lucide-message-circle class="size-4" aria-hidden="true" /> WhatsApp</a>
            <a href="{{ route('panel.reservations.create', ['cliente' => $client->id]) }}" class="{{ Ui::panelButton('outline') }}"><x-lucide-calendar-check class="size-4" aria-hidden="true" /> Registrar contratación</a>
            <a href="{{ route('panel.quotes.create', ['cliente' => $client->id]) }}" class="{{ Ui::panelButton('outline') }}"><x-lucide-file-plus class="size-4" aria-hidden="true" /> Cotizar</a>
            <a href="{{ route('panel.clients.edit', $client) }}" class="{{ Ui::panelButton('outline') }}"><x-lucide-pencil class="size-4" aria-hidden="true" /> Editar</a>
        </x-slot:actions>
    </x-panel.page-title>
    <div class="-mt-6 mb-8"><x-panel.segment-badge :segment="$s['segment']" /></div>

    @if ($duplicates->isNotEmpty())
        <div class="mb-6 rounded-xl border border-warning/40 bg-warning/10 p-4 text-sm" role="status">
            <p class="font-semibold">Posible duplicado: otra ficha tiene el mismo teléfono.</p>
            <ul class="mt-1">
                @foreach ($duplicates as $d)
                    <li><a href="{{ route('panel.clients.show', $d) }}" class="text-primary hover:underline">{{ $d->full_name }}</a>
                        <span class="text-muted">· {{ $d->stats['quotes'] }} cotiz. · {{ $d->stats['reservations'] }} reservas</span></li>
                @endforeach
            </ul>
        </div>
    @endif

    <dl class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach (['Contratado' => Ui::soles($contractedCents), 'Cobrado' => Ui::soles($paidCents), 'Saldo pendiente' => Ui::soles($balanceCents), 'Solicitudes' => "{$s['quotes']} cotiz. · {$s['reservations']} reservas"] as $label => $value)
            <div class="rounded-2xl border border-border bg-surface p-4">
                <dt class="text-xs text-muted">{{ $label }}</dt>
                <dd class="mt-1 font-display text-xl font-bold tabular-nums">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_360px]">
        <div class="min-w-0 space-y-6">
            <x-panel.card title="Reservas">
                @if ($reservations->isEmpty())
                    <p class="text-sm text-muted">Sin reservas todavía. Si ya contrató, usa <a href="{{ route('panel.reservations.create', ['cliente' => $client->id]) }}" class="text-primary hover:underline">Registrar contratación</a>.</p>
                @else
                    <ul class="divide-y divide-border">
                        @foreach ($reservations as $r)
                            <li><a href="{{ route('panel.reservations.show', $r) }}" class="flex items-center justify-between gap-3 py-3 hover:text-primary">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">{{ $r->service_name ?? $r->service_id }}{{ $r->package_name ? ' · '.$r->package_name : '' }}</span>
                                    <span class="block truncate text-xs text-muted">{{ $r->code }} · {{ Ui::date($r->event_date) }} · {{ isset($r->pricing['totalCents']) ? Ui::soles($r->pricing['totalCents']) : 'sin precio' }}</span>
                                </span>
                                <x-panel.status-badge :status="$r->status" />
                            </a></li>
                        @endforeach
                    </ul>
                @endif
            </x-panel.card>
            <x-panel.card title="Cotizaciones">
                @if ($quotes->isEmpty())
                    <p class="text-sm text-muted">Sin cotizaciones.</p>
                @else
                    <ul class="divide-y divide-border">
                        @foreach ($quotes as $q)
                            <li><a href="{{ route('panel.quotes.show', $q) }}" class="flex items-center justify-between gap-3 py-3 hover:text-primary">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">{{ $q->snapshot['packageName'] ?? 'Propuesta a medida' }}</span>
                                    <span class="block truncate text-xs text-muted">{{ $q->code }} · {{ Ui::date($q->event_date) }}{{ isset($q->snapshot['totalCents']) ? ' · '.Ui::soles($q->snapshot['totalCents']) : '' }}{{ isset($convertedQuoteIds[$q->id]) ? ' · convertida' : '' }}</span>
                                </span>
                                <x-panel.status-badge :status="$q->status" />
                            </a></li>
                        @endforeach
                    </ul>
                @endif
            </x-panel.card>
            <x-panel.card title="Galerías">
                @php $galleries = app(\App\Services\GalleryService::class)->list(null, $client->id); @endphp
                @if ($galleries->isNotEmpty())
                    <ul class="mb-4 divide-y divide-border">
                        @foreach ($galleries as $g)
                            <li><a href="{{ route('panel.galleries.show', $g) }}" class="flex items-center justify-between gap-3 py-3 hover:text-primary">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">{{ $g->title }}</span>
                                    <span class="block truncate text-xs text-muted">{{ $g->reservation?->code ?? 'Sin reserva' }} · {{ $g->counts['prueba'] }} fotos · {{ $g->counts['picked'] }} elegidas</span>
                                </span>
                                <x-panel.gallery-status :status="$g->status" />
                            </a></li>
                        @endforeach
                    </ul>
                @else
                    <p class="mb-4 text-sm text-muted">Sin galerías.</p>
                @endif
                <a href="{{ route('panel.galleries.create', ['cliente' => $client->id]) }}" class="{{ Ui::panelButton('outline') }}"><x-lucide-images class="size-4" aria-hidden="true" /> Nueva galería</a>
            </x-panel.card>
        </div>
        <div class="space-y-6 xl:self-start">
        <x-panel.card title="Cliente AK">
            @if ($client->client_code)
                <p class="font-mono text-2xl font-bold tracking-wider text-primary">{{ $client->client_code }}</p>
                <p class="mt-1 text-xs text-muted">Su código personal del programa de beneficios. Quien contrate mencionándolo recibe 5 % de descuento; {{ explode(' ', $client->full_name)[0] }} gana 10 % por recomendación antes de su evento (hasta 2), si su contrato incluye el programa.</p>
                <h3 class="mt-4 text-xs font-semibold uppercase tracking-[0.2em] text-muted">Recomendaciones · {{ $referrals->count() }}</h3>
                @if ($referrals->isEmpty())
                    <p class="mt-1 text-sm text-muted">Nadie ha cotizado ni reservado con su código todavía.</p>
                @else
                    <ul class="mt-1 divide-y divide-border text-sm">
                        @foreach ($referrals as $ref)
                            <li><a href="{{ $ref['url'] }}" class="flex items-center justify-between gap-2 py-2 hover:text-primary">
                                <span class="min-w-0 truncate">{{ $ref['name'] }} <span class="text-xs text-muted">· {{ $ref['code'] }}</span></span>
                                <x-panel.status-badge :status="$ref['status']" />
                            </a></li>
                        @endforeach
                    </ul>
                @endif
            @else
                <p class="text-sm text-muted">Aún no tiene código. Se asigna solo con su primer pago (o al preparar su contrato), como dice el contrato.</p>
                <form method="POST" action="{{ route('panel.clients.code', $client) }}" class="mt-3">
                    @csrf
                    <button type="submit" class="{{ Ui::panelButton('outline') }}"><x-lucide-badge-check class="size-4" aria-hidden="true" /> Asignar código ahora</button>
                </form>
            @endif
        </x-panel.card>
        <x-panel.card title="Datos">
            <x-panel.detail-list :items="['WhatsApp' => $client->phone, 'Correo' => $client->email, 'DNI / documento' => $client->document_id, 'Cliente desde' => Ui::dateTime($client->created_at)]" />
            @if ($client->notes)
                <div class="mt-5 rounded-xl bg-elevated p-4 text-sm">
                    <p class="mb-1 text-xs text-muted">Notas internas</p>
                    <p class="whitespace-pre-line">{{ $client->notes }}</p>
                </div>
            @endif
        </x-panel.card>
        </div>
    </div>
@endsection
