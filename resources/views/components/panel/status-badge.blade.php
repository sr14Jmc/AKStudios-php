{{-- Pastilla con el estado de una cotización o reserva (color según el estado). --}}
@props(['status'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold '.(\App\Support\Ui::STATUS_TONES[$status] ?? 'bg-elevated text-muted')]) }}>
    <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
    {{ \App\Domain\RequestStatus::label($status) }}
</span>
