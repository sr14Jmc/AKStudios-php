{{-- Casilla con título y explicación (p. ej. "Visible en la web"). --}}
@props(['name', 'label', 'checked' => false, 'hint' => null])
<label {{ $attributes->merge(['class' => 'flex items-start gap-3 text-sm']) }}>
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old('_token') ? old($name) : $checked) class="mt-0.5 size-4 shrink-0 accent-[var(--ak-primary)]">
    <span>
        <strong class="block">{{ $label }}</strong>
        @if ($hint)<span class="text-muted">{{ $hint }}</span>@endif
    </span>
</label>
