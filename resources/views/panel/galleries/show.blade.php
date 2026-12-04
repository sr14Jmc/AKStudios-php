{{--
    Detalle de una galería: estado (con sus botones), plazo para elegir (con
    «Dar 3 días más»), subida de fotos de prueba, fotos con las elegidas
    marcadas, enlace y clave para el cliente con su mensaje de WhatsApp, y
    ajustes (título, límite, indicaciones, enlace de OneDrive para la entrega). Traslado de GalleryDetailView y sus componentes.
--}}
@extends('layouts.panel', ['title' => $g->title])
@use('App\Support\Ui')
@use('App\Domain\Galleries')

@section('content')
    @php
        $picked = $g->selection_limit > 0 ? "{$g->counts['picked']} de {$g->selection_limit} elegidas" : "{$g->counts['picked']} elegidas";
        $url = $webUrl.'/galeria/'.$g->token;
        $first = $g->clientFirstName();
        $phone = $g->clientPhone();
        $message = $g->status === 'lista'
            ? Galleries::deliveryMessage($first, $g->title, $url, $g->pin)
            : Galleries::galleryMessage($first, $g->title, $url, $g->pin, $g->selection_limit, $g->status === 'abierta' ? Ui::longDateTime($g->selection_deadline) : null);
        $isLocal = (bool) preg_match('#//(localhost|127\.|192\.168\.|10\.)#', $webUrl);
        $external = $g->isExternal();
        $purged = (bool) $g->photos_purged_at;
        // Con las fotos no elegidas ya borradas no se puede volver a abrir la selección.
        $targets = array_values(array_filter(Galleries::TRANSITIONS[$g->status], fn ($t) => $t !== 'enviada' && ! ($purged && ! $external && in_array($t, ['abierta', 'borrador'], true))));
        $label = function (string $to) use ($g) {
            if (Galleries::isReopening($g->status, $to)) {
                return 'Reabrir selección';
            }

            return [
                'borrador' => $g->status === 'cerrada' ? 'Reactivar en borrador' : 'Volver a borrador',
                'abierta' => 'Abrir al cliente',
                'en_edicion' => $g->status === 'lista' ? 'Volver a edición' : ($g->status === 'abierta' ? 'Cerrar selección y editar' : 'Empezar edición'),
                'lista' => 'Marcar lista para entregar',
                'cerrada' => 'Cerrar galería',
            ][$to];
        };
        $input = Ui::PANEL_INPUT;
        $canUpload = in_array($g->status, ['borrador', 'abierta'], true) && ! $g->submitted_at && ! $purged && ! $external;
        $service = app(\App\Services\GalleryService::class);
        $chosen = $service->pickedNames($g);
        // Galerías antiguas: sus fotos se borraron sin quitar los registros; se muestran solo las que existen.
        $proofList = $photos->where('kind', 'prueba')->filter(fn ($p) => ! $purged || is_file($service->path($p)));
        $finalList = $photos->where('kind', 'final');
    @endphp

    <x-panel.page-title :title="$g->title">
        <x-slot:back>
            @if ($g->reservation)
                <x-panel.back-link :href="route('panel.reservations.show', $g->reservation_id)">Reserva {{ $g->reservation->code }}</x-panel.back-link>
            @else
                <x-panel.back-link :href="route('panel.galleries')">Galerías</x-panel.back-link>
            @endif
        </x-slot:back>
    </x-panel.page-title>
    <p class="-mt-6 mb-8 flex flex-wrap items-center gap-2 text-muted">
        <x-panel.gallery-status :status="$g->status" />
        @if ($g->client_id)
            <a href="{{ route('panel.clients.show', $g->client_id) }}" class="hover:text-primary hover:underline">{{ $g->clientName() }}</a>
        @else
            {{ $g->clientName() }}
        @endif
        · {{ $picked }}
        @if ($g->submitted_at)<span class="text-sm">· selección enviada el {{ Ui::dateTime($g->submitted_at) }}</span>@endif
        @if ($external)<span class="inline-flex items-center gap-1 rounded-full bg-sky-400/15 px-2 py-0.5 text-xs font-semibold text-sky-300"><x-lucide-external-link class="size-3" aria-hidden="true" /> Fotos en enlace externo</span>@endif
    </p>

    {{-- Plazo para elegir y espacio en el hosting. --}}
    @if ($g->status === 'abierta' && $g->selection_deadline)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-primary/40 bg-primary/10 px-4 py-3 text-sm">
            <p class="flex gap-2"><x-lucide-hourglass class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" /> <span>El cliente tiene hasta el <strong>{{ Ui::longDateTime($g->selection_deadline) }}</strong> para elegir. Si no envía nada, la galería se cierra sola y te avisa en Recordatorios.</span></p>
            <form method="POST" action="{{ route('panel.galleries.extend', $g) }}">@csrf @method('PUT')<button type="submit" class="{{ Ui::panelButton('outline') }}"><x-lucide-calendar-plus class="size-4" aria-hidden="true" /> Dar {{ Galleries::SELECTION_DAYS }} días más</button></form>
        </div>
    @elseif ($g->status === 'cerrada' && $g->expired_at && ! $purged)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-danger/40 bg-danger/10 px-4 py-3 text-sm" role="status">
            <p class="flex gap-2"><x-lucide-triangle-alert class="mt-0.5 size-4 shrink-0 text-danger" aria-hidden="true" /> <span>Venció el plazo el {{ Ui::longDateTime($g->selection_deadline ?? $g->expired_at) }} sin selección y la galería se cerró sola. Si no le das más plazo, las fotos se borran del servidor el {{ Ui::dateTime($g->proofsPurgeDate(), false) }}.</span></p>
            <form method="POST" action="{{ route('panel.galleries.extend', $g) }}">@csrf @method('PUT')<button type="submit" class="{{ Ui::panelButton() }}"><x-lucide-calendar-plus class="size-4" aria-hidden="true" /> Dar {{ Galleries::SELECTION_DAYS }} días más</button></form>
        </div>
    @elseif ($g->status === 'cerrada' && ! $purged && $g->counts['prueba'] > 0)
        <p class="mb-6 flex gap-2 rounded-xl border border-warning/40 bg-warning/10 px-4 py-3 text-sm"><x-lucide-clock class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> Galería cerrada: sus fotos se borrarán del servidor el {{ Ui::dateTime($g->proofsPurgeDate(), false) }} si no la reactivas.</p>
    @endif
    @if ($purged)
        <p class="mb-6 flex gap-2 rounded-xl border border-border bg-surface px-4 py-3 text-sm text-muted"><x-lucide-trash-2 class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> Las fotos que no eligió se borraron del servidor el {{ Ui::dateTime($g->photos_purged_at, false) }}. Se conservan solo las elegidas ({{ count($chosen) }}), livianas y con marca de agua. Las fotos finales se entregan por OneDrive (Ajustes).</p>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_360px]">
        <div class="min-w-0 space-y-6">
            {{-- Estado --}}
            <x-panel.card title="Estado">
                <div class="flex flex-wrap items-start gap-2">
                    @foreach ($targets as $to)
                        @php
                            $reopen = Galleries::isReopening($g->status, $to);
                            $main = $to === 'abierta' || $to === 'lista' || ($to === 'en_edicion' && $g->status === 'enviada');
                            $variant = $main && ! $reopen ? 'primary' : ($to === 'cerrada' ? 'ghost' : 'outline');
                        @endphp
                        @if ($reopen)
                            <div x-data="{ asking: @js($errors->has('note')) }" class="contents">
                                <button type="button" x-show="!asking" @click="asking = true" class="{{ Ui::panelButton('outline') }}">{{ $label($to) }}</button>
                                <form x-cloak x-show="asking" method="POST" action="{{ route('panel.galleries.status', $g) }}" class="w-full space-y-2 rounded-xl border border-border p-3">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="status" value="{{ $to }}">
                                    <label for="note-{{ $to }}" class="block text-sm font-medium">Motivo para reabrir</label>
                                    <input id="note-{{ $to }}" name="note" placeholder="Ej.: quiere cambiar dos fotos" class="{{ $input }}" @error('note') aria-invalid="true" @enderror>
                                    @error('note')<p class="text-sm text-danger">{{ $message }}</p>@enderror
                                    <div class="flex gap-2">
                                        <button type="submit" class="{{ Ui::panelButton() }}">Reabrir</button>
                                        <button type="button" @click="asking = false" class="{{ Ui::panelButton('ghost') }}">Cancelar</button>
                                    </div>
                                </form>
                            </div>
                        @else
                            <form method="POST" action="{{ route('panel.galleries.status', $g) }}"
                                @if ($to === 'cerrada') x-data @submit="if (!confirm(@js('¿Cerrar la galería? El cliente ya no podrá entrar'.($purged ? '.' : ' y sus fotos se borrarán del servidor en '.Galleries::PROOF_KEEP_DAYS.' días (salvo las elegidas).')))) $event.preventDefault()" @endif>
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="{{ $to }}">
                                <button type="submit" class="{{ Ui::panelButton($variant) }}">{{ $label($to) }}</button>
                            </form>
                        @endif
                    @endforeach
                </div>
            </x-panel.card>

            {{-- Subir fotos de prueba (solo antes de que el cliente envíe su selección) --}}
            @if ($canUpload)
            <x-panel.card title="Subir fotos de prueba">
                <div class="space-y-3" x-data="galleryUploader(@js(['url' => route('panel.galleries.upload', $g), 'kind' => 'prueba']))">
                    <p class="text-sm text-muted">Puedes subirlas tal cual salen de tu editor: el sistema las achica solo (1800 px, marca de agua, sin datos de ubicación). Las fotos finales no se suben aquí: van por OneDrive (Ajustes).</p>
                    <label @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; upload($event.dataTransfer.files)"
                        :class="[over ? 'border-primary bg-primary/10' : 'border-border hover:border-primary/60', busy ? 'pointer-events-none opacity-70' : '']"
                        class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed p-8 text-center transition-colors">
                        <x-lucide-image-plus class="size-8 text-primary" aria-hidden="true" />
                        <span class="font-medium" x-text="busy ? `Subiendo ${done} de ${total}…` : 'Arrastra las fotos aquí o toca para elegirlas'">Arrastra las fotos aquí o toca para elegirlas</span>
                        <span class="text-xs text-muted">JPG, PNG, WebP o AVIF, hasta {{ \App\Services\GalleryService::MAX_UPLOAD_MB }} MB cada una.</span>
                        <input x-ref="input" type="file" accept="image/*" multiple class="sr-only" :disabled="busy" @change="upload($event.target.files)">
                        <span x-show="!busy" class="{{ Ui::panelButton('outline', 'pointer-events-none mt-2') }}"><x-lucide-upload class="size-4" aria-hidden="true" /> Elegir fotos</span>
                    </label>
                    <div x-show="busy" x-cloak class="h-2 overflow-hidden rounded-full bg-elevated" role="progressbar" :aria-valuenow="done" aria-valuemin="0" :aria-valuemax="total">
                        <div class="h-full bg-primary transition-all" :style="`width: ${total ? (done / total) * 100 : 0}%`"></div>
                    </div>
                    <ul x-show="errors.length" x-cloak class="space-y-1 rounded-xl border border-danger/40 bg-danger/10 p-3 text-sm" role="alert">
                        <template x-for="e in errors" :key="e"><li x-text="e"></li></template>
                    </ul>
                </div>
            </x-panel.card>
            @endif

            {{-- Fotos --}}
            <x-panel.card title="Fotos">
                @if ($g->counts['picked'] > 0)
                    <x-slot:actions><a href="{{ route('panel.galleries.csv', $g) }}" download class="{{ Ui::panelButton('outline') }}"><x-lucide-file-down class="size-4" aria-hidden="true" /> Lista de elegidas</a></x-slot:actions>
                @endif
                @if (($external || $purged) && $chosen)
                    <div class="mb-5 rounded-xl border border-primary/30 bg-primary/5 p-4">
                        <p class="text-sm font-semibold">{{ $external ? 'Selección escrita por el cliente' : 'Fotos elegidas' }} ({{ count($chosen) }})</p>
                        <ul class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($chosen as $item)<li class="rounded-full bg-primary/15 px-2.5 py-0.5 font-mono text-xs text-primary">{{ $item }}</li>@endforeach
                        </ul>
                    </div>
                @elseif ($external)
                    <p class="mb-5 rounded-xl border border-dashed border-border p-4 text-sm text-muted">El cliente ve sus fotos en <a href="{{ $g->external_url }}" target="_blank" rel="noreferrer" class="text-primary hover:underline">el enlace externo</a> y escribirá aquí los números de sus elegidas.</p>
                @endif
                <div x-data="{ tab: 'prueba', onlyPicked: false }">
                    <div class="mb-4 flex flex-wrap items-center gap-2">
                        @foreach ($finalList->isNotEmpty() ? ['prueba' => 'Prueba', 'final' => 'Finales'] : ['prueba' => $purged ? 'Elegidas' : 'Prueba'] as $k => $text)
                            <button type="button" @click="tab = '{{ $k }}'" :aria-pressed="tab === '{{ $k }}'"
                                :class="tab === '{{ $k }}' ? 'border-primary bg-primary/15 text-primary' : 'border-border text-muted hover:text-text'"
                                class="rounded-full border px-3 py-1.5 text-sm">{{ $text }} ({{ $k === 'prueba' ? $proofList->count() : $finalList->count() }})</button>
                        @endforeach
                        <label x-show="tab === 'prueba'" @if ($purged) hidden @endif class="ml-auto flex items-center gap-2 text-sm">
                            <input type="checkbox" x-model="onlyPicked" class="size-4 accent-[var(--ak-primary)]"> Solo las elegidas
                        </label>
                    </div>
                    @foreach (['prueba' => $purged ? 'Las fotos de esta galería ya no están en el servidor (se conserva la lista de nombres).' : ($external ? 'Esta galería usa el enlace externo: no hace falta subir fotos de prueba.' : 'Aún no hay fotos de prueba.'), 'final' => 'Aún no hay fotos finales.'] as $k => $emptyText)
                        @php $list = $k === 'prueba' ? $proofList : $finalList; @endphp
                        <div x-show="tab === '{{ $k }}'" x-cloak>
                            @if ($list->isEmpty())
                                <p class="rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted">{{ $emptyText }}</p>
                            @else
                                @if ($k === 'prueba')
                                    <p x-show="onlyPicked && {{ $g->counts['picked'] }} === 0" x-cloak class="rounded-xl border border-dashed border-border p-8 text-center text-sm text-muted">El cliente aún no eligió fotos.</p>
                                @endif
                                <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-6">
                                    @foreach ($list as $p)
                                        @php $src = route('panel.galleries.photo', [$g, $p]); @endphp
                                        <li @if (! $p->picked) x-show="!onlyPicked" @endif class="group relative overflow-hidden rounded-xl border {{ $p->picked ? 'border-primary ring-2 ring-primary/60' : 'border-border' }}">
                                            <img src="{{ $src }}" alt="{{ $p->original_name }}" loading="lazy" class="aspect-[4/3] w-full bg-elevated object-cover">
                                            @if ($p->picked)
                                                <span class="absolute left-2 top-2 inline-flex items-center gap-1 rounded-full bg-primary px-2 py-0.5 text-xs font-semibold text-on-primary"><x-lucide-check class="size-3" aria-hidden="true" /> Elegida</span>
                                            @endif
                                            <div class="flex items-center justify-between gap-2 bg-surface px-2 py-1.5">
                                                <span class="truncate text-xs text-muted" title="{{ $p->original_name }}">{{ $p->original_name }}</span>
                                                <span class="flex shrink-0 gap-1">
                                                    <a href="{{ $src }}?descargar=1" class="rounded-lg p-1 text-muted hover:bg-elevated hover:text-text" aria-label="Descargar {{ $p->original_name }}"><x-lucide-download class="size-4" aria-hidden="true" /></a>
                                                    <form method="POST" action="{{ route('panel.galleries.photo.destroy', [$g, $p]) }}" x-data @submit="if (!confirm(@js('¿Quitar '.$p->original_name.' de la galería?'))) $event.preventDefault()">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="rounded-lg p-1 text-muted hover:bg-elevated hover:text-danger" aria-label="Quitar {{ $p->original_name }}"><x-lucide-trash-2 class="size-4" aria-hidden="true" /></button>
                                                    </form>
                                                </span>
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-panel.card>
        </div>

        <div class="space-y-6">
            {{-- Enviar al cliente --}}
            <x-panel.card title="Enviar al cliente">
                <div class="space-y-3 text-sm" x-data="{ copied: false, async copy() { try { await navigator.clipboard.writeText(@js($message)); this.copied = true; setTimeout(() => this.copied = false, 2500); } catch {} } }">
                    <dl class="space-y-2">
                        <div><dt class="text-xs text-muted">Enlace</dt><dd class="mt-0.5 select-all break-all font-mono text-xs">{{ $url }}</dd></div>
                        <div><dt class="text-xs text-muted">Clave</dt><dd class="mt-0.5 select-all font-mono text-lg font-semibold tracking-[0.3em]">{{ $g->pin }}</dd></div>
                    </dl>
                    @if ($isLocal)
                        <p class="rounded-xl border border-warning/40 bg-warning/10 p-3 text-xs">La web nueva aún no está en internet: este enlace solo abre en equipos conectados a tu WiFi. Al publicarla en el hosting, el enlace funcionará para todos.</p>
                    @endif
                    <div class="flex flex-wrap gap-2">
                        @if ($phone !== '')
                            <a href="{{ \App\Domain\Contact::whatsappUrl($phone, $message) }}" target="_blank" rel="noreferrer"
                                class="{{ Ui::panelButton('primary', $g->status === 'borrador' ? 'pointer-events-none opacity-50' : '') }}" @if ($g->status === 'borrador') aria-disabled="true" @endif>
                                <x-lucide-message-circle class="size-4" aria-hidden="true" /> Enviar por WhatsApp
                            </a>
                        @endif
                        <button type="button" @click="copy()" class="{{ Ui::panelButton('outline') }}"><x-lucide-copy class="size-4" aria-hidden="true" /> <span x-text="copied ? 'Copiado' : 'Copiar mensaje'">Copiar mensaje</span></button>
                    </div>
                    @if ($g->status === 'borrador')<p class="text-xs text-muted">Abre la galería para poder enviarla: en borrador el cliente no puede verla.</p>@endif
                </div>
            </x-panel.card>

            {{-- Ajustes --}}
            <x-panel.card title="Ajustes">
                <form method="POST" action="{{ route('panel.galleries.update', $g) }}" novalidate class="space-y-3">
                    @csrf @method('PUT')
                    <x-panel.field label="Título" name="title" :value="$g->title" />
                    <x-panel.field label="Fotos que elige el cliente" name="selectionLimit" type="number" min="0" :value="$g->selection_limit" hint="0 = sin límite." />
                    <x-panel.field label="Indicaciones para el cliente (opcional)" name="instructions">
                        <textarea id="field-instructions" name="instructions" rows="3" maxlength="500" placeholder="Ej.: elige tus favoritas; si quieres alguna en blanco y negro, escríbenos." class="{{ $input }} min-h-20">{{ old('instructions', $g->instructions) }}</textarea>
                    </x-panel.field>
                    <x-panel.field label="Enlace externo de las fotos de prueba (opcional)" name="externalUrl" type="url" :value="$g->external_url" placeholder="https://drive.google.com/… o Pixieset"
                        hint="Si lo usas, no subes las pruebas al hosting: el cliente las ve en ese enlace y escribe aquí los números de sus elegidas." />
                    <x-panel.field label="Enlace de OneDrive con las fotos finales" name="deliveryUrl" type="url" :value="$g->delivery_url" placeholder="https://1drv.ms/…" hint="En OneDrive: clic derecho en la carpeta → Compartir → «Cualquier persona con el vínculo» → Copiar. El cliente ve el botón «Descargar mis fotos» cuando la galería está «Lista para entregar»." />
                    <button type="submit" class="{{ Ui::panelButton('outline', 'w-full') }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar</button>
                </form>
            </x-panel.card>

            <x-panel.delete-button :action="route('panel.galleries.destroy', $g)" :what="$chosen ? 'esta galería y sus fotos (la lista de elegidas queda en el historial de la reserva)' : 'esta galería y sus fotos'" />
        </div>
    </div>
@endsection
