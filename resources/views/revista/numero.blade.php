@extends('layouts.app')

@section('title', $numero->titulo.' — '.$numero->revista->nombre)
@section('description', $numero->descripcion ?: 'Artículos publicados en el volumen '.$numero->volumen.', número '.$numero->numero.'.')
@section('og_image', $numero->portada_url ?: asset('img/escudo-unasam.png'))

@push('schema')
<x-breadcrumb-schema :items="[
    ['name' => 'Inicio', 'url' => route('home')],
    ['name' => 'Revista', 'url' => route('revista')],
    ['name' => $numero->titulo, 'url' => url()->current()],
]" />
@endpush

@section('content')
    {{-- This page has no journal banner (its headline is the issue title), so
         the section bar sits right under the site menu and stays sticky. --}}
    @include('revista.partials.nav')

    <section class="border-b border-stone-200 bg-white">
        <div class="mx-auto max-w-7xl px-6 py-10">
            <a href="{{ route('revista') }}" wire:navigate.hover class="enlace-acento inline-flex items-center gap-2 text-sm"><x-ui-icon name="arrow-left" /> Todos los números</a>
            <p class="mt-6 text-sm text-stone-500">Vol. {{ $numero->volumen }} · Núm. {{ $numero->numero }}</p>
            <h1 class="mt-2 max-w-4xl text-3xl leading-tight text-navy-950 md:text-4xl">{{ $numero->titulo }}</h1>
            @if ($numero->descripcion)<p class="mt-4 max-w-2xl leading-relaxed text-stone-600">{{ $numero->descripcion }}</p>@endif
            <div class="mt-4 flex flex-wrap gap-4 text-sm text-stone-500">
                @if($numero->fecha_publicacion)<time>{{ $numero->fecha_publicacion->translatedFormat('F Y') }}</time>@endif
                @if ($numero->pdf_url)<a href="{{ $numero->pdf_url }}" target="_blank" rel="noopener" class="enlace-acento inline-flex items-center gap-2">Descargar número completo <x-ui-icon name="external-link" /></a>@endif
            </div>
        </div>
    </section>

    <section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div class="min-w-0">
        <form method="get" class="grid gap-3 md:grid-cols-[1fr_16rem_auto]" role="search">
            <input name="q" value="{{ $q }}" type="search" aria-label="Buscar artículo" placeholder="Título o resumen…" class="campo text-sm">
            <select name="categoria" aria-label="Categoría" class="campo text-sm">
                <option value="">Todas las categorías</option>
                @foreach ($categorias as $item)<option value="{{ $item }}" @selected($categoria === $item)>{{ $item }}</option>@endforeach
            </select>
            <button class="boton-revista justify-center" type="submit">Filtrar</button>
        </form>

        @if ($articulos->isEmpty())
            <x-revista-vacio class="mt-10" title="No hay artículos disponibles" description="Este número todavía no tiene artículos públicos que coincidan con los criterios seleccionados." action="Volver a la revista" :href="route('revista')" />
        @else
            <ul class="mt-8 divide-y divide-stone-200 border-y border-stone-200">@foreach ($articulos as $articulo)<x-revista-card :articulo="$articulo" :numero="$numero" />@endforeach</ul>
            <div class="mt-10">{{ $articulos->links() }}</div>
        @endif
        </div>

        <aside aria-label="Información de la revista">
            <x-revista-lateral :revista="$numero->revista" :presentacion="false" />
        </aside>
    </div>
    </section>
@endsection
