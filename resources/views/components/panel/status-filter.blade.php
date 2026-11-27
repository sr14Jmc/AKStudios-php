{{-- Pestañas para filtrar una lista por estado (?estado=…). Son enlaces: el filtro queda en la URL. --}}
@props(['url', 'statuses', 'current' => null])
@php $items = ['' => 'Todas'] + collect($statuses)->mapWithKeys(fn ($s) => [$s => \App\Domain\RequestStatus::label($s)])->all(); @endphp
<nav aria-label="Filtrar por estado" class="-mx-4 mb-6 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
    @foreach ($items as $value => $label)
        @php $active = (string) $current === (string) $value; @endphp
        <a href="{{ $value === '' ? $url : $url.'?estado='.$value }}" @if ($active) aria-current="page" @endif
            class="shrink-0 whitespace-nowrap rounded-full border px-4 py-1.5 text-sm {{ $active ? 'border-primary bg-primary text-on-primary' : 'border-border text-text/80 hover:border-primary/60' }}">
            {{ $label }}
        </a>
    @endforeach
</nav>
