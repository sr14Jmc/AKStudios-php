{{--
    Trabajo del portafolio nuevo o editado: portada, título, tipo, historia,
    forma en el mosaico, orden y visibilidad. Al editarlo, la galería pública
    del trabajo: subir varias fotos a la vez, ordenarlas y quitarlas.
    Traslado de PortfolioForm.tsx + sesiones públicas del WordPress.
--}}
@extends('layouts.panel', ['title' => $item ? $item->title : 'Nuevo trabajo'])
@use('App\Support\Ui')

@section('content')
    @php $shape = old('shape', $item?->shape ?? 'square'); @endphp
    <x-panel.page-title :title="$item ? $item->title : 'Nuevo trabajo'">
        <x-slot:back><x-panel.back-link :href="route('panel.portfolio')">Portafolio</x-panel.back-link></x-slot:back>
        @if ($item && $item->active)
            <x-slot:actions>
                <a href="{{ route('portfolio.show', $item->slug) }}" target="_blank" rel="noopener" class="{{ Ui::panelButton('outline') }}"><x-lucide-external-link class="size-4" aria-hidden="true" /> Ver en la web</a>
            </x-slot:actions>
        @endif
    </x-panel.page-title>
    <form method="POST" action="{{ $item ? route('panel.portfolio.update', $item) : route('panel.portfolio.store') }}" novalidate class="max-w-3xl space-y-6">
        @csrf
        @if ($item) @method('PUT') @endif
        <x-panel.card title="Trabajo">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-panel.image-field name="image" label="Portada" :value="$item?->image" hint="Opcional: si no eliges una, se usa la primera foto de la galería." class="sm:col-span-2" />
                <x-panel.field label="Título" name="title" :value="$item?->title" placeholder="Pre boda en el bosque" hint="Lo que se lee sobre la foto" />
                <x-panel.field label="Tipo de trabajo" name="category" list="portfolio-categories" :value="$item?->category" placeholder="Bodas" />
                <datalist id="portfolio-categories">@foreach ($categories as $c)<option value="{{ $c }}"></option>@endforeach</datalist>
                <x-panel.field label="Historia (opcional)" name="story" class="sm:col-span-2" hint="Se lee en la página del trabajo. Deja una línea en blanco entre párrafos.">
                    <textarea id="field-story" name="story" rows="5" maxlength="3000" class="{{ Ui::PANEL_INPUT }}" placeholder="Cómo fue la sesión, el lugar, lo que quisimos contar…">{{ old('story', $item?->story) }}</textarea>
                </x-panel.field>
                <fieldset class="sm:col-span-2">
                    <legend class="mb-2 text-sm font-medium">Forma en el mosaico</legend>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @foreach (\App\Http\Requests\Panel\PortfolioForm::SHAPES as $value => [$label, $hint, $box])
                            <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-border p-3 has-[:checked]:border-primary has-[:checked]:bg-primary/10 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary">
                                <input type="radio" name="shape" value="{{ $value }}" @checked($shape === $value) class="sr-only">
                                <span class="grid size-9 shrink-0 place-items-center"><span class="{{ $box }} rounded-sm border-2 border-current text-primary" aria-hidden="true"></span></span>
                                <span><span class="block text-sm font-medium">{{ $label }}</span><span class="block text-xs text-muted">{{ $hint }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <x-panel.field label="Orden" name="sortOrder" type="number" min="0" :value="$item?->sort_order ?? 1" hint="Los números menores salen primero" />
                <div class="space-y-3 self-end pb-2">
                    <x-panel.check name="active" label="Visible en la web" hint="Con autorización del cliente." :checked="$item?->active ?? true" />
                    <x-panel.check name="onHome" label="También en el inicio" hint="La portada muestra hasta 8; en Portafolio salen todos." :checked="$item?->on_home ?? true" />
                </div>
            </div>
        </x-panel.card>
        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="{{ Ui::panelButton() }}"><x-lucide-save class="size-4" aria-hidden="true" /> {{ $item ? 'Guardar' : 'Crear y subir fotos' }}</button>
            <a href="{{ route('panel.portfolio') }}" class="{{ Ui::panelButton('outline') }}">Cancelar</a>
        </div>
    </form>

    @if ($item)
        {{-- Galería pública del trabajo --}}
        <x-panel.card id="galeria" title="Galería del trabajo · {{ $photos->count() }} {{ $photos->count() === 1 ? 'foto' : 'fotos' }}" class="mt-8 max-w-5xl scroll-mt-6">
            <p class="mb-4 text-sm text-muted">Las fotos que verá el público al abrir este trabajo. Cada una se guarda liviana (miniatura para la cuadrícula y 1920 px para verla en grande) y sin datos de ubicación. Sube solo las mejores.</p>
            <div class="space-y-3" x-data="galleryUploader(@js(['url' => route('panel.portfolio.photos.store', $item), 'kind' => '']))">
                <label @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; upload($event.dataTransfer.files)"
                    :class="[over ? 'border-primary bg-primary/10' : 'border-border hover:border-primary/60', busy ? 'pointer-events-none opacity-70' : '']"
                    class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed p-8 text-center transition-colors">
                    <x-lucide-image-plus class="size-8 text-primary" aria-hidden="true" />
                    <span class="font-medium" x-text="busy ? `Subiendo ${done} de ${total}…` : 'Arrastra las fotos aquí o toca para elegirlas'">Arrastra las fotos aquí o toca para elegirlas</span>
                    <span class="text-xs text-muted">JPG, PNG, WebP o AVIF, hasta {{ \App\Services\PortfolioService::MAX_UPLOAD_MB }} MB cada una. Puedes elegir varias a la vez.</span>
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

            @if ($photos->isNotEmpty())
                <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($photos as $i => $p)
                        <li class="overflow-hidden rounded-xl border border-border bg-background">
                            <div class="relative aspect-square">
                                <img src="{{ $p->thumbUrl() }}" alt="{{ $p->original_name }}" loading="lazy" class="absolute inset-0 size-full object-cover">
                                <span class="absolute left-2 top-2 rounded-md bg-black/60 px-1.5 py-0.5 text-xs font-semibold text-white">{{ $i + 1 }}</span>
                                @if ($i === 0 && ! $item->image)
                                    <span class="absolute right-2 top-2 rounded-md bg-primary px-1.5 py-0.5 text-[11px] font-semibold text-on-primary">Portada</span>
                                @endif
                            </div>
                            <div class="flex items-center justify-between gap-1 p-1.5">
                                <div class="flex">
                                    @foreach ([-1 => ['chevron-left', 'Mover antes'], 1 => ['chevron-right', 'Mover después']] as $dir => [$icon, $label])
                                        <form method="POST" action="{{ route('panel.portfolio.photos.move', [$item, $p]) }}">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="dir" value="{{ $dir }}">
                                            <button type="submit" @disabled(($dir < 0 && $i === 0) || ($dir > 0 && $i === $photos->count() - 1))
                                                class="rounded-lg p-1.5 text-muted hover:bg-elevated hover:text-text disabled:opacity-30" aria-label="{{ $label }} (foto {{ $i + 1 }})">
                                                <x-dynamic-component :component="'lucide-'.$icon" class="size-4" aria-hidden="true" />
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                                <form method="POST" action="{{ route('panel.portfolio.photos.destroy', [$item, $p]) }}" x-data @submit="if (!confirm('¿Quitar esta foto de la galería?')) $event.preventDefault()">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg p-1.5 text-muted hover:bg-elevated hover:text-danger" aria-label="Quitar foto {{ $i + 1 }}"><x-lucide-trash-2 class="size-4" aria-hidden="true" /></button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel.card>

        <div class="mt-6"><x-panel.delete-button :action="route('panel.portfolio.destroy', $item)" what="este trabajo y su galería" /></div>
    @endif
@endsection
