{{--
    Resumen (pantalla principal del panel, SPEC cap. 36.1): qué requiere
    atención hoy y las últimas solicitudes que llegaron de la web.
    Los enlaces a cotizaciones, reservas y paquetes se activan cuando existen
    esas pantallas. Traslado de DashboardView.tsx.
--}}
@extends('layouts.panel', ['title' => 'Resumen'])

@section('content')
    @php
        $link = fn (string $route, array $params = []) => \Illuminate\Support\Facades\Route::has($route) ? route($route, $params) : null;
        $stats = [
            ['panel.quotes', ['estado' => 'en_revision'], 'Cotizaciones por revisar', $summary['quotesInReview'], 'file-text', true],
            ['panel.reservations', ['estado' => 'nueva'], 'Reservas nuevas', $summary['reservationsNew'], 'sparkles', true],
            ['panel.reservations', ['estado' => 'confirmada'], 'Eventos confirmados próximos', $summary['upcomingConfirmed'], 'calendar-check', false],
            ['panel.packages', [], 'Paquetes publicados', $summary['activePackages'], 'package', false],
        ];
    @endphp

    <x-panel.page-title :title="'Hola, '.explode(' ', $user->name)[0]" description="Esto es lo que requiere tu atención." />

    @if ($summary['pendingMembers'] > 0)
        <a href="{{ route('panel.team') }}" class="mb-6 flex items-center gap-3 rounded-2xl border border-warning/50 bg-warning/10 p-4 text-sm transition-colors hover:border-warning">
            <x-lucide-user-plus class="size-5 shrink-0 text-warning" aria-hidden="true" />
            <span>
                {{ $summary['pendingMembers'] === 1 ? '1 persona pidió acceso al panel.' : $summary['pendingMembers'].' personas pidieron acceso al panel.' }}
                <span class="font-medium text-warning underline">Revisar en Equipo</span>
            </span>
        </a>
    @endif

    {{-- Respaldo (solo administradores): avisa si falló o si tiene más de 2 días. --}}
    @if ($backup)
        @php
            $backupAt = isset($backup['at']) ? \Illuminate\Support\Carbon::parse($backup['at']) : null;
            $backupBad = $backup['ok'] === false || ! $backupAt || $backupAt->lt(now()->subHours(50));
        @endphp
        <div class="mb-6 flex items-start gap-3 rounded-2xl border p-4 text-sm {{ $backupBad ? 'border-danger/50 bg-danger/10' : 'border-border bg-surface' }}" role="{{ $backupBad ? 'alert' : 'status' }}">
            @if ($backupBad)
                <x-lucide-shield-alert class="size-5 shrink-0 text-danger" aria-hidden="true" />
                <span>
                    @if (! $backupAt)
                        Todavía no hay respaldos automáticos.
                    @elseif ($backup['ok'] === false)
                        El último respaldo falló ({{ \App\Support\Ui::dateTime($backupAt) }}): {{ $backup['error'] ?? 'error desconocido' }}.
                    @else
                        El último respaldo es del {{ \App\Support\Ui::dateTime($backupAt) }}: revisa el cron del hosting.
                    @endif
                </span>
            @else
                <x-lucide-shield-check class="size-5 shrink-0 text-success" aria-hidden="true" />
                <span>Respaldo al día: {{ \App\Support\Ui::dateTime($backupAt) }} · base {{ number_format(($backup['database']['bytes'] ?? 0) / 1024) }} KB · {{ $backup['files']['count'] ?? 0 }} fotos respaldadas.</span>
            @endif
        </div>
    @endif

    @if (count($reminders) > 0)
        @php $urgent = collect($reminders)->where('priority', 'alta')->count(); @endphp
        <a href="{{ route('panel.reminders') }}" class="mb-6 block rounded-2xl border border-primary/40 bg-primary/10 p-4 transition-colors hover:border-primary sm:p-5">
            <p class="flex items-center gap-2 font-semibold">
                <x-lucide-bell-ring class="size-5 text-primary" aria-hidden="true" />
                Para hoy: {{ count($reminders) }} {{ count($reminders) === 1 ? 'recordatorio' : 'recordatorios' }}
                @if ($urgent > 0)<span class="rounded-full bg-danger/15 px-2 py-0.5 text-xs text-danger">{{ $urgent }} urgentes</span>@endif
            </p>
            <ul class="mt-2 space-y-1 text-sm text-text/85">
                @foreach (array_slice($reminders, 0, 3) as $r)
                    <li class="truncate">• {{ $r['title'] }}</li>
                @endforeach
            </ul>
            <span class="mt-2 inline-block text-sm font-medium text-primary underline">Ver y enviar recordatorios</span>
        </a>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as [$route, $params, $label, $value, $icon, $highlight])
            @php $href = $link($route, $params); @endphp
            <{!! $href ? 'a href="'.e($href).'"' : 'div' !!} class="flex items-center gap-4 rounded-2xl border p-5 transition-colors hover:border-primary/60 {{ $highlight && $value > 0 ? 'border-primary/50 bg-primary/10' : 'border-border bg-surface' }}">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-elevated text-primary">
                    <x-dynamic-component :component="'lucide-'.$icon" class="size-5" aria-hidden="true" />
                </span>
                <span>
                    <span class="block font-display text-3xl font-bold tabular-nums">{{ $value }}</span>
                    <span class="text-sm text-muted">{{ $label }}</span>
                </span>
            </{{ $href ? 'a' : 'div' }}>
        @endforeach
    </div>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <x-panel.card title="Últimas cotizaciones">
            @if ($all = $link('panel.quotes'))
                <x-slot:actions><a href="{{ $all }}" class="text-sm text-primary hover:underline">Ver todas</a></x-slot:actions>
            @endif
            @if ($summary['latestQuotes']->isEmpty())
                <p class="text-sm text-muted">Aún no llegan cotizaciones desde la web.</p>
            @else
                <ul class="divide-y divide-border">
                    @foreach ($summary['latestQuotes'] as $q)
                        @php $href = $link('panel.quotes.show', [$q]); @endphp
                        <li>
                            <{!! $href ? 'a href="'.e($href).'"' : 'div' !!} class="flex items-center justify-between gap-3 py-3 hover:text-primary">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">{{ $q->client_name }}</span>
                                    <span class="block truncate text-xs text-muted">
                                        {{ $q->code }} · {{ $q->snapshot['packageName'] ?? 'Propuesta a medida' }}@if (isset($q->snapshot['totalCents'])) · {{ \App\Support\Ui::soles($q->snapshot['totalCents']) }}@endif
                                    </span>
                                </span>
                                <x-panel.status-badge :status="$q->status" />
                            </{{ $href ? 'a' : 'div' }}>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel.card>

        <x-panel.card title="Últimas reservas">
            @if ($all = $link('panel.reservations'))
                <x-slot:actions><a href="{{ $all }}" class="text-sm text-primary hover:underline">Ver todas</a></x-slot:actions>
            @endif
            @if ($summary['latestReservations']->isEmpty())
                <p class="text-sm text-muted">Aún no llegan solicitudes de reserva.</p>
            @else
                <ul class="divide-y divide-border">
                    @foreach ($summary['latestReservations'] as $r)
                        @php $href = $link('panel.reservations.show', [$r]); @endphp
                        <li>
                            <{!! $href ? 'a href="'.e($href).'"' : 'div' !!} class="flex items-center justify-between gap-3 py-3 hover:text-primary">
                                <span class="min-w-0">
                                    <span class="block truncate font-medium">{{ $r->client_name }}</span>
                                    <span class="block truncate text-xs text-muted">{{ $r->code }} · {{ $r->service_name }} · {{ \App\Support\Ui::date($r->event_date) }}</span>
                                </span>
                                <x-panel.status-badge :status="$r->status" />
                            </{{ $href ? 'a' : 'div' }}>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel.card>
    </div>
@endsection
