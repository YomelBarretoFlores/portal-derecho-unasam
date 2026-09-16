@extends('layouts.app')

@section('content')
    {{-- Barra de progreso de lectura. Es CSS puro ligado al scroll: donde el
         navegador no soporta scroll-timeline se queda en scaleX(0), o sea
         invisible, y no hace falta ningún respaldo. --}}
    <div class="barra-progreso" aria-hidden="true"></div>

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

    {{-- Las tres piezas de abajo son MAQUETAS. Cada archivo explica en su
         cabecera qué parte de su contenido es real y qué parte es de relleno,
         y qué haría falta para conectarlas al panel. Se incluyen aquí para
         poder juzgar la forma; ninguna debería llegar a producción tal cual. --}}
    @include('sections.testimonios')
    @include('sections.preguntas')
    @include('sections.cierre')
@endsection
