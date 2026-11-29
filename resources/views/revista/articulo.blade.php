@extends('layouts.app')

@section('title', $articulo->titulo.' — '.$articulo->numero->revista->nombre)
@section('description', $articulo->resumen)
@section('og_type', 'article')

@push('schema')
@php
    $articleSchema = [
        '@'.'context' => 'https://schema.org',
        '@type' => 'ScholarlyArticle',
        'headline' => $articulo->titulo,
        'datePublished' => $articulo->fecha?->toAtomString(),
        'author' => collect($articulo->autores)->map(fn ($name) => ['@type' => 'Person', 'name' => $name])->all(),
        'isPartOf' => ['@type' => 'PublicationIssue', 'name' => $articulo->numero->titulo],
        'mainEntityOfPage' => url()->current(),
    ];
@endphp
<script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
<x-breadcrumb-schema :items="[
    ['name' => 'Inicio', 'url' => route('home')],
    ['name' => 'Revista', 'url' => route('revista')],
    ['name' => $numero->titulo, 'url' => route('revista.numero', $numero)],
    ['name' => $articulo->titulo, 'url' => url()->current()],
]" />
@endpush

@section('content')
    {{-- This page has no journal banner (its headline is the article title), so
         the section bar sits right under the site menu and stays sticky. --}}
    @include('revista.partials.nav')

    <section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
    <article class="min-w-0 max-w-3xl">
        <a href="{{ route('revista.numero', $numero) }}" wire:navigate.hover class="enlace-acento inline-flex items-center gap-2 text-sm"><x-ui-icon name="arrow-left" /> Volver al número</a>
        <p class="mt-6 text-sm text-stone-500">{{ $articulo->categoria }}</p>
        <h1 class="mt-2 text-3xl leading-tight text-navy-950 md:text-4xl">{{ $articulo->titulo }}</h1>
        <p class="mt-4 text-base font-medium text-stone-700">{{ implode(' · ', $articulo->autores ?? []) }}</p>
        <div class="mt-3 flex flex-wrap gap-4 text-sm text-stone-500">
            @if($articulo->fecha)<time>{{ $articulo->fecha->translatedFormat('d \d\e F \d\e Y') }}</time>@endif
            @if ($articulo->paginas)<span>pp. {{ $articulo->paginas }}</span>@endif
            @if ($articulo->doi)<span>DOI: {{ $articulo->doi }}</span>@endif
        </div>
        @if ($articulo->resumen)<div class="mt-8 border-t border-stone-200 pt-6 leading-relaxed text-stone-600">{{ $articulo->resumen }}</div>@endif
        @if ($articulo->contenido)<div class="prose-editorial mt-10">{{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($articulo->contenido) }}</div>@endif
        @if ($articulo->pdf_url)<a href="{{ $articulo->pdf_url }}" target="_blank" rel="noopener" class="boton-revista mt-10">Descargar PDF</a>@endif
    </article>

    <aside aria-label="Información de la revista">
        <x-revista-lateral :revista="$articulo->numero->revista" :presentacion="false" />
    </aside>
    </div>
    </section>
@endsection
