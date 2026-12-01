{{--
    Generar varios vales de una vez: cuántos y sus datos comunes. Cada uno
    recibe su propio código "AK-XXXXXX" (sin letras que se confunden: 0/O,
    1/I/L). Al terminar se listan para copiarlos o descargarlos e imprimirlos.
--}}
@extends('layouts.panel', ['title' => 'Generar vales'])
@use('App\Support\Ui')

@section('content')
    <x-panel.page-title title="Generar vales" description="Crea varios vales iguales de una vez. Cada uno recibe su propio código que empieza con AK, listo para ponerlo en el vale impreso.">
        <x-slot:back><x-panel.back-link :href="route('panel.vouchers')">Vales</x-panel.back-link></x-slot:back>
    </x-panel.page-title>

    <form method="POST" action="{{ route('panel.vouchers.generate.store') }}" novalidate class="max-w-2xl space-y-6" x-data="{ sending: false, count: {{ (int) old('count', 10) }} }" @submit="sending = true">
        @csrf
        <x-panel.card title="Vales a generar">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-panel.field label="¿Cuántos?" name="count" type="number" min="1" max="{{ \App\Domain\Vouchers::MAX_BATCH }}" :value="10" x-model.number="count"
                    hint="Hasta {{ \App\Domain\Vouchers::MAX_BATCH }} por vez." />
                <x-panel.field label="Usos por vale" name="maxUses" type="number" min="1" :value="1" hint="1 = cada vale lo canjea un solo cliente." />
                <x-panel.field label="¿Para qué son?" name="description" placeholder="Sorteo de Navidad 2026" class="sm:col-span-2" />
                <x-panel.field label="Servicio" name="serviceId" hint="Déjalo en «Cualquier servicio» si sirven para todo.">
                    <select id="field-serviceId" name="serviceId" class="{{ Ui::PANEL_INPUT }}">
                        <option value="">Cualquier servicio</option>
                        @foreach ($services as $s)
                            <option value="{{ $s->id }}" @selected(old('serviceId') === $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </x-panel.field>
                <x-panel.field label="Vencen (opcional)" name="expiresOn" type="date" hint="Último día en que se pueden canjear." />
                <x-panel.field label="Notas internas (opcional)" name="notes" class="sm:col-span-2">
                    <textarea id="field-notes" name="notes" rows="2" maxlength="1000" class="{{ Ui::PANEL_INPUT }}" placeholder="Dónde se entregarán, campaña…">{{ old('notes') }}</textarea>
                </x-panel.field>
            </div>
            <p class="mt-5 rounded-xl bg-elevated p-3 text-sm text-muted">Ejemplo de código: <span class="font-mono font-semibold text-primary">{{ \App\Domain\Vouchers::suggestCode() }}</span></p>
        </x-panel.card>
        <div class="flex gap-3">
            <button type="submit" :disabled="sending" class="{{ Ui::panelButton() }}">
                <x-lucide-ticket class="size-4" aria-hidden="true" /> <span x-text="sending ? 'Generando…' : `Generar ${count || ''} ${count === 1 ? 'vale' : 'vales'}`">Generar vales</span>
            </button>
            <a href="{{ route('panel.vouchers') }}" class="{{ Ui::panelButton('outline') }}">Cancelar</a>
        </div>
    </form>
@endsection
