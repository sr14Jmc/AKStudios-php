{{--
    Campo de formulario del panel con etiqueta, ayuda y error del servidor.
    Si no se pasa contenido, dibuja un <input> con el nombre, el tipo y el
    valor anterior; si se pasa (select, textarea…), lo usa tal cual: el
    control debe llevar id="field-<name>".
--}}
@props(['label', 'name', 'type' => 'text', 'value' => null, 'hint' => null])
@php
    $error = $errors->first($name);
    $id = 'field-'.$name;
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $id }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
    @if (trim($slot) !== '')
        {{ $slot }}
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
            @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
            @if ($error) aria-invalid="true" aria-describedby="{{ $id }}-error" @endif
            {{ $attributes->except('class')->merge(['class' => \App\Support\Ui::PANEL_INPUT]) }}>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="mt-1.5 text-sm text-danger">{{ $error }}</p>
    @elseif ($hint)
        <p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif
</div>
