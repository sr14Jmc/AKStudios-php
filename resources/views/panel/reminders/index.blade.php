{{--
    Recordatorios del día (SPEC cap. 21.3): adelantos y saldos por cobrar,
    eventos próximos, solicitudes sin atender y cotizaciones que piden
    seguimiento y galerías (plazo vencido, por vencer o selección recibida),
    cada uno con su mensaje de WhatsApp listo. Filtro por tipo
    con ?tipo=…. Traslado de RemindersView.tsx y ReminderCard.tsx.
--}}
@extends('layouts.panel', ['title' => 'Recordatorios'])
@use('App\Domain\Reminders')

@section('content')
    @php
        $items = collect($data['items']);
        $counts = $items->countBy('kind');
        $shown = $kind ? $items->where('kind', $kind)->values() : $items;
        $urgent = $items->where('priority', 'alta')->count();
        $status = $items->isEmpty() ? 'Todo al día' : $items->count().' pendientes'.($urgent ? ", {$urgent} urgentes" : '');
        $icons = ['saldo_vencido' => 'triangle-alert', 'sin_atender' => 'inbox', 'adelanto' => 'banknote', 'saldo' => 'banknote', 'cotizacion_vence' => 'hourglass', 'seguimiento' => 'file-clock', 'evento' => 'calendar-clock', 'galeria_vencida' => 'image-off', 'galeria_recibida' => 'images', 'galeria_por_vence' => 'hourglass'];
        $tone = ['alta' => 'border-danger/40 bg-danger/10 text-danger', 'media' => 'border-warning/40 bg-warning/10 text-warning', 'baja' => 'border-border bg-elevated text-muted'];
        $priority = ['alta' => 'Urgente', 'media' => 'Pronto', 'baja' => 'Cuando puedas'];
        $chip = fn (bool $active) => $active ? 'border-primary bg-primary text-on-primary' : 'border-border text-muted hover:border-primary hover:text-text';
    @endphp

    <x-panel.page-title title="Recordatorios" :description="\App\Domain\CalendarDate::format($data['today']).' · '.$status.'. Los mensajes se envían desde tu WhatsApp.'" />

    @if ($items->isNotEmpty())
        <nav aria-label="Tipo de recordatorio" class="mb-6 flex flex-wrap gap-2">
            <a href="{{ route('panel.reminders') }}" @if (! $kind) aria-current="page" @endif class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm {{ $chip(! $kind) }}">
                Todos <span class="rounded-full px-1.5 text-xs tabular-nums {{ ! $kind ? 'bg-black/15' : 'bg-elevated' }}">{{ $items->count() }}</span>
            </a>
            @foreach (Reminders::KIND_LABELS as $k => $label)
                @if ($counts->has($k))
                    <a href="{{ route('panel.reminders', ['tipo' => $k]) }}" @if ($kind === $k) aria-current="page" @endif class="inline-flex items-center gap-2 rounded-full border px-3.5 py-1.5 text-sm {{ $chip($kind === $k) }}">
                        {{ $label }} <span class="rounded-full px-1.5 text-xs tabular-nums {{ $kind === $k ? 'bg-black/15' : 'bg-elevated' }}">{{ $counts[$k] }}</span>
                    </a>
                @endif
            @endforeach
        </nav>
    @endif

    @if ($shown->isEmpty())
        <div class="rounded-2xl border border-border bg-surface p-10 text-center">
            <x-lucide-party-popper class="mx-auto size-8 text-primary" aria-hidden="true" />
            <p class="mt-3 font-semibold">Todo al día</p>
            <p class="mt-1 text-sm text-muted">No hay cobros, eventos, seguimientos ni galerías pendientes para hoy.</p>
        </div>
    @else
        <ul class="grid gap-4 xl:grid-cols-2">
            @foreach ($shown as $r)
                @php
                    $href = match ($r['entity']['type']) {
                        'reservation' => route('panel.reservations.show', $r['entity']['id']),
                        'gallery' => route('panel.galleries.show', $r['entity']['id']),
                        default => route('panel.quotes.show', $r['entity']['id']),
                    };
                    $whatsapp = \App\Domain\Contact::whatsappUrl($r['client']['phone'], $r['message']);
                @endphp
                <li x-data="{ gone: false }" x-show="!gone" class="rounded-2xl border border-border bg-surface p-4 sm:p-5">
                    <div class="flex items-start gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl border {{ $tone[$r['priority']] }}">
                            <x-dynamic-component :component="'lucide-'.$icons[$r['kind']]" class="size-5" aria-hidden="true" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs">
                                <span class="rounded-full border px-2 py-0.5 font-semibold {{ $tone[$r['priority']] }}">{{ $priority[$r['priority']] }}</span>
                                <span class="text-muted">{{ Reminders::KIND_LABELS[$r['kind']] }}</span>
                                <span class="text-muted">·</span>
                                <a href="{{ $href }}" class="text-muted hover:text-primary">{{ $r['entity']['code'] }}</a>
                            </p>
                            <h3 class="mt-1.5 font-semibold">{{ $r['title'] }}</h3>
                            <p class="mt-0.5 text-sm text-muted">{{ $r['detail'] }}</p>
                            <p class="mt-1 flex items-center gap-1 text-xs text-muted">
                                <x-lucide-alarm-clock class="size-3.5" aria-hidden="true" /> {{ \App\Domain\CalendarDate::format($r['dueDate']) }} · {{ Reminders::relativeDays($r['daysLeft']) }}
                            </p>
                        </div>
                    </div>
                    <details class="mt-3 rounded-xl bg-elevated/60 px-3 py-2 text-sm">
                        <summary class="cursor-pointer text-xs text-muted">Ver mensaje para {{ explode(' ', $r['client']['name'])[0] }}</summary>
                        <p class="mt-2 whitespace-pre-line text-text/90">{{ $r['message'] }}</p>
                    </details>
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        {{-- Abre WhatsApp y, en segundo plano, lo marca como enviado (queda en el historial). --}}
                        <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer"
                            @click="fetch(@js(route('panel.reminders.dismiss')), { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ key: @js($r['key']), sent: true }) }).then((res) => { if (res.ok) gone = true; })"
                            class="inline-flex items-center gap-2 rounded-xl bg-primary px-3.5 py-2 text-sm font-semibold text-on-primary hover:bg-primary-hover">
                            <x-lucide-message-circle class="size-4" aria-hidden="true" /> Enviar por WhatsApp
                        </a>
                        <form method="POST" action="{{ route('panel.reminders.dismiss') }}">
                            @csrf
                            <input type="hidden" name="key" value="{{ $r['key'] }}">
                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-border px-3.5 py-2 text-sm hover:border-primary hover:text-primary">
                                <x-lucide-check class="size-4" aria-hidden="true" /> Hecho
                            </button>
                        </form>
                        <form method="POST" action="{{ route('panel.reminders.dismiss') }}">
                            @csrf
                            <input type="hidden" name="key" value="{{ $r['key'] }}">
                            <input type="hidden" name="days" value="1">
                            <button type="submit" class="rounded-xl px-3 py-2 text-sm text-muted hover:bg-elevated hover:text-text">Mañana</button>
                        </form>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    <p class="mt-6 text-xs text-muted">«Hecho» y «Enviar por WhatsApp» lo ocultan unos días; si el asunto sigue pendiente, el recordatorio vuelve. El envío queda anotado en el historial de la reserva o cotización.</p>
@endsection
