@extends('layouts.app')

@section('content')
    @include('sections.hero')

    {{-- Los accesos van inmediatamente después del hero: quien llega a un portal
         universitario viene casi siempre a buscar algo concreto —una malla, un
         trámite, un contacto—, y hacerle bajar seis secciones para encontrar el
         índice era el motivo principal de que el sitio no se entendiera. --}}
    @include('sections.accesos')

    @include('sections.about')

    {{-- La producción académica y los datos verificables van antes que la
         actualidad: PRODUCT.md fija como audiencia prioritaria a quien evalúa al
         programa, y esa lectura busca sustancia, no novedades. --}}
    @include('sections.revista-preview')
    @include('sections.stats')
    @include('sections.docentes-preview')

    @include('sections.blog-preview')
@endsection
