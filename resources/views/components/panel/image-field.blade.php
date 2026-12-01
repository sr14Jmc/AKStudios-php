{{--
    Campo de foto de los formularios del panel (servicios, paquetes,
    promociones, testimonios, portafolio):
    - "Subir foto": elige un archivo y se sube a la biblioteca (se optimiza solo);
    - "Biblioteca": elige una foto ya subida;
    - "Quitar": deja el registro sin foto (la web muestra un fondo de color).
    El valor (ruta "/uploads/media/…") viaja en un campo oculto con `name`.
    Lógica en resources/js/panel.js (imageField). Traslado de ImageField.tsx.
--}}
@props(['name', 'label', 'value' => null, 'hint' => null, 'aspect' => 'aspect-[4/3]'])
@php
    $id = 'field-'.$name;
    $error = $errors->first($name);
    $btn = fn (string $v) => \App\Support\Ui::panelButton($v);
@endphp
<div x-data="imageField(@js(['value' => old($name, $value) ?? '', 'label' => $label, 'uploadUrl' => route('panel.media.store'), 'listUrl' => route('panel.media.list')]))" {{ $attributes->only('class') }}>
    <p id="{{ $id }}-label" class="mb-1.5 text-sm font-medium">{{ $label }}</p>
    <input type="hidden" name="{{ $name }}" :value="value">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
        <div class="relative w-full max-w-56 shrink-0 overflow-hidden rounded-xl border border-border bg-background {{ $aspect }}">
            <template x-if="value"><img :src="value" alt="" class="absolute inset-0 size-full object-cover"></template>
            <span x-show="!value" class="absolute inset-0 grid place-items-center text-muted"><x-lucide-image class="size-8" aria-hidden="true" /></span>
            <span x-show="pending" x-cloak class="absolute inset-0 grid place-items-center bg-black/60">
                <x-web.aperture-spinner class="size-7 text-primary" label="Cargando" />
            </span>
        </div>
        <div class="flex flex-wrap gap-2">
            <input x-ref="file" type="file" accept="image/jpeg,image/png,image/webp,image/avif" class="sr-only" id="{{ $id }}-file" aria-labelledby="{{ $id }}-label"
                @change="$event.target.files[0] && upload($event.target.files[0])">
            <label for="{{ $id }}-file" class="{{ $btn('outline') }} cursor-pointer"><x-lucide-upload class="size-4" aria-hidden="true" /> Subir foto</label>
            <button type="button" @click="openLibrary()" :disabled="pending" class="{{ $btn('outline') }}"><x-lucide-images class="size-4" aria-hidden="true" /> Biblioteca</button>
            <button type="button" x-show="value" @click="value = ''" class="{{ $btn('ghost') }}"><x-lucide-x class="size-4" aria-hidden="true" /> Quitar</button>
        </div>
    </div>
    @if ($error)
        <p class="mt-1.5 text-sm text-danger">{{ $error }}</p>
    @else
        <p x-show="message" x-text="message" class="mt-1.5 text-sm text-danger"></p>
        @if ($hint)<p x-show="!message" class="mt-1.5 text-xs text-muted">{{ $hint }}</p>@endif
    @endif

    {{-- Biblioteca --}}
    <template x-teleport="body">
        <div x-show="library !== null" x-cloak class="fixed inset-0 z-50 grid place-items-center p-4" role="dialog" aria-modal="true" aria-label="Biblioteca de fotos" @keydown.escape.window="library = null">
            <button type="button" class="absolute inset-0 bg-black/70" aria-label="Cerrar" @click="library = null"></button>
            <div class="relative flex max-h-[85dvh] w-full max-w-3xl flex-col rounded-2xl border border-border bg-surface">
                <header class="flex items-center justify-between border-b border-border p-4">
                    <h2 class="font-semibold">Elige una foto</h2>
                    <button type="button" @click="library = null" class="rounded-lg p-2 hover:bg-elevated" aria-label="Cerrar"><x-lucide-x class="size-5" /></button>
                </header>
                <div class="overflow-y-auto p-4">
                    <p x-show="library && library.length === 0" class="py-10 text-center text-sm text-muted">Aún no hay fotos. Usa «Subir foto».</p>
                    <ul class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <template x-for="m in library || []" :key="m.id">
                            <li>
                                <button type="button" @click="value = m.url; library = null" :aria-label="`Elegir ${m.alt || m.originalName}`"
                                    :class="m.url === value ? 'border-primary' : 'border-transparent hover:border-primary/60'" class="block w-full overflow-hidden rounded-xl border-2">
                                    <img :src="m.thumb || m.url" alt="" loading="lazy" decoding="async" class="aspect-square w-full object-cover">
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </div>
    </template>
</div>
