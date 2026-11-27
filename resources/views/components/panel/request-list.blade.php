{{--
    Lista de solicitudes (cotizaciones o reservas). Escritorio: tabla;
    celular: una tarjeta por solicitud. Cada fila lleva al detalle.
    $rows: lista de [url, code, status, clientName, subject, eventDate, amount|null, createdAt].
--}}
@props(['rows', 'empty'])
@if (count($rows) === 0)
    <x-panel.empty-state :title="$empty">Las nuevas solicitudes de la web aparecerán aquí.</x-panel.empty-state>
@else
    @php $showAmount = collect($rows)->contains(fn ($r) => $r['amount'] !== null); @endphp
    <div class="hidden overflow-hidden rounded-2xl border border-border md:block">
        <table class="w-full text-left text-sm">
            <thead class="bg-surface text-xs uppercase tracking-wide text-muted">
                <tr>
                    <th class="px-4 py-3 font-medium">Código</th>
                    <th class="px-4 py-3 font-medium">Cliente</th>
                    <th class="px-4 py-3 font-medium">Pedido</th>
                    <th class="px-4 py-3 font-medium">Fecha del evento</th>
                    @if ($showAmount)<th class="px-4 py-3 text-right font-medium">Total</th>@endif
                    <th class="px-4 py-3 font-medium">Estado</th>
                    <th class="px-4 py-3 font-medium">Recibida</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-border">
                @foreach ($rows as $r)
                    <tr class="hover:bg-surface/70">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs"><a href="{{ $r['url'] }}" class="text-primary hover:underline">{{ $r['code'] }}</a></td>
                        <td class="px-4 py-3">{{ $r['clientName'] }}</td>
                        <td class="px-4 py-3 text-text/80">{{ $r['subject'] }}</td>
                        <td class="px-4 py-3 text-text/80">{{ \App\Support\Ui::date($r['eventDate']) }}</td>
                        @if ($showAmount)<td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $r['amount'] ?? '—' }}</td>@endif
                        <td class="px-4 py-3"><x-panel.status-badge :status="$r['status']" /></td>
                        <td class="whitespace-nowrap px-4 py-3 text-xs text-muted">{{ \App\Support\Ui::dateTime($r['createdAt']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <ul class="space-y-3 md:hidden">
        @foreach ($rows as $r)
            <li>
                <a href="{{ $r['url'] }}" class="flex items-center gap-3 rounded-2xl border border-border bg-surface p-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-xs text-primary">{{ $r['code'] }}</span>
                            <x-panel.status-badge :status="$r['status']" />
                        </div>
                        <p class="mt-2 truncate font-medium">{{ $r['clientName'] }}</p>
                        <p class="truncate text-sm text-muted">{{ $r['subject'] }}{{ $r['amount'] ? ' · '.$r['amount'] : '' }}</p>
                        <p class="mt-1 text-xs text-muted">Evento: {{ \App\Support\Ui::date($r['eventDate']) }}</p>
                    </div>
                    <x-lucide-chevron-right class="size-5 shrink-0 text-muted" aria-hidden="true" />
                </a>
            </li>
        @endforeach
    </ul>
@endif
