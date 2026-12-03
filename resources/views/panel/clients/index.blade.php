{{--
    Directorio de clientes (SPEC cap. 36.2): búsqueda flexible (nombre sin
    tildes, DNI o teléfono parcial, correo o código Cliente AK) y una fila
    por persona, con su código Cliente AK si ya lo tiene. La
    búsqueda es un formulario GET: queda en la URL. Traslado de ClientsView.tsx.
--}}
@extends('layouts.panel', ['title' => 'Clientes'])

@section('content')
    <x-panel.page-title title="Clientes" description="Una ficha por persona con todas sus cotizaciones, reservas y pagos.">
        <x-slot:actions>
            <a href="{{ route('panel.reservations.create') }}" class="{{ \App\Support\Ui::panelButton('outline') }}"><x-lucide-calendar-check class="size-4" aria-hidden="true" /> Registrar contratación</a>
            <a href="{{ route('panel.clients.create') }}" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nuevo cliente</a>
        </x-slot:actions>
    </x-panel.page-title>

    <form method="GET" role="search" class="mb-6 flex max-w-xl gap-2">
        <label for="q" class="sr-only">Buscar cliente</label>
        <input id="q" name="q" value="{{ $query }}" placeholder="Nombre, WhatsApp, DNI o correo" class="{{ \App\Support\Ui::PANEL_INPUT }}">
        <button type="submit" class="{{ \App\Support\Ui::panelButton('outline') }}"><x-lucide-search class="size-4" aria-hidden="true" /> Buscar</button>
    </form>

    @if ($clients->isEmpty())
        <x-panel.empty-state :title="$query ? 'Nadie coincide con esa búsqueda' : 'Aún no hay clientes'">
            {{ $query ? 'Prueba con una sola palabra del nombre o con parte del número.' : 'Se crean solos con cada solicitud de la web.' }}
        </x-panel.empty-state>
    @else
        <ul class="divide-y divide-border overflow-hidden rounded-2xl border border-border">
            @foreach ($clients as $c)
                <li>
                    <a href="{{ route('panel.clients.show', $c) }}" class="flex items-center gap-4 bg-surface p-4 hover:bg-elevated">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="truncate font-medium">{{ $c->full_name }}</span>
                                @if ($c->client_code)<span class="rounded-md bg-primary/15 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-primary">{{ $c->client_code }}</span>@endif
                                <x-panel.segment-badge :segment="$c->stats['segment']" />
                            </div>
                            <p class="mt-1 truncate text-sm text-muted">{{ $c->phone }}{{ $c->email ? ' · '.$c->email : '' }}</p>
                        </div>
                        <div class="hidden shrink-0 text-right text-xs text-muted sm:block">
                            <p>{{ $c->stats['quotes'] }} cotiz. · {{ $c->stats['reservations'] }} reservas</p>
                            @if ($c->stats['lastActivity'])<p class="mt-0.5">Última: {{ \App\Support\Ui::date($c->stats['lastActivity']) }}</p>@endif
                        </div>
                        <x-lucide-chevron-right class="size-5 shrink-0 text-muted" aria-hidden="true" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
