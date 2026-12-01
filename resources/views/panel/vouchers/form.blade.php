{{--
    Vale nuevo o editado: código (con uno sugerido), para qué es, servicio
    opcional, vencimiento opcional, usos permitidos, activo y notas internas.
    Al editar muestra las reservas que lo usaron y permite borrarlo si nunca
    se usó.
--}}
@extends('layouts.panel', ['title' => $voucher ? $voucher->code : 'Nuevo vale'])
@use('App\Support\Ui')

@section('content')
    @php $v = $voucher; @endphp
    <x-panel.page-title :title="$v ? 'Vale '.$v->code : 'Nuevo vale'">
        <x-slot:back><x-panel.back-link :href="route('panel.vouchers')">Vales</x-panel.back-link></x-slot:back>
    </x-panel.page-title>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_360px]">
        <form method="POST" action="{{ $v ? route('panel.vouchers.update', $v) : route('panel.vouchers.store') }}" novalidate class="min-w-0 space-y-6">
            @csrf
            @if ($v) @method('PUT') @endif
            <x-panel.card title="Datos del vale">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-panel.field label="Código" name="code" :value="$v?->code ?? $suggested" autocapitalize="characters" class="sm:col-span-2"
                        hint="El que va impreso en el vale. Siempre empieza con AK (si no lo escribes, se agrega solo). Letras, números y guiones." />
                    <x-panel.field label="¿Para qué es?" name="description" :value="$v?->description" placeholder="Sorteo de Navidad 2026" class="sm:col-span-2" />
                    <x-panel.field label="Servicio" name="serviceId" hint="Déjalo en «Cualquier servicio» si el vale sirve para todo.">
                        <select id="field-serviceId" name="serviceId" class="{{ Ui::PANEL_INPUT }}">
                            <option value="">Cualquier servicio</option>
                            @foreach ($services as $s)
                                <option value="{{ $s->id }}" @selected(old('serviceId', $v?->service_id) === $s->id)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </x-panel.field>
                    <x-panel.field label="Vence (opcional)" name="expiresOn" type="date" :value="$v?->expires_on ? substr((string) $v->expires_on, 0, 10) : ''" hint="Último día en que se puede canjear." />
                    <x-panel.field label="Usos permitidos" name="maxUses" type="number" min="1" :value="$v?->max_uses ?? 1" hint="1 = un solo cliente. Más para códigos de campaña." />
                    <div class="flex items-end">
                        <x-panel.check name="active" label="Activo" hint="Desactívalo para que ya no se pueda canjear." :checked="$v?->active ?? true" />
                    </div>
                    <x-panel.field label="Notas internas (opcional)" name="notes" class="sm:col-span-2">
                        <textarea id="field-notes" name="notes" rows="3" maxlength="1000" class="{{ Ui::PANEL_INPUT }}" placeholder="A quién se entregó, cómo se ganó…">{{ old('notes', $v?->notes) }}</textarea>
                    </x-panel.field>
                </div>
            </x-panel.card>
            <div class="flex gap-3">
                <button type="submit" class="{{ Ui::panelButton() }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar</button>
                <a href="{{ route('panel.vouchers') }}" class="{{ Ui::panelButton('outline') }}">Cancelar</a>
            </div>
        </form>

        @if ($v)
            <div class="space-y-6">
                <x-panel.card title="Usos · {{ $v->used }} de {{ $v->max_uses }}">
                    @if ($reservations->isEmpty())
                        <p class="text-sm text-muted">Todavía nadie lo canjeó.</p>
                    @else
                        <ul class="divide-y divide-border text-sm">
                            @foreach ($reservations as $r)
                                <li><a href="{{ route('panel.reservations.show', $r) }}" class="flex items-center justify-between gap-3 py-2.5 hover:text-primary">
                                    <span class="min-w-0"><span class="block truncate font-medium">{{ $r->client_name }}</span>
                                        <span class="block text-xs text-muted">{{ $r->code }} · {{ Ui::date($r->event_date) }}</span></span>
                                    <x-panel.status-badge :status="$r->status" />
                                </a></li>
                            @endforeach
                        </ul>
                        <p class="mt-3 text-xs text-muted">Las reservas canceladas no cuentan como uso.</p>
                    @endif
                </x-panel.card>
                @if ($reservations->isEmpty())
                    <x-panel.card title="Eliminar">
                        <x-panel.delete-button :action="route('panel.vouchers.destroy', $v)" what="este vale" />
                    </x-panel.card>
                @endif
            </div>
        @endif
    </div>
@endsection
