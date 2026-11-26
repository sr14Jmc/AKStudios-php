{{--
    Inicio (/): las secciones en el orden y con los textos de Panel → Textos
    de la web. Las ocultas no se muestran.
--}}
@extends('layouts.web')

@section('content')
    @foreach ($pages['home'] as $section)
        @continue(! $section['enabled'])
        @switch($section['id'])
            @case('hero')
                @include('web.blocks.hero', ['hero' => $pages['hero']])
                @break
            @case('story')
                @include('web.blocks.story', ['story' => $pages['story']])
                @break
            @case('cta')
                @include('web.blocks.cta', ['title' => $section['title'], 'text' => $section['description']])
                @break
            @default
                @include('web.blocks.'.$section['id'], ['section' => $section])
        @endswitch
    @endforeach
@endsection
