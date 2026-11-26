{{-- Precio vigente y, si es mayor, el anterior tachado (SPEC cap. 33.3). Montos en céntimos. --}}
@props(['cents', 'regular' => null])
<span {{ $attributes->merge(['class' => 'flex flex-wrap items-baseline gap-x-3']) }}>
    <span class="font-display text-3xl font-bold text-primary">{{ \App\Support\Ui::soles($cents) }}</span>
    @if ($regular && $regular > $cents)
        <span class="text-sm text-muted line-through"><span class="sr-only">Antes </span>{{ \App\Support\Ui::soles($regular) }}</span>
    @endif
</span>
