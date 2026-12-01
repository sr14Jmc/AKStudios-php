{{--
    Vales del estudio (Catálogo → Vales): código (siempre empieza con AK),
    para qué es, servicio, vencimiento, usos y estado. Al reservar con
    "Canjear vale" la web solo acepta los vales disponibles de esta lista.
    Tras "Generar vales" muestra el lote nuevo para copiarlo o descargarlo
    (CSV) e imprimir los códigos en los vales.
--}}
@extends('layouts.panel', ['title' => 'Vales'])
@use('App\Domain\Vouchers')
@use('App\Support\Ui')

@section('content')
    <x-panel.page-title title="Vales" description="Códigos que el cliente canjea al reservar («Canjear vale»). Todos empiezan con AK. La web solo acepta los vales disponibles de esta lista.">
        <x-slot:actions>
            <a href="{{ route('panel.vouchers.generate') }}" class="{{ Ui::panelButton() }}"><x-lucide-ticket class="size-4" aria-hidden="true" /> Generar vales</a>
            <a href="{{ route('panel.vouchers.create') }}" class="{{ Ui::panelButton('outline') }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Un vale con mi código</a>
        </x-slot:actions>
    </x-panel.page-title>

    @if ($batch->isNotEmpty())
        @php $codes = $batch->pluck('code')->implode("\n"); @endphp
        <x-panel.card class="mb-6 border-primary/40" x-data="{ copied: false }">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold">Vales listos para imprimir · {{ $batch->count() }}</h2>
                    <p class="text-sm text-muted">{{ $batch->first()->description }} · {{ $batch->first()->service?->name ?? 'Cualquier servicio' }}{{ $batch->first()->expires_on ? ' · vencen el '.Ui::date(substr((string) $batch->first()->expires_on, 0, 10)) : '' }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="{{ Ui::panelButton('outline') }}"
                        @click="navigator.clipboard?.writeText(@js($codes)).then(() => { copied = true; setTimeout(() => copied = false, 2500) })">
                        <x-lucide-copy class="size-4" aria-hidden="true" /> <span x-text="copied ? 'Copiados' : 'Copiar códigos'">Copiar códigos</span>
                    </button>
                    <a href="{{ route('panel.vouchers.batch.csv', $batchId) }}" download class="{{ Ui::panelButton() }}"><x-lucide-file-down class="size-4" aria-hidden="true" /> Descargar lista (Excel)</a>
                </div>
            </div>
            <ul class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-6">
                @foreach ($batch as $v)
                    <li class="rounded-lg border border-border bg-background px-3 py-2 text-center font-mono text-sm font-semibold tracking-wider text-primary">{{ $v->code }}</li>
                @endforeach
            </ul>
        </x-panel.card>
    @endif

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
