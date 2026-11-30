{{--
    Datos y redes: teléfonos de WhatsApp (1 a 4), correo, ciudad, redes
    sociales y lemas que aparecen en toda la web. Traslado de SiteForm.tsx.
--}}
@extends('layouts.panel', ['title' => 'Datos y redes'])
@use('App\Support\Ui')

@section('content')
    @php
        $phones = old('phones', array_map(fn ($p) => ['label' => $p['label'], 'display' => $p['display']], $site['phones']));
        $input = Ui::PANEL_INPUT;
    @endphp
    <x-panel.page-title title="Datos y redes" description="Teléfonos, correo, ciudad, redes sociales y lemas que aparecen en toda la web." />

    <form method="POST" action="{{ route('panel.site.save') }}" novalidate class="max-w-3xl space-y-6"
        x-data="{ phones: @js(array_values($phones)).map((p, i) => ({ ...p, key: i })), next: 100, errors: @js($errors->getMessages()) }">
        @csrf
        @method('PUT')
        <x-panel.card title="WhatsApp y contacto">
            <div class="space-y-4">
                <template x-for="(phone, i) in phones" :key="phone.key">
                    <div class="grid gap-3 rounded-xl border border-border p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                        <div>
                            <label :for="`phone-label-${phone.key}`" class="mb-1.5 block text-sm font-medium" x-text="i === 0 ? 'Etiqueta (principal)' : 'Etiqueta'"></label>
                            <input :id="`phone-label-${phone.key}`" :name="`phones[${i}][label]`" x-model="phone.label" placeholder="WhatsApp principal" class="{{ $input }}">
                            <p x-show="errors[`phones.${i}.label`]" x-text="errors[`phones.${i}.label`]?.[0]" class="mt-1.5 text-sm text-danger"></p>
                        </div>
                        <div>
                            <label :for="`phone-number-${phone.key}`" class="mb-1.5 block text-sm font-medium">Número</label>
                            <input :id="`phone-number-${phone.key}`" :name="`phones[${i}][display]`" x-model="phone.display" type="tel" placeholder="+51 953 119 385" class="{{ $input }}">
                            <p x-show="errors[`phones.${i}.display`]" x-text="errors[`phones.${i}.display`]?.[0]" class="mt-1.5 text-sm text-danger"></p>
                        </div>
                        <button type="button" :disabled="phones.length === 1" @click="phones.splice(i, 1)" class="{{ Ui::panelButton('ghost', 'h-[46px]') }}" aria-label="Quitar número">
                            <x-lucide-trash-2 class="size-4" />
                        </button>
                    </div>
                </template>
                @if ($errors->has('phones'))<p class="text-sm text-danger">{{ $errors->first('phones') }}</p>@endif
                <button type="button" x-show="phones.length < 4" @click="phones.push({ label: '', display: '', key: next++ })" class="{{ Ui::panelButton('outline') }}">
                    <x-lucide-plus class="size-4" aria-hidden="true" /> Agregar número
                </button>
                <div class="grid gap-5 pt-2 sm:grid-cols-2">
                    <x-panel.field label="Correo" name="email" type="email" :value="$site['email']" />
                    <x-panel.field label="Ciudad" name="city" :value="$site['city']" />
                </div>
            </div>
        </x-panel.card>

        <x-panel.card title="Redes sociales">
            <div class="grid gap-5 sm:grid-cols-2">
                @foreach (\App\Http\Requests\Panel\SiteForm::SOCIALS as $key => [$label, $placeholder])
                    <x-panel.field :label="$label" :name="'socials.'.$key" hint="Vacío = no se muestra.">
                        <input id="field-socials.{{ $key }}" name="socials[{{ $key }}]" type="url" value="{{ old("socials.$key", $site['socials'][$key] ?? '') }}" placeholder="{{ $placeholder }}" class="{{ $input }}"
                            @error("socials.$key") aria-invalid="true" @enderror>
                    </x-panel.field>
                @endforeach
            </div>
        </x-panel.card>

        <x-panel.card title="Identidad">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-panel.field label="Nombre del estudio" name="name" :value="$site['name']" />
                <x-panel.field label="Lema del logotipo" name="tagline" :value="$site['tagline']" />
                <x-panel.field label="Lema comercial" name="motto" :value="$site['motto']" class="sm:col-span-2" />
                <x-panel.field label="Descripción" name="description" hint="Aparece en Google y en el pie de la web." class="sm:col-span-2">
                    <textarea id="field-description" name="description" rows="3" maxlength="300" class="{{ $input }}">{{ old('description', $site['description']) }}</textarea>
                </x-panel.field>
            </div>
        </x-panel.card>

        <button type="submit" class="{{ Ui::panelButton() }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar datos</button>
    </form>
@endsection
