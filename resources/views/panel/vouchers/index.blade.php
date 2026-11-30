{{--
    Vales del estudio (Catálogo → Vales): código, para qué es, servicio,
    vencimiento, usos y estado. Al reservar con "Canjear vale" la web solo
    acepta los vales disponibles de esta lista.
--}}
@extends('layouts.panel', ['title' => 'Vales'])
@use('App\Domain\Vouchers')
@use('App\Support\Ui')

@section('content')
    <x-panel.page-title title="Vales" description="Códigos que el cliente canjea al reservar («Canjear vale»). La web solo acepta los vales disponibles de esta lista.">
        <x-slot:actions><a href="{{ route('panel.vouchers.create') }}" class="{{ Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nuevo vale</a></x-slot:actions>
    </x-panel.page-title>
    @php
        $tones = ['Disponible' => 'success', 'Canjeado' => 'muted', 'Agotado' => 'muted', 'Vencido' => 'danger', 'Desactivado' => 'muted'];
    @endphp
    <x-panel.item-list empty="Aún no hay vales" :items="$vouchers->map(function ($v) use ($today, $tones) {
        $expires = $v->expires_on ? substr((string) $v->expires_on, 0, 10) : null;
        $status = Vouchers::status($v->active, $expires, $v->used, $v->max_uses, $today);

        return [
            'url' => route('panel.vouchers.edit', $v),
            'title' => $v->code,
            'detail' => collect([
                $v->description,
                $v->service?->name ?? 'Cualquier servicio',
                $expires ? 'vence el '.Ui::date($expires) : 'sin vencimiento',
                $v->used.' de '.$v->max_uses.' '.($v->max_uses === 1 ? 'uso' : 'usos'),
            ])->implode(' · '),
            'dimmed' => $status !== 'Disponible',
            'badges' => [[$status, $tones[$status]]],
        ];
    })->all()" />
@endsection
