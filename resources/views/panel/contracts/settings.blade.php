{{--
    Ajustes → Contrato (solo administradores): datos fijos que salen en todos
    los contratos (representante y su DNI, dirección y contactos de la
    portada) y textos por defecto de entrega y pago. Las cláusulas no se
    editan aquí. Variable: $s. Traslado de ContractSettingsForm.tsx.
--}}
@extends('layouts.panel', ['title' => 'Contrato'])
@use('App\Support\Ui')

@section('content')
    @php
        $area = Ui::PANEL_INPUT.' min-h-24 leading-relaxed';
        $deadlines = old('deadlines') !== null ? (is_array(old('deadlines')) ? implode("\n", old('deadlines')) : old('deadlines')) : implode("\n", $s['deadlines']);
    @endphp
    <x-panel.page-title title="Contrato" description="Datos fijos de los contratos. Las cláusulas son la plantilla del estudio y no cambian." />

    <form method="POST" action="{{ route('panel.contract.save') }}" novalidate class="max-w-4xl space-y-6">
        @csrf
        @method('PUT')
        <x-panel.card title="Representante y estudio">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-panel.field label="Representante (firma)" name="representative" :value="$s['representative']" />
                <x-panel.field label="DNI del representante" name="representativeDocument" :value="$s['representativeDocument']" inputmode="numeric" maxlength="12" />
                <x-panel.field label="Dirección" name="address" :value="$s['address']" />
                <x-panel.field label="Lugar de firma" name="place" :value="$s['place']" hint="«En Perú, con fecha…»" />
                <x-panel.field label="Teléfono del estudio" name="phone" :value="$s['phone']" />
                <x-panel.field label="Correo del estudio" name="email" type="email" :value="$s['email']" />
            </div>
        </x-panel.card>

        <x-panel.card title="Contactos de la portada (hasta 4)">
            <div class="space-y-4">
                @for ($i = 0; $i < 4; $i++)
                    @php $c = $s['contacts'][$i] ?? ['name' => '', 'phone' => '', 'email' => '']; @endphp
                    <div class="grid gap-3 sm:grid-cols-3">
                        <x-panel.field :label="'Nombre '.($i + 1)" :name="'contacts.'.$i.'.name'">
                            <input id="field-contacts.{{ $i }}.name" name="contacts[{{ $i }}][name]" value="{{ old("contacts.$i.name", $c['name']) }}" class="{{ Ui::PANEL_INPUT }}">
                        </x-panel.field>
                        <x-panel.field label="Teléfono" :name="'contacts.'.$i.'.phone'">
                            <input id="field-contacts.{{ $i }}.phone" name="contacts[{{ $i }}][phone]" value="{{ old("contacts.$i.phone", $c['phone']) }}" class="{{ Ui::PANEL_INPUT }}">
                        </x-panel.field>
                        <x-panel.field label="Correo" :name="'contacts.'.$i.'.email'">
                            <input id="field-contacts.{{ $i }}.email" name="contacts[{{ $i }}][email]" type="email" value="{{ old("contacts.$i.email", $c['email']) }}" class="{{ Ui::PANEL_INPUT }}">
                        </x-panel.field>
                    </div>
                @endfor
            </div>
        </x-panel.card>

        <x-panel.card title="Textos por defecto">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['videoFormat' => 'Formato de entrega video', 'photoFormat' => 'Formato de entrega fotografía'] as $key => $label)
                    <x-panel.field :label="$label" :name="$key">
                        <textarea id="field-{{ $key }}" name="{{ $key }}" rows="4" class="{{ $area }}">{{ old($key, $s[$key]) }}</textarea>
                    </x-panel.field>
                @endforeach
                <x-panel.field label="Plazos de entrega (una línea cada uno)" name="deadlines">
                    <textarea id="field-deadlines" name="deadlines" rows="4" class="{{ $area }}">{{ $deadlines }}</textarea>
                </x-panel.field>
                <x-panel.field label="El saldo se paga…" name="balanceMoment">
                    <textarea id="field-balanceMoment" name="balanceMoment" rows="4" class="{{ $area }}">{{ old('balanceMoment', $s['balanceMoment']) }}</textarea>
                </x-panel.field>
            </div>
        </x-panel.card>

        <div class="flex justify-end">
            <button type="submit" class="{{ Ui::panelButton() }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar</button>
        </div>
    </form>
@endsection
