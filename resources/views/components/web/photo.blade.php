{{--
    Fotografía con marcador: si no hay `src` (o la imagen falla al cargar) se
    ve un degradado con el ícono de cámara, nunca una imagen rota (SPEC cap. 24.4).
    `eager`: para la foto principal de la página (carga de inmediato).
--}}
@props(['src' => null, 'alt' => '', 'tone' => 'from-amber-500/25 to-stone-950', 'eager' => false])
<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-surface']) }}>
    <div class="grain absolute inset-0 bg-gradient-to-br {{ $tone }}" @if (! $src) role="img" aria-label="{{ $alt }}" @endif>
        <x-lucide-camera class="absolute right-4 bottom-4 size-6 text-text/20" aria-hidden="true" />
    </div>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $alt }}" loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async" class="absolute inset-0 size-full object-cover" onerror="this.remove()">
    @endif
</div>
