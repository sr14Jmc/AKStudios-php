{{-- Indicador de "cargando" con forma del obturador del logo: gira mientras las aspas se cierran y abren. Hereda el color del texto. --}}
@props(['label' => null])
<svg viewBox="-50 -50 100 100" {{ $attributes->merge(['class' => 'ak-aperture-spin shrink-0 size-5']) }} @if ($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>
    <circle r="46" fill="none" stroke="currentColor" stroke-width="7" />
    <g class="ak-aperture-blades">
        @foreach ([0, 60, 120, 180, 240, 300] as $deg)
            <g transform="rotate({{ $deg - 21 }})"><line x1="14" y1="-2" x2="14" y2="44" stroke="currentColor" stroke-width="7" stroke-linecap="round" /></g>
        @endforeach
    </g>
    <circle class="ak-aperture-dot" r="9" fill="currentColor" />
</svg>
