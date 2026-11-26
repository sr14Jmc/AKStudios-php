{{-- Botón de AK: enlace si recibe `href` (externo con `external`), o <button>. Mismo estilo en todos los llamados a la acción. --}}
@props(['href' => null, 'variant' => 'primary', 'size' => 'md', 'external' => false])
@php $classes = \App\Support\Ui::button($variant, $size, $attributes->get('class', '')); @endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->except('class')->merge(['class' => $classes]) }} @if ($external) target="_blank" rel="noopener noreferrer" @endif>{{ $slot }}</a>
@else
    <button {{ $attributes->except('class')->merge(['class' => $classes, 'type' => 'button']) }}>{{ $slot }}</button>
@endif
