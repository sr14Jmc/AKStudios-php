{{--
    Catálogo de paquetes con pestañas por servicio (como la portada V4):
    - pestañas accesibles (flechas ← →, Inicio, Fin); en celular se deslizan;
    - al final de cada servicio, la tarjeta "Propuesta a medida";
    - cambiar de pestaña actualiza ?categoria= para compartir el enlace.
    Todos los paquetes vienen en el HTML; Alpine solo muestra los del servicio
    elegido. Recibe $section y, opcional, $initialCategory.
--}}
@php
    $content = app(\App\Services\WebContentService::class);
    $categories = $content->categories();
    $ids = $categories->pluck('id')->all();
    $start = in_array($initialCategory ?? null, $ids, true) ? $initialCategory : ($ids[0] ?? null);
@endphp
@if ($start)
    <x-web.section id="paquetes" :eyebrow="$section['eyebrow'] ?: null" :title="$section['title']" :description="$section['description'] ?: null" centered>
        <div x-data="{
                current: @js($start),
                ids: @js($ids),
                select(id, focus = false) {
                    this.current = id;
                    const url = new URL(window.location.href);
                    url.searchParams.set('categoria', id);
                    window.history.replaceState(null, '', url);
                    const tab = this.$refs.tabs.querySelector(`[data-id='${id}']`);
                    tab?.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
                    if (focus) tab?.focus();
                },
                key(e) {
                    const i = this.ids.indexOf(this.current), last = this.ids.length - 1;
                    const next = { ArrowRight: i === last ? 0 : i + 1, ArrowLeft: i === 0 ? last : i - 1, Home: 0, End: last }[e.key];
                    if (next === undefined) return;
                    e.preventDefault();
                    this.select(this.ids[next], true);
                },
            }">
            <div x-ref="tabs" role="tablist" aria-label="Categorías de paquetes" @keydown="key($event)"
                class="-mx-4 mb-10 flex snap-x gap-2 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:justify-center sm:overflow-visible sm:px-0">
                @foreach ($categories as $c)
                    <button type="button" role="tab" data-id="{{ $c->id }}" id="tab-{{ $c->id }}" aria-controls="panel-{{ $c->id }}"
                        :aria-selected="current === @js($c->id)" :tabindex="current === @js($c->id) ? 0 : -1" @click="select(@js($c->id))"
                        :class="current === @js($c->id) ? 'border-primary bg-primary text-on-primary' : 'border-border text-text/80 hover:border-primary/60 hover:text-primary'"
                        class="shrink-0 snap-center rounded-full border px-5 py-2.5 text-sm font-medium whitespace-nowrap transition-colors {{ $c->id === $start ? 'border-primary bg-primary text-on-primary' : 'border-border text-text/80' }}">{{ $c->name }}</button>
                @endforeach
            </div>

            @foreach ($categories as $c)
                <div id="panel-{{ $c->id }}" role="tabpanel" aria-labelledby="tab-{{ $c->id }}" x-show="current === @js($c->id)" @if ($c->id !== $start) x-cloak @endif
                    class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                    @foreach ($content->packagesOf($c->id) as $pkg)
                        <article class="relative flex flex-col rounded-[var(--radius-card)] border p-7 text-left {{ $pkg->badge ? 'border-primary bg-gradient-to-b from-primary/15 to-surface shadow-[0_20px_60px_-20px_rgba(229,174,47,.45)]' : 'border-border bg-surface' }}">
                            @if ($pkg->badge)
                                <span class="absolute -top-3 left-7 rounded-full bg-primary px-3 py-1 text-xs font-bold text-on-primary">{{ $pkg->badge }}</span>
                            @endif
                            <h3 class="font-display text-2xl font-bold">{{ $pkg->name }}</h3>
                            <x-web.price :cents="$pkg->price_cents" :regular="$pkg->regular_price_cents" class="mt-4" />
                            <div class="mt-4 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
                                <span class="inline-flex items-center gap-1"><x-lucide-clock class="size-3.5" aria-hidden="true" /> {{ $pkg->duration }}</span>
                                <span class="inline-flex items-center gap-1"><x-lucide-truck class="size-3.5" aria-hidden="true" /> {{ $pkg->delivery }}</span>
                            </div>
                            <ul class="mt-6 flex-1 space-y-3 text-sm">
                                @forelse ($pkg->deliverables as $d)
                                    <li class="flex gap-2"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" /><span>{{ $d }}</span></li>
                                @empty
                                    <li class="flex gap-2 text-muted"><x-lucide-check class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" /><span>Fotos editadas y detalle de entregables en tu cotización.</span></li>
                                @endforelse
                            </ul>
                            <x-web.button href="/cotizar?paquete={{ $pkg->id }}" :variant="$pkg->badge ? 'primary' : 'outline'" class="mt-8 w-full">Cotizar este paquete</x-web.button>
                        </article>
                    @endforeach
                    {{-- Opción "Otros": propuesta a medida, sin precio fijo. --}}
                    <article class="flex flex-col rounded-[var(--radius-card)] border border-dashed border-primary/50 p-7 text-left">
                        <x-lucide-sparkles class="size-7 text-primary" aria-hidden="true" />
                        <h3 class="mt-4 font-display text-2xl font-bold">¿Necesitas algo diferente?</h3>
                        <p class="mt-3 flex-1 text-sm text-muted">Cuéntanos tu idea y preparamos una propuesta a tu medida: horas, entregables y extras según tu evento.</p>
                        <x-web.button href="/cotizar?paquete={{ \App\Services\WebContentService::CUSTOM_PACKAGE_ID }}&categoria={{ $c->id }}" variant="outline" class="mt-8 w-full">Pedir propuesta a medida</x-web.button>
                    </article>
                </div>
            @endforeach
        </div>
        <p class="mx-auto mt-10 max-w-2xl text-center text-xs text-muted">
            Precios referenciales en soles. Pueden variar por fecha, movilidad, tiempo de cobertura, lugar y condiciones de cada evento. Adelanto del 50 % para separar tu fecha.
        </p>
    </x-web.section>
@endif
