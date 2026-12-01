{{--
    Biblioteca de fotos: subir varias a la vez, verlas y eliminar las que no
    se usan. Las fotos aparecen luego en el selector de cada formulario.
    Traslado de MediaView y MediaLibrary.tsx.
--}}
@extends('layouts.panel', ['title' => 'Fotos'])

@section('content')
    @php
        $size = fn (int $b) => $b > 1024 * 1024 ? number_format($b / 1024 / 1024, 1).' MB' : round($b / 1024).' KB';
    @endphp
    <x-panel.page-title title="Biblioteca de fotos" description="Las fotos que subas aquí se pueden usar en servicios, paquetes, promociones, testimonios y el portafolio." />

    <div class="space-y-6" x-data="mediaUploader(@js(['uploadUrl' => route('panel.media.store')]))">
        <div class="flex flex-wrap items-center gap-3 rounded-2xl border border-dashed border-primary/50 bg-primary/5 p-5">
            <input id="subir-fotos" type="file" multiple accept="image/jpeg,image/png,image/webp,image/avif" class="sr-only" :disabled="busy"
                @change="$event.target.files.length && upload($event.target.files)">
            <label for="subir-fotos" class="{{ \App\Support\Ui::panelButton() }} cursor-pointer"><x-lucide-upload class="size-4" aria-hidden="true" /> Subir fotos</label>
            <p class="text-sm text-muted">JPG, PNG, WebP o AVIF de hasta {{ \App\Services\MediaService::MAX_UPLOAD_MB }} MB. Se optimizan solas para la web y se les quita la ubicación GPS.</p>
            <p x-show="progress" x-cloak class="flex w-full items-center gap-2 text-sm text-primary" role="status">
                <x-web.aperture-spinner class="size-4" /> <span x-text="progress"></span>
            </p>
        </div>
        <ul x-show="errors.length" x-cloak class="space-y-1 rounded-xl border border-danger/40 bg-danger/10 p-3 text-sm" role="alert">
            <template x-for="e in errors" :key="e"><li x-text="e"></li></template>
        </ul>

        @if ($assets->isEmpty())
            <x-panel.empty-state title="Aún no hay fotos">Sube las primeras con el botón de arriba.</x-panel.empty-state>
        @else
            <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-6">
                @foreach ($assets as $a)
                    <li class="group overflow-hidden rounded-xl border border-border bg-surface">
                        <img src="{{ \App\Support\Img::src(\App\Services\MediaService::url($a->file_name), 400) }}" alt="{{ $a->alt }}" loading="lazy" decoding="async" class="aspect-square w-full object-cover">
                        <div class="flex items-start justify-between gap-2 p-2.5">
                            <div class="min-w-0 text-xs">
                                <p class="truncate font-medium" title="{{ $a->original_name }}">{{ $a->original_name }}</p>
                                <p class="text-muted">{{ $a->width }}×{{ $a->height }} · {{ $size($a->size_bytes) }}</p>
                            </div>
                            <form method="POST" action="{{ route('panel.media.destroy', $a) }}" x-data @submit="if (!confirm('¿Eliminar esta foto?')) $event.preventDefault()">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg p-1.5 text-muted hover:bg-danger/10 hover:text-danger" aria-label="Eliminar {{ $a->original_name }}" title="Eliminar">
                                    <x-lucide-trash-2 class="size-4" />
                                </button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
