{{--
    Páginas internas sencillas (servicios, portafolio, nuestra historia,
    paquetes): encabezado editable en el panel y sus bloques.
    Recibe $page (id) y $texts (encabezado, descripción y cierre).
--}}
@extends('layouts.web')

@section('content')
    <x-web.page-header :eyebrow="$texts['eyebrow']" :title="$texts['title']" :description="$texts['description']" />

    @switch($page)
        @case('servicios')
            @include('web.blocks.services', ['section' => ['eyebrow' => '', 'title' => 'Nuestros servicios', 'description' => '']])
            @include('web.blocks.cta', ['title' => $texts['closingTitle'], 'text' => $texts['closingText'], 'button' => ['label' => 'Pedir propuesta a medida', 'href' => '/cotizar']])
            @break
        @case('portafolio')
            @include('web.blocks.portfolio', ['section' => ['title' => 'Trabajos recientes'], 'all' => true])
            @include('web.blocks.testimonials', ['section' => ['eyebrow' => 'Testimonios', 'title' => 'Lo que dicen de nosotros', 'description' => '']])
            @break
        @case('historia')
            @include('web.blocks.story', ['story' => $pages['story'], 'featured' => true])
            @include('web.blocks.process', ['section' => ['eyebrow' => 'Cómo trabajamos', 'title' => 'Nuestro proceso', 'description' => '']])
            @include('web.blocks.cta', ['title' => $texts['closingTitle'], 'text' => $texts['closingText']])
            @break
        @case('paquetes')
            @include('web.blocks.packages', ['section' => ['eyebrow' => '', 'title' => 'Compara y elige', 'description' => ''], 'initialCategory' => $initialCategory])
            @include('web.blocks.faq', ['section' => ['eyebrow' => 'Dudas', 'title' => 'Preguntas frecuentes', 'description' => '']])
            @break
    @endswitch
@endsection
