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
    {{-- Estas dos páginas no llevan la banda granate —su titular es el del
         número o el del artículo, no el de la revista—, así que la barra de
         secciones va directamente bajo el menú del sitio. Sigue siendo
         pegajosa: el lector llega aquí desde dentro de la publicación y tiene
         que poder volver a cualquier sección sin subir del todo. --}}
    @include('revista.partials.nav')

    <section class="relative overflow-hidden border-b border-stone-200 bg-paper-deep">
        <div class="aurora -top-28 right-[-5rem] h-[24rem] w-[24rem] aurora-granate" aria-hidden="true"></div>
        <div class="relative mx-auto max-w-7xl px-6 py-16">
            <a href="{{ route('revista') }}" wire:navigate.hover class="link-arrow inline-flex items-center gap-2 text-sm font-semibold" style="color: var(--acento)"><x-ui-icon name="arrow-left" /> Todos los números</a>
            <p class="eyebrow mt-8">Vol. {{ $numero->volumen }} · Núm. {{ $numero->numero }}</p>
            <h1 class="reveal mt-3 max-w-4xl text-4xl leading-tight md:text-6xl">{{ $numero->titulo }}</h1>
            @if ($numero->descripcion)<p class="mt-5 max-w-2xl text-lg leading-relaxed text-stone-600">{{ $numero->descripcion }}</p>@endif
            <div class="mt-6 flex flex-wrap gap-4 text-sm text-stone-500">
                @if($numero->fecha_publicacion)<time>{{ $numero->fecha_publicacion->translatedFormat('F Y') }}</time>@endif
                @if ($numero->pdf_url)<a href="{{ $numero->pdf_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 font-semibold text-granate-700">Descargar número completo <x-ui-icon name="external-link" /></a>@endif
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-6 py-16">
        <form method="get" class="grid gap-3 md:grid-cols-[1fr_16rem_auto]" role="search">
            <input name="q" value="{{ $q }}" type="search" aria-label="Buscar artículo" placeholder="Título o resumen…" class="campo text-sm">
            <select name="categoria" aria-label="Categoría" class="campo text-sm">
                <option value="">Todas las categorías</option>
                @foreach ($categorias as $item)<option value="{{ $item }}" @selected($categoria === $item)>{{ $item }}</option>@endforeach
            </select>
            <button class="btn btn-primary" type="submit">Filtrar</button>
        </form>

        @if ($articulos->isEmpty())
            <x-empty-state class="mt-10" title="No hay artículos disponibles" description="Este número todavía no tiene artículos públicos que coincidan con los criterios seleccionados." action="Volver a la revista" :href="route('revista')" />
        @else
            <div class="mt-10 grid gap-6 md:grid-cols-2">@foreach ($articulos as $articulo)<x-revista-card :articulo="$articulo" :numero="$numero" />@endforeach</div>
            <div class="mt-10">{{ $articulos->links() }}</div>
        @endif
    </section>
@endsection
