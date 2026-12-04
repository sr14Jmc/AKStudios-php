{{--
    Galería privada del cliente: fotos de prueba para elegir con el corazón,
    barra inferior con el avance y "Enviar mi selección"; tras enviarla, lo
    elegido sin poder cambiarlo; con la galería lista, las fotos finales para
    descargar y el enlace de entrega completa. Con enlace externo, el cliente
    ve sus fotos fuera y escribe aquí los números de sus elegidas; cuando las
    fotos de prueba ya se borraron del servidor, lo elegido se ve como lista.
    Lógica en resources/js/gallery.js.
    Traslado de GalleryClient.tsx.
--}}
@extends('layouts.web', ['title' => $g->title, 'noindex' => true, 'raiseWhatsapp' => $g->status === 'abierta'])
@use('App\Support\Ui')

@section('content')
    @php
        $open = $g->status === 'abierta';
        $proofs = $photos->where('kind', 'prueba')->values();
        $finals = $photos->where('kind', 'final')->values();
        // Con la entrega lista, "Tu selección" muestra solo lo que eligió (si eligió algo).
        if ($g->status === 'lista' && $proofs->contains('picked', true)) {
            $proofs = $proofs->where('picked', true)->values();
        }
        $limit = $g->selection_limit;
        $config = [
            'open' => $open,
            'limit' => $limit,
            'photos' => $proofs->map(fn ($p) => ['id' => $p->id, 'name' => $p->original_name, 'w' => $p->width, 'h' => $p->height, 'picked' => $p->picked])->values(),
            'photoUrl' => url('/galeria/'.$token.'/foto'),
            'pickUrl' => route('gallery.pick', $token),
        ];
        $submitted = $g->submitted_at ? 'Recibimos tu selección el '.Ui::dateTime($g->submitted_at).'.' : 'Recibimos tu selección.';
        // Enlace externo: ve sus fotos fuera y escribe aquí los números de sus elegidas.
        $external = $g->isExternal();
        // Fotos de prueba ya borradas del servidor: se muestra la lista de nombres.
        $purged = $g->photos_purged_at && ! $external && $proofs->isEmpty();
        $chosen = $external ? $g->writtenSelection() : $photos->where('kind', 'prueba')->where('picked', true)->pluck('original_name')->values()->all();
    @endphp

    <div class="pb-32" x-data="clientGallery(@js($config))" @keydown.window="key($event)">
        <header class="grain relative overflow-hidden border-b border-border pb-10 pt-32">
            <div aria-hidden="true" class="absolute -top-40 left-1/2 -z-10 size-[36rem] -translate-x-1/2 glow-gold"></div>
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <p class="mb-3 text-xs font-semibold uppercase tracking-[0.25em] text-primary">Galería privada</p>
                <h1 class="font-display text-4xl font-bold sm:text-5xl">{{ $g->title }}</h1>
                <p class="mt-4 max-w-2xl text-lg text-muted">
                    @if ($open && $external)
                        Hola {{ $firstName }}. Mira tus fotos en el enlace, anota los números de tus favoritas{{ $limit > 0 ? " (tu paquete incluye {$limit})" : '' }} y escríbelos aquí abajo.
                    @elseif ($open)
                        Hola {{ $firstName }}. Toca el <x-lucide-heart class="inline size-4 align-[-2px] text-primary" aria-label="corazón" /> en tus fotos favoritas{{ $limit > 0 ? " (tu paquete incluye {$limit})" : '' }} y, cuando estés lista o listo, envía tu selección.
                    @elseif (in_array($g->status, ['enviada', 'en_edicion'], true))
                        {{ $submitted }} Ya la estamos preparando; te avisaremos por WhatsApp cuando esté lista.
                    @elseif ($g->status === 'lista')
                        ¡Tus fotos están listas, {{ $firstName }}! Descárgalas aquí.
                    @endif
                </p>
                @if ($open && $g->selection_deadline)
                    <p class="mt-4 inline-flex max-w-2xl items-start gap-2 rounded-xl border border-primary/40 bg-primary/10 px-4 py-3 text-sm" role="status">
                        <x-lucide-hourglass class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        <span>Tienes hasta el <strong>{{ Ui::longDateTime($g->selection_deadline) }}</strong> para elegir y enviar tus fotos. Después la galería se cierra.</span>
                    </p>
                @endif
                @if ($g->instructions && $open)
                    <p class="mt-3 max-w-2xl rounded-xl border border-border bg-surface/60 p-4 text-sm">{{ $g->instructions }}</p>
                @endif
                @if (session('success'))
                    <p class="mt-4 max-w-2xl rounded-xl border border-success/40 bg-success/10 p-4 text-sm" role="status">{{ session('success') }}</p>
                @endif
            </div>
        </header>

        {{-- Entrega final --}}
        @if ($g->status === 'lista')
            <section class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
                @if ($g->delivery_url)
                    <x-web.button :href="$g->delivery_url" external size="lg" class="mb-8"><x-lucide-download class="size-5" aria-hidden="true" /> Descargar mis fotos</x-web.button>
                @endif
                @if ($finals->isNotEmpty())
                    <h2 class="mb-4 font-display text-2xl font-bold">Fotos finales ({{ $finals->count() }})</h2>
                    <ul class="columns-1 gap-4 sm:columns-2 {{ $finals->count() > 2 ? 'lg:columns-3' : 'max-w-4xl' }}">
                        @foreach ($finals as $p)
                            @php $src = url('/galeria/'.$token.'/foto/'.$p->id); @endphp
                            <li class="mb-4 break-inside-avoid overflow-hidden rounded-2xl border border-border bg-surface">
                                <img src="{{ $src }}" alt="{{ $p->original_name }}" width="{{ $p->width }}" height="{{ $p->height }}" loading="lazy" class="h-auto w-full">
                                <a href="{{ $src }}?descargar=1" class="flex items-center justify-center gap-2 py-3 text-sm font-semibold text-primary hover:bg-elevated">
                                    <x-lucide-download class="size-4" aria-hidden="true" /> Descargar
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif

        {{-- Selección por enlace externo: ve las fotos fuera y escribe sus números aquí. --}}
        @if ($external && $open)
            <section class="mx-auto max-w-3xl px-4 pt-10 sm:px-6 lg:px-8" x-data="writtenSelection(@js(['text' => old('selection', (string) $g->selection_text), 'limit' => $limit]))">
                <ol class="space-y-6">
                    <li class="rounded-[var(--radius-card)] border border-border bg-surface p-6">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-primary">Paso 1</p>
                        <h2 class="mt-1 font-display text-2xl font-bold">Mira tus fotos</h2>
                        <p class="mt-2 text-muted">Se abren en otra pestaña. Anota el número (o el nombre) de cada foto que te guste.</p>
                        <a href="{{ $g->external_url }}" target="_blank" rel="noopener noreferrer" class="mt-4 {{ Ui::button('primary', 'lg') }}">
                            <x-lucide-images class="size-5" aria-hidden="true" /> Ver mis fotos <x-lucide-external-link class="size-4" aria-hidden="true" />
                        </a>
                    </li>
                    <li class="rounded-[var(--radius-card)] border border-border bg-surface p-6">
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-primary">Paso 2</p>
                        <h2 class="mt-1 font-display text-2xl font-bold">Escribe tus elegidas</h2>
                        <form method="POST" action="{{ route('gallery.selection', $token) }}" class="mt-3 space-y-3" x-ref="form">
                            @csrf
                            <label for="selection" class="block text-sm text-muted">Separa con comas. Para fotos seguidas usa un guion: <span class="font-mono text-text">12, 15, 30-35, IMG_2045</span></label>
                            <textarea id="selection" name="selection" rows="5" maxlength="5000" x-model="text" placeholder="Ej.: 3, 8, 12, 15, 30-35"
                                class="{{ Ui::INPUT }} font-mono" @error('selection') aria-invalid="true" aria-describedby="selection-error" @enderror></textarea>
                            @error('selection')<p id="selection-error" class="text-sm text-danger">{{ $message }}</p>@enderror
                            <div class="flex flex-wrap items-center justify-between gap-2 text-sm" aria-live="polite">
                                <p><span class="font-semibold" :class="over ? 'text-danger' : 'text-text'" x-text="`${count} ${count === 1 ? 'foto' : 'fotos'}`"></span>@if ($limit > 0)<span class="text-muted"> de {{ $limit }}</span>@endif</p>
                                <p x-show="over" x-cloak class="text-danger" x-text="`Tu paquete incluye ${limit}: quita ${count - limit}.`"></p>
                            </div>
                            <p x-show="count > 0" x-cloak class="flex flex-wrap gap-1.5" aria-label="Fotos de tu lista">
                                <template x-for="item in items.slice(0, 200)" :key="item"><span class="rounded-full bg-primary/15 px-2.5 py-0.5 font-mono text-xs text-primary" x-text="item"></span></template>
                            </p>
                            <input type="hidden" name="action" value="guardar" x-ref="action">
                            <div class="flex flex-wrap gap-2 pt-2">
                                <button type="submit" class="{{ Ui::button('outline') }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar mi lista</button>
                                <button type="button" :disabled="count === 0 || over" @click="confirming = true" class="{{ Ui::button('primary') }}"><x-lucide-send class="size-4" aria-hidden="true" /> Enviar mi selección</button>
                            </div>
                        </form>
                    </li>
                </ol>
                {{-- Confirmación --}}
                <div x-show="confirming" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-labelledby="confirm-written">
                    <div class="w-full max-w-md rounded-[var(--radius-card)] border border-border bg-surface p-6">
                        <h2 id="confirm-written" class="font-display text-2xl font-bold" x-text="`¿Enviar tus ${count} ${count === 1 ? 'foto' : 'fotos'}?`"></h2>
                        <p class="mt-2 text-muted">Después ya no podrás cambiarlas desde aquí. Si te arrepientes, escríbenos y la reabrimos.</p>
                        <div class="mt-6 flex flex-wrap justify-end gap-2">
                            <button type="button" @click="confirming = false" class="{{ Ui::button('ghost') }}">Seguir editando</button>
                            <button type="button" @click="$refs.action.value = 'enviar'; $refs.form.submit()" class="{{ Ui::button('primary') }}"><x-lucide-send class="size-4" aria-hidden="true" /> Sí, enviar</button>
                        </div>
                    </div>
                </div>
            </section>
        @endif

        {{-- Lo elegido, como lista: selección escrita o fotos de prueba ya borradas del servidor. --}}
        @if (($external && ! $open && $chosen) || ($purged && $chosen))
            <section class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
                <h2 class="font-display text-2xl font-bold">Tu selección ({{ count($chosen) }})</h2>
                @if ($purged)
                    <p class="mt-1 text-sm text-muted">Las fotos de prueba ya no se muestran; esta es la lista de las que elegiste.</p>
                @endif
                <ul class="mt-4 flex flex-wrap gap-2">
                    @foreach ($chosen as $item)
                        <li class="rounded-full border border-primary/40 bg-primary/10 px-3 py-1 font-mono text-sm text-primary">{{ $item }}</li>
                    @endforeach
                </ul>
                @if ($external && $g->status !== 'lista')
                    <a href="{{ $g->external_url }}" target="_blank" rel="noopener noreferrer" class="mt-5 {{ Ui::button('outline') }}"><x-lucide-images class="size-4" aria-hidden="true" /> Ver las fotos</a>
                @endif
            </section>
        @endif

        {{-- Fotos de prueba --}}
        @if ($proofs->isNotEmpty() && ! $purged && ! $external)
            <section class="mx-auto max-w-7xl px-4 pt-10 sm:px-6 lg:px-8">
                <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-display text-2xl font-bold">{{ $g->status === 'lista' ? 'Tu selección' : 'Fotos de prueba' }}</h2>
                    @if ($g->status !== 'lista')
                    <div class="flex gap-2" role="group" aria-label="Filtrar fotos">
                        <button type="button" :aria-pressed="!onlyPicked" @click="onlyPicked = false" :class="!onlyPicked ? 'border-primary bg-primary/15 text-primary' : 'border-border text-muted hover:text-text'" class="rounded-full border px-4 py-1.5 text-sm">Todas ({{ $proofs->count() }})</button>
                        <button type="button" :aria-pressed="onlyPicked" @click="onlyPicked = true" :class="onlyPicked ? 'border-primary bg-primary/15 text-primary' : 'border-border text-muted hover:text-text'" class="rounded-full border px-4 py-1.5 text-sm" x-text="`Elegidas (${count})`">Elegidas</button>
                    </div>
                    @endif
                </div>
                <p x-show="shown.length === 0" x-cloak class="rounded-2xl border border-dashed border-border p-10 text-center text-muted">Aún no elegiste ninguna foto.</p>
                @php $n = $proofs->count(); $cols = $n <= 4 ? 'sm:columns-2' : ($n <= 9 ? 'sm:columns-3' : 'sm:columns-3 lg:columns-4'); @endphp
                <ul class="columns-2 gap-3 sm:gap-4 {{ $cols }}">
                    <template x-for="p in shown" :key="p.id">
                        <li class="group relative mb-3 break-inside-avoid overflow-hidden rounded-xl border sm:mb-4" :class="isPicked(p) ? 'border-primary ring-2 ring-primary/70' : 'border-border'">
                            <button type="button" @click="show(p)" class="block w-full" :aria-label="`Ver ${p.name} en grande`">
                                <img :src="src(p)" alt="" :width="p.w" :height="p.h" loading="lazy" class="h-auto w-full bg-surface transition-transform duration-500 group-hover:scale-[1.02]">
                            </button>
                            <template x-if="open">
                                <button type="button" @click="toggle(p)" :aria-pressed="isPicked(p)" :aria-label="isPicked(p) ? `Quitar ${p.name} de mi selección` : `Elegir ${p.name}`"
                                    :class="isPicked(p) ? 'bg-primary text-on-primary' : 'bg-black/50 text-white hover:bg-black/70'"
                                    class="absolute right-2 top-2 grid size-10 place-items-center rounded-full transition-colors">
                                    <x-web.aperture-spinner x-show="busy.has(p.id)" class="size-5" />
                                    <x-lucide-heart x-show="!busy.has(p.id)" class="size-5" ::class="isPicked(p) && 'fill-current'" aria-hidden="true" />
                                </button>
                            </template>
                            <template x-if="!open && isPicked(p)">
                                <span class="absolute right-2 top-2 inline-flex items-center gap-1 rounded-full bg-primary px-2.5 py-1 text-xs font-semibold text-on-primary"><x-lucide-check class="size-3.5" aria-hidden="true" /> Elegida</span>
                            </template>
                        </li>
                    </template>
                </ul>
            </section>
        @endif

        {{-- Aviso --}}
        <div x-show="message" x-cloak class="fixed inset-x-4 bottom-28 z-40 mx-auto max-w-md rounded-xl border border-danger/40 bg-surface p-4 text-sm shadow-xl" role="alert" x-text="message"></div>

        {{-- Barra de avance y envío --}}
        @if ($open && ! $external)
            <div class="fixed inset-x-0 bottom-0 z-30 border-t border-border bg-background/95">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6 lg:px-8">
                    <div class="min-w-0 flex-1" aria-live="polite">
                        <p class="font-semibold" x-text="`${count} ${limit > 0 ? `de ${limit} ` : ''}${count === 1 && limit === 0 ? 'foto elegida' : 'fotos elegidas'}`"></p>
                        @if ($limit > 0)
                            <div class="mt-2 h-1.5 max-w-xs overflow-hidden rounded-full bg-elevated"><div class="h-full bg-primary transition-all" :style="`width: ${Math.min(100, (count / limit) * 100)}%`"></div></div>
                        @endif
                    </div>
                    <button type="button" :disabled="count === 0" @click="confirming = true" class="{{ Ui::button('primary', 'lg') }}"><x-lucide-send class="size-4" aria-hidden="true" /> Enviar mi selección</button>
                </div>
            </div>

            {{-- Confirmación --}}
            <div x-show="confirming" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
                <form method="POST" action="{{ route('gallery.submit', $token) }}" class="w-full max-w-md rounded-[var(--radius-card)] border border-border bg-surface p-6" x-data="{ sending: false }" @submit="sending = true">
                    @csrf
                    <h2 id="confirm-title" class="font-display text-2xl font-bold" x-text="`¿Enviar tus ${count} ${count === 1 ? 'foto' : 'fotos'}?`"></h2>
                    <p class="mt-2 text-muted">Revisa bien antes de enviar: después ya no podrás cambiarlas. Guardamos solo las que elegiste; las demás se borran.</p>
                    <div class="mt-6 flex flex-wrap justify-end gap-2">
                        <button type="button" @click="confirming = false" class="{{ Ui::button('ghost') }}">Seguir eligiendo</button>
                        <button type="submit" :disabled="sending" class="{{ Ui::button('primary') }}">
                            <x-web.aperture-spinner x-show="sending" x-cloak class="size-5" /><x-lucide-send x-show="!sending" class="size-4" aria-hidden="true" />
                            <span x-text="sending ? 'Enviando…' : 'Sí, enviar'">Sí, enviar</span>
                        </button>
                    </div>
                </form>
            </div>
        @endif
        @if (session('error'))
            <div class="fixed inset-x-4 bottom-28 z-40 mx-auto max-w-md rounded-xl border border-danger/40 bg-surface p-4 text-sm shadow-xl" role="alert">{{ session('error') }}</div>
        @endif

        {{-- Visor a pantalla completa --}}
        <template x-if="current">
            <div class="fixed inset-0 z-50 flex flex-col bg-black" role="dialog" aria-modal="true" :aria-label="`Foto ${viewer + 1} de ${photos.length}`" @touchstart="touchStart($event)" @touchend="touchEnd($event)">
                <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm text-white/80">
                    <span x-text="`${viewer + 1} / ${photos.length}`"></span>
                    <button x-ref="close" type="button" @click="close()" class="grid size-10 place-items-center rounded-full hover:bg-white/10" aria-label="Cerrar"><x-lucide-x class="size-6" aria-hidden="true" /></button>
                </div>
                <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 sm:px-16">
                    <img :src="src(current)" :alt="current.name" class="max-h-full max-w-full object-contain">
                    <button type="button" @click="go(-1)" class="absolute left-2 hidden size-12 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:grid" aria-label="Foto anterior"><x-lucide-chevron-left class="size-7" aria-hidden="true" /></button>
                    <button type="button" @click="go(1)" class="absolute right-2 hidden size-12 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:grid" aria-label="Foto siguiente"><x-lucide-chevron-right class="size-7" aria-hidden="true" /></button>
                </div>
                <div class="flex justify-center px-4 py-4">
                    <template x-if="open">
                        <button type="button" @click="toggle(current)" :aria-pressed="isPicked(current)" :class="isPicked(current) ? @js(Ui::button('primary', 'lg', 'min-w-56')) : @js(Ui::button('outline', 'lg', 'min-w-56'))">
                            <x-lucide-heart class="size-5" ::class="isPicked(current) && 'fill-current'" aria-hidden="true" />
                            <span x-text="isPicked(current) ? 'Elegida' : 'Elegir esta foto'"></span>
                        </button>
                    </template>
                    <template x-if="!open && isPicked(current)">
                        <span class="inline-flex items-center gap-2 rounded-full bg-primary px-4 py-2 font-semibold text-on-primary"><x-lucide-check class="size-4" aria-hidden="true" /> Elegida</span>
                    </template>
                </div>
            </div>
        </template>
    </div>
@endsection
