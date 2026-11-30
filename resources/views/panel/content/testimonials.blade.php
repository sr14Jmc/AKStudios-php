{{-- Testimonios: opiniones de clientes, publicadas con su autorización. Traslado de TestimonialsView. --}}
@extends('layouts.panel', ['title' => 'Testimonios'])

@section('content')
    <x-panel.page-title title="Testimonios" description="Opiniones de clientes, publicadas con su autorización. Si no hay ninguna activa, la sección no aparece en la web.">
        <x-slot:actions><a href="{{ route('panel.testimonials.create') }}" class="{{ \App\Support\Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nuevo testimonio</a></x-slot:actions>
    </x-panel.page-title>
    <x-panel.item-list show-image empty="Aún no hay testimonios" :items="$items->map(fn ($t) => [
        'url' => route('panel.testimonials.edit', $t),
        'title' => $t->name.' · '.$t->event,
        'detail' => '“'.$t->quote.'”',
        'image' => $t->image,
        'dimmed' => ! $t->active,
        'badges' => $t->active ? [] : [['Oculto', 'muted']],
    ])->all()" />
@endsection
