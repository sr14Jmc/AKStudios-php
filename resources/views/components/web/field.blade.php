{{--
    Campo de formulario con etiqueta, ayuda opcional (`hint`) y mensaje de
    error vinculado (SPEC cap. 35.4). El error lo pone Alpine en
    `errors.<name>` (validación del navegador o del servidor) y reemplaza a la ayuda.
    El control va en el slot y debe usar id="field-<name>" y
    :aria-invalid="!!errors.<name>" aria-describedby="field-<name>-error".
--}}
@props(['label', 'name', 'hint' => null])
<div {{ $attributes }}>
    <label for="field-{{ $name }}" class="mb-2 block text-sm font-medium">{{ $label }}</label>
    {{ $slot }}
    <p id="field-{{ $name }}-error" x-cloak x-show="errors.{{ $name }}" x-text="errors.{{ $name }}" class="mt-1.5 text-sm text-danger"></p>
    @if ($hint)
        <p x-show="!errors.{{ $name }}" class="mt-1.5 text-xs text-muted">{{ $hint }}</p>
    @endif
</div>
