{{--
    Isotipo con el diafragma animado (resources/js/aperture.js). La imagen
    oficial se enmascara en el obturador y un SVG redibuja disco, aspas y
    lente en las coordenadas del archivo original (1254 × 959 px).
    - loop: dispara cada pocos segundos (portada); sin él, al aparecer.
    - eager: es lo principal al abrir la página (carga de inmediato).
    - sizes: ancho con que se muestra (elige la versión de 480 u 800 px).
--}}
@props(['loop' => false, 'eager' => false, 'sizes' => '(min-width: 1024px) 23rem, (min-width: 640px) 20rem, 17rem'])
@php
    $cx = 975; $cy = 576; $disc = 141; $hide = 147; $rest = 60; $gold = '#E3AE35';
    $pct = fn ($v, $t) => number_format($v / $t * 100, 2, '.', '');
    $mask = "radial-gradient({$pct($hide, 1254)}% {$pct($hide, 959)}% at {$pct($cx, 1254)}% {$pct($cy, 959)}%, transparent 99.5%, #000 100%)";
    $maskId = 'ak-aperture-'.\Illuminate\Support\Str::random(8);
@endphp
<div data-aperture @if ($loop) data-loop @endif {{ $attributes->merge(['class' => 'relative']) }}>
    <img src="{{ asset('images/brand/isotipo-blanco-800.webp') }}"
        srcset="{{ asset('images/brand/isotipo-blanco-480.webp') }} 480w, {{ asset('images/brand/isotipo-blanco-800.webp') }} 800w"
        sizes="{{ $sizes }}" alt="AK JhamilMc Studios" width="800" height="612"
        loading="{{ $eager ? 'eager' : 'lazy' }}" @if ($eager) fetchpriority="high" @endif
        class="h-auto w-full" style="mask-image: {{ $mask }}; -webkit-mask-image: {{ $mask }}">
    <svg viewBox="0 0 1254 959" class="pointer-events-none absolute inset-0 size-full" aria-hidden="true">
        <defs>
            <mask id="{{ $maskId }}" maskUnits="userSpaceOnUse" x="0" y="0" width="1254" height="959">
                <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $disc }}" fill="#fff" />
                <circle data-hole cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $rest }}" fill="#000" />
                <g data-blades>
                    @foreach ([0, 1, 2, 3, 4, 5] as $i)
                        <line x1="{{ $cx + $rest }}" y1="{{ $cy - 6 }}" x2="{{ $cx + $rest }}" y2="{{ $cy + 330 }}" stroke="#000" stroke-width="11" transform="rotate({{ -21 + 60 * $i }} {{ $cx }} {{ $cy }})" />
                    @endforeach
                </g>
            </mask>
        </defs>
        <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $disc }}" fill="{{ $gold }}" mask="url(#{{ $maskId }})" />
        <circle data-dot cx="{{ $cx }}" cy="{{ $cy }}" r="32" fill="{{ $gold }}" />
    </svg>
</div>
