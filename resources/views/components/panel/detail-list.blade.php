{{-- Lista de "etiqueta: valor" para las fichas de detalle. Omite los valores vacíos. $items: [etiqueta => valor]. --}}
@props(['items'])
<dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
    @foreach ($items as $label => $value)
        @if ($value !== null && $value !== '')
            <div class="min-w-0">
                <dt class="text-xs text-muted">{{ $label }}</dt>
                <dd class="mt-0.5 break-words">{{ $value }}</dd>
            </div>
        @endif
    @endforeach
</dl>
