{{-- Anima la aparición de su contenido al entrar en pantalla (app.js agrega .is-visible). `delay` en ms escalona tarjetas. --}}
@props(['delay' => 0])
<div {{ $attributes->merge(['class' => 'reveal']) }} @if ($delay) style="transition-delay: {{ $delay }}ms" @endif>{{ $slot }}</div>
