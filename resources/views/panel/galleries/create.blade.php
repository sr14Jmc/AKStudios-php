{{--
    Nueva galería sin reserva: para clientes que contrataron en persona o por
    WhatsApp. Si su número ya está en Clientes se usa esa ficha; si no, se
    crea. Desde la ficha del cliente llega con su nombre y WhatsApp escritos.
--}}
@extends('layouts.panel', ['title' => 'Nueva galería'])

@section('content')
    <x-panel.page-title title="Nueva galería" description="Para un cliente que contrató en persona o por WhatsApp, sin reserva en el sistema. Si ya tiene reserva, créala desde la reserva para que quede en su historial.">
        <x-slot:back><x-panel.back-link :href="route('panel.galleries')">Galerías</x-panel.back-link></x-slot:back>
    </x-panel.page-title>
    <form method="POST" action="{{ route('panel.galleries.storeForClient') }}" novalidate class="max-w-2xl space-y-6"
        x-data="{ sending: false }" @submit="sending = true">
        @csrf
        <x-panel.card title="Cliente">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-panel.field label="Nombre completo" name="fullName" :value="$client?->full_name" placeholder="Rosa Huamán" autocomplete="off" />
                <x-panel.field label="WhatsApp" name="phone" :value="$client?->phone" inputmode="tel" placeholder="999 111 222" autocomplete="off"
                    hint="Si el número ya está en Clientes, se usa su ficha." />
            </div>
        </x-panel.card>
        <x-panel.card title="Galería">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-panel.field label="Título" name="title" placeholder="Sesión familiar de Rosa" class="sm:col-span-2" />
                <x-panel.field label="Fotos que elige el cliente" name="selectionLimit" type="number" min="0" :value="0" hint="Las que incluye lo que contrató. 0 = sin límite." />
            </div>
        </x-panel.card>
        <div class="flex gap-3">
            <button type="submit" :disabled="sending" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-images class="size-4" aria-hidden="true" /> Crear galería</button>
            <a href="{{ route('panel.galleries') }}" class="{{ \App\Support\Ui::panelButton('outline') }}">Cancelar</a>
        </div>
    </form>
@endsection
