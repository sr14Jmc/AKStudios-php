{{--
    Reportes del negocio (SPEC cap. 21), solo administradores:
    - atajos de rango y rango propio (formulario GET: queda en la URL);
    - cifras clave: cobrado, reservas del periodo, por cobrar hoy, cotizaciones;
    - cobrado por fecha real de pago (gráfico) y por medio de pago;
    - reservas por servicio y saldos por cobrar, con recordatorio por WhatsApp;
    - exportación de los pagos del rango a CSV.
    Traslado de ReportsView.tsx y CollectedChart.tsx.
--}}
@extends('layouts.panel', ['title' => 'Reportes'])
@use('App\Support\Ui')
@use('App\Domain\Reports')

@section('content')
    @php
        $c = $report['collected'];
        $res = $report['reservations'];
        $q = $report['quotes'];
        $rec = $report['receivables'];
        $range = $report['range'];
        $months = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sept', 'oct', 'nov', 'dic'];
        $short = fn (string $d) => (int) substr($d, 8, 2).' '.$months[(int) substr($d, 5, 2) - 1].' '.substr($d, 0, 4);
        $rangeLabel = $range['from'] === $range['to'] ? $short($range['from']) : $short($range['from']).' – '.$short($range['to']);
        $topMethod = max(1, ...array_column($c['byMethod'], 'netCents') ?: [1]);
        $topService = max(1, ...array_column($res['byService'], 'agreedCents') ?: [1]);
        $max = max(0, ...array_column($c['series'], 'netCents') ?: [0]);
        $byDay = $range['bucket'] === 'day';
        $label = function (string $key) use ($byDay, $months) {
            if (! $byDay) {
                $m = $months[(int) substr($key, 5, 2) - 1];

                return ['short' => $m, 'long' => $m.' '.substr($key, 0, 4)];
            }

            return ['short' => (string) (int) substr($key, 8, 2), 'long' => \App\Domain\CalendarDate::format($key)];
        };
        $showsLabel = fn (int $i, string $key) => $byDay ? ($i === 0 || in_array((int) substr($key, 8, 2), [1], true) || (int) substr($key, 8, 2) % 5 === 0) : (count($c['series']) <= 12 || $i % 3 === 0);
        $reminder = function (array $r) {
            $what = $r['depositMet'] === false ? 'falta completar el adelanto para asegurar tu fecha' : 'tiene un saldo pendiente de '.Ui::soles($r['balanceCents']);

            return implode("\n", [
                'Hola '.explode(' ', $r['clientName'])[0].', te saludamos de AK JhamilMc Studios 📸',
                "Te recordamos que tu reserva {$r['code']} del ".Ui::date($r['eventDate'])." {$what}.",
                'Puedes pagar por Yape, transferencia o en efectivo, y enviarnos el comprobante por aquí. ¡Gracias!',
            ]);
        };
        $kpi = 'rounded-2xl border border-border bg-surface p-5';
    @endphp

    <x-panel.page-title title="Reportes" :description="$rangeLabel.' · Lo cobrado se cuenta por la fecha real de pago.'">
        <x-slot:actions>
            <a href="{{ route('panel.reports.csv', ['desde' => $range['from'], 'hasta' => $range['to']]) }}" download class="{{ Ui::panelButton('outline') }}"><x-lucide-download class="size-4" aria-hidden="true" /> Exportar pagos (CSV)</a>
        </x-slot:actions>
    </x-panel.page-title>

    <div class="mb-6 flex flex-wrap items-end gap-3">
        <nav aria-label="Periodo" class="flex flex-wrap gap-2">
            @foreach (Reports::PRESET_LABELS as $p => $text)
                <a href="{{ route('panel.reports', ['p' => $p]) }}" @if ($p === $preset) aria-current="page" @endif
                    class="rounded-full border px-3.5 py-1.5 text-sm {{ $p === $preset ? 'border-primary bg-primary text-on-primary' : 'border-border text-muted hover:border-primary hover:text-text' }}">{{ $text }}</a>
            @endforeach
        </nav>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <label class="text-xs text-muted">Desde <input type="date" name="desde" value="{{ $range['from'] }}" class="{{ Ui::PANEL_INPUT }} mt-1 py-1.5"></label>
            <label class="text-xs text-muted">Hasta <input type="date" name="hasta" value="{{ $range['to'] }}" class="{{ Ui::PANEL_INPUT }} mt-1 py-1.5"></label>
            <button type="submit" class="{{ Ui::panelButton($preset ? 'ghost' : 'primary', 'py-2') }}">Ver rango</button>
        </form>
    </div>

    @if ($error)
        <p class="mb-6 rounded-xl border border-danger/40 bg-danger/10 p-3 text-sm" role="alert">{{ $error }} Se muestra «Este mes».</p>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="{{ $kpi }}">
            <p class="text-xs text-muted">Cobrado en el periodo</p>
            <p class="mt-1 font-display text-3xl font-bold tabular-nums text-primary">{{ Ui::soles($c['netCents']) }}</p>
            <p class="mt-1 text-xs text-muted">{{ $c['paymentsCount'] }} {{ $c['paymentsCount'] === 1 ? 'pago' : 'pagos' }}{{ $c['refundsCents'] > 0 ? ' · −'.Ui::soles($c['refundsCents']).' en reembolsos' : '' }}</p>
        </div>
        <div class="{{ $kpi }}">
            <p class="text-xs text-muted">Reservas con evento en el periodo</p>
            <p class="mt-1 font-display text-3xl font-bold tabular-nums">{{ $res['count'] }}</p>
            <p class="mt-1 text-xs text-muted">{{ Ui::soles($res['agreedCents']) }} acordado{{ $res['withoutPrice'] > 0 ? ' · '.$res['withoutPrice'].' sin precio' : '' }}{{ $res['cancelled'] > 0 ? ' · '.$res['cancelled'].' canceladas' : '' }}</p>
        </div>
        <div class="{{ $kpi }}">
            <p class="text-xs text-muted">Por cobrar hoy</p>
            <p class="mt-1 font-display text-3xl font-bold tabular-nums">{{ Ui::soles($rec['totalCents']) }}</p>
            <p class="mt-1 text-xs text-muted">{{ $rec['count'] }} {{ $rec['count'] === 1 ? 'reserva' : 'reservas' }} con saldo (todas las fechas)</p>
        </div>
        <div class="{{ $kpi }}">
            <p class="text-xs text-muted">Cotizaciones recibidas</p>
            <p class="mt-1 font-display text-3xl font-bold tabular-nums">{{ $q['count'] }}</p>
            <p class="mt-1 text-xs text-muted">{{ $q['converted'] }} convertidas ({{ Reports::sharePercent($q['converted'], $q['count']) }} %) · {{ $q['fromWeb'] }} web · {{ $q['fromPanel'] }} panel</p>
        </div>
    </div>

    <div class="mb-6 grid gap-6 xl:grid-cols-3">
        <x-panel.card :title="'Cobrado por '.($byDay ? 'día' : 'mes')" class="xl:col-span-2">
            @if ($max === 0)
                <p class="py-10 text-center text-sm text-muted">No hay pagos registrados en este periodo.</p>
            @else
                {{-- Una sola serie en dorado (el título la nombra). Cada columna tiene su detalle al pasar o enfocar. --}}
                <div class="relative h-52">
                    @foreach ([1, 0.5] as $f)
                        <div class="pointer-events-none absolute inset-x-0 border-t border-dashed border-border/60" style="bottom: {{ $f * 100 }}%">
                            <span class="absolute -top-2.5 left-0 bg-surface pr-1 text-[11px] tabular-nums text-muted">{{ Ui::soles((int) round($max * $f)) }}</span>
                        </div>
                    @endforeach
                    <div class="absolute inset-0 flex items-end gap-[2px] border-b border-border pl-14">
                        @foreach ($c['series'] as $p)
                            @php $height = $p['netCents'] > 0 ? max($p['netCents'] / $max * 100, 1.5) : 0; @endphp
                            <div tabindex="0" aria-label="{{ $label($p['key'])['long'] }}: {{ Ui::soles($p['netCents']) }}" class="group relative flex h-full flex-1 items-end outline-none focus-visible:bg-primary/10">
                                <div class="w-full rounded-t-[4px] bg-primary transition-opacity group-hover:opacity-80" style="height: {{ $height }}%"></div>
                                <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 hidden -translate-x-1/2 whitespace-nowrap rounded-lg border border-border bg-elevated px-3 py-2 text-xs shadow-lg group-hover:block group-focus-visible:block">
                                    <p class="text-muted first-letter:uppercase">{{ $label($p['key'])['long'] }}</p>
                                    <p class="mt-0.5 font-semibold tabular-nums text-text">{{ Ui::soles($p['netCents']) }}</p>
                                    <p class="text-muted">{{ $p['count'] === 1 ? '1 movimiento' : $p['count'].' movimientos' }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="mt-1.5 flex gap-[2px] pl-14 text-[11px] text-muted" aria-hidden="true">
                    @foreach ($c['series'] as $i => $p)
                        <span class="flex-1 text-center tabular-nums">{{ $showsLabel($i, $p['key']) ? $label($p['key'])['short'] : '' }}</span>
                    @endforeach
                </div>
                <table class="sr-only">
                    <caption>Cobrado neto por {{ $byDay ? 'día' : 'mes' }}</caption>
                    <thead><tr><th>{{ $byDay ? 'Día' : 'Mes' }}</th><th>Cobrado</th><th>Movimientos</th></tr></thead>
                    <tbody>
                        @foreach ($c['series'] as $p)
                            <tr><td>{{ $label($p['key'])['long'] }}</td><td>{{ Ui::soles($p['netCents']) }}</td><td>{{ $p['count'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-panel.card>

        <x-panel.card title="Por medio de pago">
            @if (empty($c['byMethod']))
                <p class="text-sm text-muted">Sin movimientos en el periodo.</p>
            @else
                <ul class="space-y-4">
                    @foreach ($c['byMethod'] as $m)
                        <li>
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span>{{ \App\Domain\Payments::METHOD_LABELS[$m['method']] ?? $m['method'] }}</span>
                                <span class="font-semibold tabular-nums">{{ Ui::soles($m['netCents']) }}</span>
                            </div>
                            <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-elevated">
                                <div class="h-full rounded-full bg-primary" style="width: {{ max(0, $m['netCents'] / $topMethod * 100) }}%"></div>
                            </div>
                            <p class="mt-1 text-xs text-muted">{{ $m['count'] }} {{ $m['count'] === 1 ? 'movimiento' : 'movimientos' }} · {{ Reports::sharePercent(max($m['netCents'], 0), $c['paymentsCents']) }} % de lo pagado</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel.card>
    </div>

    <x-panel.card title="Reservas por servicio" class="mb-6">
        @if (empty($res['byService']))
            <p class="text-sm text-muted">No hay reservas con evento en este periodo.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] text-sm">
                    <thead class="text-left text-xs text-muted">
                        <tr class="border-b border-border">
                            <th class="pb-2 font-medium">Servicio</th><th class="pb-2 text-right font-medium">Reservas</th><th class="pb-2 text-right font-medium">Acordado</th>
                            <th class="pb-2 text-right font-medium">Cobrado</th><th class="pb-2 text-right font-medium">Por cobrar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($res['byService'] as $s)
                            <tr>
                                <td class="py-3 pr-4">{{ $s['serviceName'] }}
                                    <div class="mt-1.5 h-1 max-w-48 overflow-hidden rounded-full bg-elevated" aria-hidden="true"><div class="h-full rounded-full bg-primary" style="width: {{ $s['agreedCents'] / $topService * 100 }}%"></div></div>
                                </td>
                                <td class="py-3 text-right tabular-nums">{{ $s['count'] }}</td>
                                <td class="py-3 text-right tabular-nums">{{ Ui::soles($s['agreedCents']) }}</td>
                                <td class="py-3 text-right tabular-nums">{{ Ui::soles($s['collectedCents']) }}</td>
                                <td class="py-3 text-right font-semibold tabular-nums">{{ Ui::soles(max($s['agreedCents'] - $s['collectedCents'], 0)) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel.card>

    <x-panel.card :title="'Saldos por cobrar ('.$rec['count'].')'">
        <x-slot:actions><span class="text-xs text-muted">A hoy, de todas las fechas</span></x-slot:actions>
        @if (empty($rec['items']))
            <p class="text-sm text-muted">Nadie debe nada. 🎉</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] text-sm">
                    <thead class="text-left text-xs text-muted">
                        <tr class="border-b border-border">
                            <th class="pb-2 font-medium">Evento</th><th class="pb-2 font-medium">Reserva y cliente</th><th class="pb-2 text-right font-medium">Acordado</th>
                            <th class="pb-2 text-right font-medium">Cobrado</th><th class="pb-2 text-right font-medium">Saldo</th><th class="pb-2"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($rec['items'] as $r)
                            <tr>
                                <td class="py-3 pr-4">
                                    <span class="{{ $r['overdue'] ? 'text-danger' : '' }}">{{ Ui::date($r['eventDate']) }}</span>
                                    @if ($r['overdue'])<span class="mt-0.5 flex items-center gap-1 text-xs text-danger"><x-lucide-triangle-alert class="size-3.5" aria-hidden="true" /> El evento ya pasó</span>@endif
                                </td>
                                <td class="py-3 pr-4">
                                    <a href="{{ route('panel.reservations.show', $r['id']) }}" class="font-medium hover:text-primary">{{ $r['code'] }}</a>
                                    <span class="block text-xs text-muted">{{ $r['clientName'] }}{{ $r['packageName'] ? ' · '.$r['packageName'] : '' }}</span>
                                    @if ($r['depositMet'] === false)
                                        <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-warning/15 px-2 py-0.5 text-xs text-warning"><x-lucide-triangle-alert class="size-3" aria-hidden="true" /> Falta el adelanto</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right tabular-nums">{{ Ui::soles($r['totalCents']) }}</td>
                                <td class="py-3 text-right tabular-nums">{{ Ui::soles($r['netCents']) }}</td>
                                <td class="py-3 text-right font-semibold tabular-nums">{{ Ui::soles($r['balanceCents']) }}</td>
                                <td class="py-3 pl-4 text-right">
                                    <a href="{{ \App\Domain\Contact::whatsappUrl($r['clientPhone'], $reminder($r)) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 whitespace-nowrap text-xs text-primary hover:underline">
                                        <x-lucide-message-circle class="size-3.5" aria-hidden="true" /> Recordar
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel.card>
@endsection
