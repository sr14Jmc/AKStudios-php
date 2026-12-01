{{--
    Inicio (/): las secciones en el orden y con los textos de Panel → Textos
    de la web. Las ocultas no se muestran. Las que no son la portada van en
    .cv-auto: el navegador no las dibuja hasta que se acercan a la pantalla
    (solo si tienen contenido: una sección vacía no deja hueco).
--}}
@extends('layouts.web')

@section('content')
    @foreach ($pages['home'] as $section)
        @continue(! $section['enabled'])
        @if ($section['id'] === 'hero')
            @include('web.blocks.hero', ['hero' => $pages['hero']])
            @continue
        @endif
        @php ob_start(); @endphp
        @switch($section['id'])
            @case('story')
                @include('web.blocks.story', ['story' => $pages['story']])
                @break
            @case('cta')
                @include('web.blocks.cta', ['title' => $section['title'], 'text' => $section['description']])
                @break
            @default
                @include('web.blocks.'.$section['id'], ['section' => $section])
        @endswitch
        @php $html = trim(ob_get_clean()); @endphp
        @if ($html !== '')
            <div class="cv-auto">{!! $html !!}</div>
        @endif
    @endforeach
@endsection
