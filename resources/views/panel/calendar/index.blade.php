{{--
    Calendario del panel (SPEC cap. 22 y 36.3):
    - cuadrícula del mes: cada día muestra sus reservas activas frente al
      máximo, las primeras reservas y si está bloqueado;
    - al tocar un día se abre su detalle (al lado en escritorio, debajo en
      celular): reservas con enlace y botón para bloquear o desbloquear;
    - las flechas cambian de mes con ?mes=YYYY-MM.
    Traslado de CalendarView.tsx y AdminCalendar.tsx.
--}}
@extends('layouts.panel', ['title' => 'Calendario'])
@use('App\Support\Ui')

@section('content')
    @php
        $default = $selected ?? (collect($data['days'])->firstWhere('date', $data['today'])['date'] ?? $data['days'][0]['date']);
        $leading = (\App\Domain\Availability::weekdayOf($data['month'].'-01') + 6) % 7;
        $tones = \App\Support\Ui::STATUS_TONES;
    @endphp

    <x-panel.page-title title="Calendario" description="Reservas de cada día, cupos disponibles y fechas bloqueadas. Toca un día para ver su detalle.">
        <x-slot:actions>
            <a href="{{ route('panel.calendar.settings') }}" class="{{ Ui::panelButton('outline') }}"><x-lucide-settings class="size-4" aria-hidden="true" /> Configurar disponibilidad</a>
        </x-slot:actions>
    </x-panel.page-title>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_360px]" x-data="{ days: @js($data['days']), selected: @js($default), today: @js($data['today']), get day() { return this.days.find((d) => d.date === this.selected); } }">
        <section class="min-w-0 rounded-2xl border border-border bg-surface p-4 sm:p-6" aria-label="Calendario del mes">
            <header class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <a href="{{ route('panel.calendar', ['mes' => $prev]) }}" class="grid size-9 place-items-center rounded-full border border-border hover:border-primary hover:text-primary" aria-label="Mes anterior"><x-lucide-chevron-left class="size-5" /></a>
                    <h2 class="min-w-44 text-center font-display text-2xl font-bold">{{ $data['title'] }}</h2>
                    <a href="{{ route('panel.calendar', ['mes' => $next]) }}" class="grid size-9 place-items-center rounded-full border border-border hover:border-primary hover:text-primary" aria-label="Mes siguiente"><x-lucide-chevron-right class="size-5" /></a>
                </div>
                <a href="{{ route('panel.calendar') }}" class="text-sm text-primary hover:underline">Hoy</a>
            </header>

            <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold uppercase tracking-wide text-muted sm:gap-2">
                @foreach (['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'] as $d)
                    <span class="py-1"><span class="sm:hidden">{{ mb_substr($d, 0, 1) }}</span><span class="hidden sm:inline">{{ $d }}</span></span>
                @endforeach
            </div>
            <div class="mt-1 grid grid-cols-7 gap-1 sm:gap-2">
                @for ($i = 0; $i < $leading; $i++)<span aria-hidden="true"></span>@endfor
                @foreach ($data['days'] as $d)
                    @php
                        $full = $d['active'] >= $data['maxPerDay'];
                        $visible = collect($d['reservations'])->where('status', '!=', 'cancelada');
                    @endphp
                    <button type="button" @click="selected = @js($d['date'])" :aria-pressed="selected === @js($d['date'])"
                        aria-label="{{ $d['title'] }}: {{ $d['active'] }} de {{ $data['maxPerDay'] }} reservas{{ $d['block'] ? ', bloqueado' : '' }}"
                        :class="selected === @js($d['date']) ? 'border-primary bg-primary/10' : @js($d['block'] ? 'border-danger/30 bg-danger/[0.06] hover:border-danger/60' : 'border-border bg-background/40 hover:border-primary/50')"
                        class="flex min-h-14 flex-col items-stretch gap-1 rounded-xl border p-1.5 text-left transition-colors sm:min-h-24 sm:p-2 {{ $d['date'] < $data['today'] ? 'opacity-50' : '' }}">
                        <span class="flex items-center justify-between">
                            <span class="text-sm font-semibold {{ $d['date'] === $data['today'] ? 'text-primary' : '' }}">{{ (int) substr($d['date'], 8) }}</span>
                            @if ($d['block'])
                                <x-lucide-lock class="size-3.5 text-danger" aria-hidden="true" />
                            @elseif ($d['active'] > 0)
                                <span class="rounded-full px-1.5 text-[10px] font-bold tabular-nums {{ $full ? 'bg-danger/20 text-danger' : 'bg-success/15 text-success' }}">{{ $d['active'] }}/{{ $data['maxPerDay'] }}</span>
                            @endif
                        </span>
                        <span class="hidden flex-col gap-0.5 sm:flex">
                            @foreach ($visible->take(2) as $r)
                                <span class="truncate rounded bg-elevated px-1 text-[10px] text-text/80">{{ $r['startTime'] ? $r['startTime'].' · ' : '' }}{{ $r['clientName'] }}</span>
                            @endforeach
                            @if ($d['active'] > 2)<span class="text-[10px] text-muted">+{{ $d['active'] - 2 }} más</span>@endif
                            @if ($d['block'])<span class="truncate text-[10px] text-danger">{{ $d['block']['reason'] ?? 'Bloqueado' }}</span>@endif
                        </span>
                    </button>
                @endforeach
            </div>
            <ul class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-xs text-muted">
                <li class="flex items-center gap-1.5"><span class="rounded-full bg-success/15 px-1.5 text-[10px] font-bold text-success">1/{{ $data['maxPerDay'] }}</span> reservas activas / máximo</li>
                <li class="flex items-center gap-1.5"><x-lucide-lock class="size-3.5 text-danger" aria-hidden="true" /> Día bloqueado</li>
            </ul>
        </section>

        {{-- Detalle del día elegido --}}
        <aside class="min-w-0 space-y-5 rounded-2xl border border-border bg-surface p-5 sm:p-6 xl:sticky xl:top-6 xl:self-start">
            <div>
                <p class="text-xs text-muted">Día seleccionado</p>
                <h2 class="mt-1 font-display text-xl font-bold" x-text="day.title"></h2>
                <p class="mt-1 text-sm text-muted" x-text="day.block ? 'Bloqueado' : `${day.active} de {{ $data['maxPerDay'] }} reservas activas`"></p>
            </div>
            <div>
                <h3 class="mb-2 text-sm font-semibold">Reservas</h3>
                <p x-show="day.reservations.length === 0" class="text-sm text-muted">No hay reservas este día.</p>
                <ul x-show="day.reservations.length > 0" class="divide-y divide-border rounded-xl border border-border">
                    <template x-for="r in day.reservations" :key="r.id">
                        <li><a :href="@js(url('/panel/reservas')).concat('/', r.id)" class="flex items-center justify-between gap-3 p-3 hover:bg-elevated">
                            <span class="min-w-0">
                                <span class="block truncate text-sm font-medium" x-text="r.clientName"></span>
                                <span class="block truncate text-xs text-muted" x-text="`${r.code} · ${r.serviceName ?? '—'}${r.startTime ? ' · ' + r.startTime : ''}`"></span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold" :class="@js($tones)[r.status] ?? 'bg-elevated text-muted'">
                                <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span><span x-text="r.statusLabel"></span>
                            </span>
                        </a></li>
                    </template>
                </ul>
            </div>
            <div class="border-t border-border pt-5">
                <h3 class="mb-2 text-sm font-semibold">Disponibilidad del día</h3>
                <template x-if="day.block">
                    <form method="POST" :action="@js(url('/panel/calendario/bloqueos')).concat('/', day.block.id)" class="space-y-3">
                        @csrf
                        @method('DELETE')
                        <p class="flex items-start gap-2 rounded-xl border border-danger/30 bg-danger/10 p-3 text-sm">
                            <x-lucide-lock class="mt-0.5 size-4 shrink-0 text-danger" aria-hidden="true" />
                            <span>Los clientes no pueden solicitar este día.<span x-show="day.block.reason" class="block text-muted" x-text="'Motivo: ' + day.block.reason"></span></span>
                        </p>
                        <button type="submit" class="{{ Ui::panelButton('outline', 'w-full') }}"><x-lucide-lock-open class="size-4" aria-hidden="true" /> Desbloquear día</button>
                    </form>
                </template>
                <template x-if="!day.block && day.date >= today">
                    <form method="POST" action="{{ route('panel.calendar.block') }}" class="space-y-3">
                        @csrf
                        <input type="hidden" name="date" :value="day.date">
                        <label for="motivo" class="block text-sm text-muted">Motivo (opcional, solo lo ve el equipo)</label>
                        <input id="motivo" name="reason" maxlength="120" placeholder="Vacaciones, viaje, evento interno…" class="{{ Ui::PANEL_INPUT }}">
                        <button type="submit" class="{{ Ui::panelButton('danger', 'w-full') }}"><x-lucide-lock class="size-4" aria-hidden="true" /> Bloquear día</button>
                        <p x-show="day.active > 0" class="text-xs text-warning">Este día ya tiene reservas: bloquearlo no las cancela.</p>
                    </form>
                </template>
                <p x-show="!day.block && day.date < today" class="text-sm text-muted">Los días pasados no se pueden bloquear.</p>
            </div>
            <a href="{{ route('panel.calendar.settings') }}" class="{{ Ui::panelButton('ghost', 'w-full') }}"><x-lucide-settings class="size-4" aria-hidden="true" /> Configurar disponibilidad</a>
        </aside>
    </div>
@endsection
