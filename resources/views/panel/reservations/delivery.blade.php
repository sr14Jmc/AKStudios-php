{{--
    Tarjeta «Entrega de videos» de la ficha de la reserva (Cloudflare R2).
    Muestra la carpeta de la reserva en R2, sus archivos (tamaño, fecha de
    borrado automático y descargas del cliente), y permite actualizar la
    lista, publicar u ocultar en Mi Espacio AK y avisar por WhatsApp.
    Recibe $r (reserva) y $delivery (DeliveryService::forPanel).
--}}
@use('App\Support\Ui')
@use('App\Services\DeliveryService')
@php
    $d = $delivery;
    $days = (int) config('ak.r2.delivery_days', 14);
    $bucket = config('ak.r2.bucket');
    $files = collect($d['files']);
    $until = $files->min('expiresAt');
    $portalUrl = rtrim((string) config('app.url'), '/').'/mi-espacio-ak';
    $waText = 'Hola '.explode(' ', trim($r->client_name))[0].", ¡tu entrega ya está lista! Puedes descargar tus videos y archivos en tu espacio privado:\n{$portalUrl}\n\nCódigo de reserva: {$r->code}\nWhatsApp: el número con el que reservaste (o sus últimos 4 dígitos)."
        .($until ? "\n\nEstarán disponibles hasta el ".Ui::longDate($until).'. Te recomendamos descargarlos con Wi‑Fi y guardar una copia.' : '');
    $icon = 'rounded-lg p-2 text-muted hover:bg-elevated hover:text-text';
@endphp

@if (! $d['configured'])
    <p class="text-sm text-muted">
        Para entregar videos y archivos grandes sin que pasen por el hosting, completa los datos de Cloudflare R2
        (<code class="text-text">R2_*</code>) en el <code class="text-text">.env</code> del servidor. Pasos en <code class="text-text">docs/ENTREGAS.md</code>.
    </p>
@else
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            @if ($d['published'])
                <span class="inline-flex items-center gap-1.5 rounded-full bg-success/15 px-2.5 py-1 text-xs font-semibold text-success"><x-lucide-eye class="size-3.5" aria-hidden="true" /> Publicada en Mi Espacio AK</span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-full bg-elevated px-2.5 py-1 text-xs font-semibold text-muted"><x-lucide-eye-off class="size-3.5" aria-hidden="true" /> El cliente aún no la ve</span>
            @endif
            <span class="text-xs text-muted">Se borran solos a los {{ $days }} días de subidos</span>
        </div>

        <div x-data="{ copied: false }" class="rounded-xl border border-border bg-background/60 p-3 text-sm">
            <p class="text-xs text-muted">Carpeta en R2 (súbelos aquí):</p>
            <div class="mt-1 flex items-center justify-between gap-2">
                <code class="min-w-0 truncate font-semibold text-primary">{{ $bucket }}/{{ $d['folder'] }}</code>
                <button type="button" @click="navigator.clipboard.writeText(@js($r->code)); copied = true; setTimeout(() => copied = false, 2000)" class="{{ $icon }}" :title="copied ? 'Copiado' : 'Copiar el código'" aria-label="Copiar el código de la carpeta">
                    <x-lucide-copy class="size-4" x-show="!copied" /><x-lucide-check class="size-4 text-success" x-show="copied" x-cloak />
                </button>
            </div>
            <p class="mt-2 text-xs text-muted">Desde la PC: <code class="text-text">bash scripts/subir-entrega.sh {{ $r->code }} "carpeta"</code></p>
        </div>

        @if ($d['error'])
            <p class="flex gap-2 rounded-xl border border-danger/40 bg-danger/10 px-3 py-2 text-sm text-danger" role="alert"><x-lucide-triangle-alert class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> {{ $d['error'] }}</p>
        @elseif ($files->isEmpty())
            <p class="rounded-xl border border-dashed border-border px-3 py-4 text-center text-sm text-muted">La carpeta está vacía. Sube los archivos y pulsa «Actualizar lista».</p>
        @else
            <ul class="divide-y divide-border">
                @foreach ($files as $f)
                    @php $dl = $d['downloads'][$f['key']] ?? null; @endphp
                    <li class="flex items-start gap-3 py-2.5">
                        <x-lucide-film class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium" title="{{ $f['name'] }}">{{ $f['name'] }}</p>
                            <p class="text-xs text-muted">
                                {{ DeliveryService::size($f['size']) }} ·
                                <span class="{{ $f['soon'] ? 'font-semibold text-warning' : '' }}">se borra el {{ Ui::dateTime($f['expiresAt'], false) }}</span> ·
                                {{ $dl ? ($dl['count'] === 1 ? 'el cliente lo descargó 1 vez' : "el cliente lo descargó {$dl['count']} veces") : 'aún no lo descarga' }}
                            </p>
                        </div>
                        <a href="{{ route('panel.deliveries.download', [$r, 'archivo' => $f['name']]) }}" class="{{ $icon }}" title="Probar la descarga" aria-label="Probar la descarga de {{ $f['name'] }}"><x-lucide-download class="size-4" /></a>
                    </li>
                @endforeach
            </ul>
        @endif

        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('panel.deliveries.refresh', $r) }}">
                @csrf
                <button type="submit" class="{{ Ui::panelButton('outline') }}"><x-lucide-refresh-cw class="size-4" aria-hidden="true" /> Actualizar lista</button>
            </form>
            <form method="POST" action="{{ route('panel.deliveries.publish', $r) }}">
                @csrf @method('PUT')
                <input type="hidden" name="publish" value="{{ $d['published'] ? '0' : '1' }}">
                <button type="submit" class="{{ Ui::panelButton($d['published'] ? 'ghost' : 'primary') }}">
                    @if ($d['published'])<x-lucide-eye-off class="size-4" aria-hidden="true" /> Ocultar del cliente @else<x-lucide-eye class="size-4" aria-hidden="true" /> Publicar en Mi Espacio AK @endif
                </button>
            </form>
            @if ($d['published'] && $files->isNotEmpty())
                <a href="{{ \App\Domain\Contact::whatsappUrl($r->client_phone, $waText) }}" target="_blank" rel="noreferrer" class="{{ Ui::panelButton() }}">
                    <x-lucide-message-circle class="size-4" aria-hidden="true" /> Avisar por WhatsApp
                </a>
            @endif
        </div>
    </div>
@endif
