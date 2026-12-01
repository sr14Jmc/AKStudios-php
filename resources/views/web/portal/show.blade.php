{{--
    Mi Espacio AK — el espacio del cliente: saludo y mensaje del estudio,
    etapas de su reserva, datos principales, pagos (total, pagado, saldo e
    historial), sus galerías con acceso directo (sin otra clave) y, si el
    estudio la publicó, su entrega de videos y archivos (Cloudflare R2).
    Traslado del portal de la Suite V4.8 del WordPress.
--}}
@extends('layouts.web', ['title' => 'Mi Espacio AK', 'noindex' => true])
@use('App\Support\Ui')
@use('App\Domain\ClientPortal')
@use('App\Domain\CalendarDate')

@section('content')
    @php
        $r = $reservation;
        $cancelled = $r->status === 'cancelada';
        $statusLabel = $cancelled ? 'Cancelada' : ClientPortal::STEPS[$r->status][0] ?? $r->status;
        $studioWhatsapp = app(\App\Services\WebContentService::class)->mainWhatsapp();
        $help = \App\Domain\Contact::whatsappUrl($studioWhatsapp, "Hola, soy {$r->client_name}. Necesito ayuda con mi reserva {$r->code}.");
        $p = $payments;
        $badge = 'inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold';
        $card = 'rounded-[var(--radius-card)] border border-border bg-surface p-6 sm:p-7';
        $kicker = 'text-[11px] font-semibold uppercase tracking-[0.25em] text-primary';
    @endphp

    {{-- Encabezado --}}
    <header class="grain relative overflow-hidden border-b border-border pb-10 pt-32">
        <div aria-hidden="true" class="absolute -top-40 left-1/2 -z-10 size-[36rem] -translate-x-1/2 glow-gold"></div>
        <div class="mx-auto flex max-w-6xl flex-wrap items-end justify-between gap-6 px-4 sm:px-6 lg:px-8">
            <div class="min-w-0 max-w-2xl">
                <p class="{{ $kicker }}">Mi Espacio AK Studios</p>
                <h1 class="mt-3 font-display text-4xl font-bold sm:text-5xl">Hola, {{ $firstName }}.</h1>
                <p class="mt-4 text-lg text-muted">{{ $r->client_message ?: 'Aquí encontrarás la información principal de tu sesión o evento y el avance de tu trabajo.' }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <span class="{{ $badge }} {{ $cancelled ? 'bg-danger/15 text-danger' : 'bg-primary/15 text-primary' }}">
                    <span class="size-2 rounded-full {{ $cancelled ? 'bg-danger' : 'bg-primary' }}"></span> {{ $statusLabel }}
                </span>
                <form method="POST" action="{{ route('portal.logout') }}">
                    @csrf
                    <button type="submit" class="{{ Ui::button('ghost', 'md') }}"><x-lucide-log-out class="size-4" aria-hidden="true" /> Salir</button>
                </form>
            </div>
        </div>
        <nav aria-label="Secciones de tu espacio" class="mx-auto mt-8 flex max-w-6xl gap-2 overflow-x-auto px-4 text-sm sm:px-6 lg:px-8">
            @foreach (['estado' => 'Estado', 'reserva' => 'Mi reserva', 'pagos' => 'Pagos', 'galeria' => 'Galería'] + ($delivery ? ['entrega' => 'Videos y archivos'] : []) as $id => $label)
                <a href="#{{ $id }}" class="shrink-0 rounded-full border border-border px-4 py-1.5 text-muted transition-colors hover:border-primary hover:text-primary">{{ $label }}</a>
            @endforeach
        </nav>
    </header>

    <div class="mx-auto max-w-6xl space-y-6 px-4 py-10 sm:px-6 lg:px-8">
        {{-- Etapas --}}
        <section id="estado" class="{{ $card }} scroll-mt-28">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <div><p class="{{ $kicker }}">Reserva</p><h2 class="mt-1 font-display text-2xl font-bold">Estado de tu solicitud</h2></div>
                <strong class="text-primary">{{ $statusLabel }}</strong>
            </div>
            @if ($cancelled)
                <p class="mt-5 flex items-center gap-2 rounded-xl border border-danger/40 bg-danger/10 p-4 text-sm">
                    <x-lucide-circle-x class="size-5 shrink-0 text-danger" aria-hidden="true" /> Esta reserva fue cancelada. Comunícate con el estudio para cualquier consulta.
                </p>
            @else
                <ol class="mt-6 grid gap-4 sm:grid-cols-5 sm:gap-2">
                    @foreach (array_values(ClientPortal::STEPS) as $i => [$label, $hint])
                        <li class="flex items-start gap-3 sm:flex-col sm:items-center sm:text-center">
                            <span aria-hidden="true" class="grid size-9 shrink-0 place-items-center rounded-full border text-xs font-bold
                                {{ $i === $step ? 'border-primary bg-primary text-on-primary shadow-[0_0_0_4px_rgba(229,174,47,.2)]' : ($i < $step ? 'border-success bg-success/20 text-success' : 'border-border text-muted') }}">
                                @if ($i < $step) <x-lucide-check class="size-4" /> @else {{ $i + 1 }} @endif
                            </span>
                            <span>
                                <span class="block text-sm font-semibold {{ $i === $step ? 'text-primary' : ($i < $step ? 'text-text' : 'text-muted') }}">
                                    {{ $label }}@if ($i === $step)<span class="sr-only"> (estado actual)</span>@endif
                                </span>
                                @if ($i === $step)<span class="block text-xs text-muted">{{ $hint }}</span>@endif
                            </span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Datos principales --}}
            <section id="reserva" class="{{ $card }} scroll-mt-28">
                <div class="flex items-start justify-between gap-3">
                    <div><p class="{{ $kicker }}">Mi reserva</p><h2 class="mt-1 font-display text-2xl font-bold">Datos principales</h2></div>
                    <span class="grid size-10 place-items-center rounded-xl bg-primary/15 text-primary"><x-lucide-camera class="size-5" aria-hidden="true" /></span>
                </div>
                <dl class="mt-5 divide-y divide-border text-sm">
                    @foreach ([
                        'Servicio' => $r->service_name,
                        'Paquete' => $r->package_name ?? 'Por definir',
                        'Código del vale' => $r->voucher_code,
                        'Fecha' => CalendarDate::formatTitle(substr((string) $r->event_date, 0, 10)),
                        'Hora aprox.' => $r->start_time ?? 'Por definir',
                        'Lugar' => $r->location ?: 'Por definir',
                    ] as $label => $value)
                        @continue($value === null)
                        <div class="flex justify-between gap-4 py-3"><dt class="text-muted">{{ $label }}</dt><dd class="text-right font-medium">{{ $value }}</dd></div>
                    @endforeach
                    <div class="flex items-center justify-between gap-4 py-3" x-data="{ copied: false }">
                        <dt class="text-muted">Código</dt>
                        <dd class="flex items-center gap-2">
                            <span class="font-mono font-semibold text-primary">{{ $r->code }}</span>
                            <button type="button" class="rounded-lg border border-border px-2 py-1 text-xs hover:border-primary"
                                @click="navigator.clipboard?.writeText(@js($r->code)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                                x-text="copied ? 'Copiado' : 'Copiar'">Copiar</button>
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Pagos --}}
            <section id="pagos" class="{{ $card }} scroll-mt-28">
                <div class="flex items-start justify-between gap-3">
                    <div><p class="{{ $kicker }}">Pagos</p><h2 class="mt-1 font-display text-2xl font-bold">Resumen económico</h2></div>
                    <span class="{{ $badge }} {{ match ($p['status']) { 'pagado', 'saldo_a_favor' => 'bg-success/15 text-success', 'parcial' => 'bg-primary/15 text-primary', default => 'bg-elevated text-muted' } }}">{{ $p['statusLabel'] }}</span>
                </div>
                @if ($p['totalCents'] === null)
                    <p class="mt-5 rounded-xl bg-elevated p-4 text-sm text-muted">El precio de tu reserva aún se está coordinando con el estudio. Aquí verás el total, tus pagos y el saldo.</p>
                @else
                    <dl class="mt-5 grid grid-cols-3 gap-3 text-center">
                        @foreach (['Total' => $p['totalCents'], 'Pagado' => $p['paidCents'], 'Saldo' => max(0, (int) $p['balanceCents'])] as $label => $cents)
                            <div class="rounded-xl bg-elevated p-3">
                                <dt class="text-xs text-muted">{{ $label }}</dt>
                                <dd class="mt-1 font-display text-lg font-bold tabular-nums {{ $label === 'Saldo' && $cents > 0 ? 'text-primary' : '' }}">{{ Ui::soles($cents) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    @if ($p['depositCents'])
                        <p class="mt-3 text-xs text-muted">Adelanto para confirmar tu fecha: {{ Ui::soles($p['depositCents']) }}.</p>
                    @endif
                @endif
                @if ($p['history'])
                    <h3 class="mt-6 text-xs font-semibold uppercase tracking-[0.2em] text-muted">Historial de pagos · {{ count($p['history']) }}</h3>
                    <ul class="mt-2 divide-y divide-border text-sm">
                        @foreach ($p['history'] as $m)
                            <li class="flex items-center justify-between gap-3 py-2.5">
                                <span><span class="block font-medium">{{ CalendarDate::formatTitle($m['date']) }}</span><span class="text-xs text-muted">{{ $m['kind'] === 'reembolso' ? 'Reembolso · ' : '' }}{{ $m['method'] }}</span></span>
                                <strong class="tabular-nums">{{ $m['kind'] === 'reembolso' ? '− ' : '' }}{{ Ui::soles($m['amountCents']) }}</strong>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        {{-- Galerías --}}
        <section id="galeria" class="{{ $card }} scroll-mt-28">
            <p class="{{ $kicker }}">Galería y entrega</p>
            @if ($galleries->isEmpty())
                <div class="mt-4 flex flex-col items-center rounded-2xl border border-dashed border-border p-8 text-center">
                    <x-lucide-images class="size-8 text-muted" aria-hidden="true" />
                    <h2 class="mt-3 font-display text-xl font-bold">Aún no hay una galería vinculada</h2>
                    <p class="mt-1 max-w-md text-sm text-muted">Cuando el estudio publique tus pruebas o la entrega final, el acceso aparecerá automáticamente en esta sección.</p>
                </div>
            @else
                <ul class="mt-4 grid gap-4 md:grid-cols-2">
                    @foreach ($galleries as $g)
                        @php
                            $stages = ['abierta' => 'Elige', 'enviada' => 'Selección', 'en_edicion' => 'Edición', 'lista' => 'Entrega'];
                            $at = array_search($g->status, array_keys($stages), true);
                        @endphp
                        <li class="rounded-2xl border border-border bg-background/40 p-5">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h2 class="font-display text-xl font-bold">{{ $g->title }}</h2>
                                <span class="{{ $badge }} {{ $g->status === 'lista' ? 'bg-success/15 text-success' : 'bg-primary/15 text-primary' }}">{{ ClientPortal::GALLERY_LABELS[$g->status] ?? '' }}</span>
                            </div>
                            <ol class="mt-4 grid grid-cols-4 gap-1" aria-label="Avance de tu galería">
                                @foreach (array_values($stages) as $i => $label)
                                    <li class="text-center text-[11px] {{ $i <= $at ? 'text-text' : 'text-muted' }}">
                                        <span class="mb-1.5 block h-1.5 rounded-full {{ $i <= $at ? 'bg-primary' : 'bg-elevated' }}"></span>{{ $label }}
                                    </li>
                                @endforeach
                            </ol>
                            <p class="mt-3 text-sm text-muted">
                                {{ $g->isExternal() ? 'Fotos en enlace externo' : $g->counts['prueba'].' fotos de prueba' }}
                                @if ($g->counts['picked']) · {{ $g->counts['picked'] }} elegidas @endif
                                @if ($g->status === 'lista' && $g->counts['final']) · {{ $g->counts['final'] }} fotos finales @endif
                            </p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <a href="{{ route('portal.gallery', $g) }}" class="{{ Ui::button('primary', 'md') }}">
                                    <x-lucide-images class="size-4" aria-hidden="true" /> {{ $g->status === 'abierta' ? 'Elegir mis fotos' : ($g->status === 'lista' ? 'Ver y descargar' : 'Ver mi galería') }}
                                </a>
                                @if ($g->status === 'lista' && $g->delivery_url)
                                    <a href="{{ $g->delivery_url }}" target="_blank" rel="noopener noreferrer" class="{{ Ui::button('outline', 'md') }}">
                                        <x-lucide-download class="size-4" aria-hidden="true" /> Descargar todas mis fotografías
                                    </a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Entrega de videos y archivos (Cloudflare R2): baja directo de R2 con un enlace temporal. --}}
        @if ($delivery)
            <section id="entrega" class="{{ $card }} scroll-mt-28">
                <p class="{{ $kicker }}">Videos y archivos</p>
                <h2 class="mt-1 font-display text-2xl font-bold">Tu entrega</h2>
                @if ($delivery['error'])
                    <p class="mt-4 rounded-2xl border border-border bg-background/40 p-5 text-sm text-muted">No pudimos cargar tus archivos en este momento. Inténtalo de nuevo en unos minutos.</p>
                @elseif (empty($delivery['files']))
                    <div class="mt-4 flex flex-col items-center rounded-2xl border border-dashed border-border p-8 text-center">
                        <x-lucide-clock class="size-8 text-muted" aria-hidden="true" />
                        <h3 class="mt-3 font-display text-xl font-bold">Tus archivos ya no están disponibles</h3>
                        <p class="mt-1 max-w-md text-sm text-muted">Los guardamos {{ (int) config('ak.r2.delivery_days', 14) }} días después de la entrega. Si necesitas otra copia, escríbenos.</p>
                        <a href="{{ $help }}" target="_blank" rel="noopener noreferrer" class="mt-4 {{ Ui::button('outline', 'md') }}"><x-lucide-message-circle class="size-4" aria-hidden="true" /> Escribir al estudio</a>
                    </div>
                @else
                    <p class="mt-2 max-w-2xl text-sm text-muted">Descárgalos con Wi‑Fi y guarda una copia en tu computadora o celular: cada archivo está disponible hasta la fecha indicada. Si una descarga se corta, vuelve a pulsar «Descargar».</p>
                    <ul class="mt-5 grid gap-3">
                        @foreach ($delivery['files'] as $f)
                            <li class="flex flex-wrap items-center gap-4 rounded-2xl border border-border bg-background/40 p-4 sm:p-5">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary/15 text-primary"><x-lucide-film class="size-5" aria-hidden="true" /></span>
                                <div class="min-w-0 flex-1 basis-48">
                                    <p class="break-words font-medium">{{ $f['name'] }}</p>
                                    <p class="mt-0.5 text-sm text-muted">
                                        {{ \App\Services\DeliveryService::size($f['size']) }} ·
                                        <span class="{{ $f['soon'] ? 'font-semibold text-warning' : '' }}">disponible hasta el {{ Ui::longDate($f['expiresAt']) }}</span>
                                    </p>
                                </div>
                                <a href="{{ route('portal.download', ['archivo' => $f['name']]) }}" class="{{ Ui::button('primary', 'md', 'w-full sm:w-auto') }}" rel="nofollow">
                                    <x-lucide-download class="size-4" aria-hidden="true" /> Descargar
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        {{-- Código Cliente AK --}}
        @if ($clientCode)
            <section class="{{ $card }} flex flex-wrap items-center justify-between gap-5" x-data="{ copied: false }">
                <div class="max-w-xl">
                    <p class="{{ $kicker }}">Programa Cliente AK</p>
                    <h2 class="mt-1 font-display text-2xl font-bold">Tu código de cliente</h2>
                    <p class="mt-1 text-sm text-muted">Compártelo: quien reserve escribiéndolo en «¿Te recomendó un Cliente AK?» suma beneficios del programa, para ti y para esa persona, según tu contrato.</p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="rounded-xl border border-primary/40 bg-primary/10 px-4 py-2 font-mono text-2xl font-bold tracking-wider text-primary">{{ $clientCode }}</span>
                    <button type="button" class="{{ Ui::button('outline', 'md') }}" @click="navigator.clipboard?.writeText(@js($clientCode)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })" x-text="copied ? 'Copiado' : 'Copiar'">Copiar</button>
                </div>
            </section>
        @endif

        {{-- Ayuda --}}
        <section class="flex flex-wrap items-center justify-between gap-5 rounded-[var(--radius-card)] border border-primary/30 bg-gradient-to-br from-primary/10 to-transparent p-6 sm:p-7">
            <div>
                <p class="{{ $kicker }}">Atención personalizada</p>
                <h2 class="mt-1 font-display text-2xl font-bold">¿Necesitas ayuda?</h2>
                <p class="mt-1 text-sm text-muted">Escríbenos por WhatsApp y revisaremos tu reserva, galería o entrega.</p>
            </div>
            <a href="{{ $help }}" target="_blank" rel="noopener noreferrer" class="{{ Ui::button('primary', 'md') }}"><x-lucide-message-circle class="size-4" aria-hidden="true" /> Hablar con el estudio</a>
        </section>
    </div>
@endsection
