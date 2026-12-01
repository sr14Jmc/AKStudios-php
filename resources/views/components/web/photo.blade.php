{{--
    Fotografía con marcador: si no hay `src` (o la imagen falla al cargar) se
    ve un degradado con el ícono de cámara, nunca una imagen rota (SPEC cap. 24.4).
    `eager`: para la foto principal de la página (carga de inmediato).
    `sizes`: ancho con que se muestra; con él el navegador elige la copia
    liviana justa de las fotos de la biblioteca (App\Support\Img).
--}}
@props(['src' => null, 'alt' => '', 'tone' => 'from-amber-500/25 to-stone-950', 'eager' => false, 'sizes' => \App\Support\Img::CARD_SIZES])
@php $srcset = \App\Support\Img::srcset($src); @endphp
<div {{ $attributes->merge(['class' => 'relative overflow-hidden bg-surface']) }}>
    <div class="grain absolute inset-0 bg-gradient-to-br {{ $tone }}" @if (! $src) role="img" aria-label="{{ $alt }}" @endif>
        <x-lucide-camera class="absolute right-4 bottom-4 size-6 text-text/20" aria-hidden="true" />
    </div>
    @if ($src)
        <img src="{{ $srcset ? \App\Support\Img::src($src, 800) : $src }}" @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif alt="{{ $alt }}"
            loading="{{ $eager ? 'eager' : 'lazy' }}" @if ($eager) fetchpriority="high" @endif decoding="async" class="absolute inset-0 size-full object-cover" onerror="this.remove()">
    @endif
</div>
