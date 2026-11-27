{{-- Ficha de cliente nueva o editada. El DNI y las notas son privados: solo los ve el equipo. Traslado de ClientForm.tsx. --}}
@extends('layouts.panel', ['title' => $client ? 'Editar cliente' : 'Nuevo cliente'])

@section('content')
    <x-panel.page-title :title="$client ? 'Editar cliente' : 'Nuevo cliente'" :description="$client ? $client->full_name : 'Por ejemplo, alguien que llamó o vino al estudio.'">
        <x-slot:back><x-panel.back-link :href="$client ? route('panel.clients.show', $client) : route('panel.clients')">{{ $client ? $client->full_name : 'Clientes' }}</x-panel.back-link></x-slot:back>
    </x-panel.page-title>

    <form method="POST" action="{{ $client ? route('panel.clients.update', $client) : route('panel.clients.store') }}" novalidate class="max-w-3xl space-y-6">
        @csrf
        @if ($client) @method('PUT') @endif
        <x-panel.card title="Datos del cliente">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-panel.field label="Nombre completo" name="fullName" :value="$client?->full_name" autocomplete="off" class="sm:col-span-2" />
                <x-panel.field label="WhatsApp" name="phone" type="tel" :value="$client?->phone" placeholder="+51 9…" />
                <x-panel.field label="Correo (opcional)" name="email" type="email" :value="$client?->email" />
                <x-panel.field label="DNI / documento (opcional)" name="documentId" :value="$client?->document_id" maxlength="20" hint="Dato privado, solo lo ve el equipo." />
                <x-panel.field label="Notas internas" name="notes" class="sm:col-span-2" hint="Preferencias, cómo prefiere que lo contacten, etc.">
                    <textarea id="field-notes" name="notes" rows="4" maxlength="2000" class="{{ \App\Support\Ui::PANEL_INPUT }}">{{ old('notes', $client?->notes) }}</textarea>
                </x-panel.field>
            </div>
        </x-panel.card>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar</button>
            <a href="{{ $client ? route('panel.clients.show', $client) : route('panel.clients') }}" class="{{ \App\Support\Ui::panelButton('outline') }}">Cancelar</a>
        </div>
    </form>
@endsection
