{{-- Testimonio nuevo o editado. Traslado de TestimonialForm.tsx. --}}
@extends('layouts.panel', ['title' => $testimonial ? $testimonial->name : 'Nuevo testimonio'])

@section('content')
    @php $t = $testimonial; @endphp
    <x-panel.page-title :title="$t ? $t->name : 'Nuevo testimonio'">
        <x-slot:back><x-panel.back-link :href="route('panel.testimonials')">Testimonios</x-panel.back-link></x-slot:back>
    </x-panel.page-title>
    <form method="POST" action="{{ $t ? route('panel.testimonials.update', $t) : route('panel.testimonials.store') }}" novalidate class="max-w-3xl space-y-6">
        @csrf
        @if ($t) @method('PUT') @endif
        <x-panel.card title="Testimonio">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-panel.field label="Nombre o iniciales" name="name" :value="$t?->name" placeholder="María G." />
                <x-panel.field label="Evento o sesión" name="event" :value="$t?->event" placeholder="Sesión familiar" />
                <x-panel.field label="Lo que dijo" name="quote" class="sm:col-span-2">
                    <textarea id="field-quote" name="quote" rows="4" maxlength="500" class="{{ \App\Support\Ui::PANEL_INPUT }}">{{ old('quote', $t?->quote) }}</textarea>
                </x-panel.field>
                <x-panel.image-field name="image" label="Foto (opcional)" :value="$t?->image" aspect="aspect-square" class="sm:col-span-2" />
                <x-panel.field label="Orden" name="sortOrder" type="number" min="0" :value="$t?->sort_order ?? 1" />
                <x-panel.check name="active" label="Visible en la web" hint="Con autorización del cliente." :checked="$t?->active ?? true" class="self-end pb-2" />
            </div>
        </x-panel.card>
        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar</button>
            <a href="{{ route('panel.testimonials') }}" class="{{ \App\Support\Ui::panelButton('outline') }}">Cancelar</a>
        </div>
    </form>
    @if ($t)
        <div class="mt-6"><x-panel.delete-button :action="route('panel.testimonials.destroy', $t)" what="este testimonio" /></div>
    @endif
@endsection
