{{-- Promociones: campañas de temporada. La web muestra solo las publicadas y vigentes. Traslado de PromotionsView. --}}
@extends('layouts.panel', ['title' => 'Promociones'])

@section('content')
    @php
        $labels = ['borrador' => 'Borrador', 'publicada' => 'Publicada (fuera de fechas)', 'pausada' => 'Pausada', 'finalizada' => 'Finalizada'];
    @endphp
    <x-panel.page-title title="Promociones" description="Campañas de temporada. La web muestra solo las publicadas y vigentes.">
        <x-slot:actions><a href="{{ route('panel.promotions.create') }}" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nueva promoción</a></x-slot:actions>
    </x-panel.page-title>
    <x-panel.item-list show-image empty="Aún no hay promociones" :items="$items->map(function ($p) use ($today, $labels) {
        $live = \App\Domain\Promotions::isActive($p->status, substr((string) $p->starts_on, 0, 10), substr((string) $p->ends_on, 0, 10), $today);
        return [
            'url' => route('panel.promotions.edit', $p),
            'title' => $p->title,
            'image' => $p->image,
            'detail' => \App\Support\Ui::date($p->starts_on).' → '.\App\Support\Ui::date($p->ends_on).($p->price_cents !== null ? ' · '.\App\Support\Ui::soles($p->price_cents) : ''),
            'dimmed' => ! $live,
            'badges' => [$live ? ['En la web ahora', 'success'] : [$labels[$p->status] ?? $p->status, 'muted']],
        ];
    })->all()" />
@endsection
