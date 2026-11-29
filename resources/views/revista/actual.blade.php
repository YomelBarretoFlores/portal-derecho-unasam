@extends('layouts.app')
@section('title', 'Número actual — '.$revista->nombre_corto)

@section('content')
<x-revista-hero title="Actual" :subtitle="$numero ? 'Número vigente de '.$revista->nombre_corto.'.' : 'La colección editorial de '.$revista->nombre_corto.' comenzará con su primer número.'" :revista="$revista" />

<section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div class="min-w-0">
            @if ($numero)
                <div class="grid gap-8 sm:grid-cols-[14rem_minmax(0,1fr)]">
                    @if ($numero->portada_url)
                        <img src="{{ $numero->portada_url }}" alt="Portada de {{ $numero->titulo }}"
                             class="w-full rounded-lg border border-stone-200">
                    @else
                        <div class="flex aspect-[4/5] flex-col items-center justify-center gap-3 rounded-lg border border-stone-200 bg-stone-50 text-navy-950">
                            <x-ui-icon name="document" class="h-16 w-16" />
                            <span class="text-sm font-semibold uppercase tracking-wider">PDF</span>
                        </div>
                    @endif

                    <div>
                        <p class="text-sm text-stone-500">Vol. {{ $numero->volumen }} · Núm. {{ $numero->numero }}</p>
                        <h2 class="mt-2 text-3xl text-navy-950">{{ $numero->titulo }}</h2>
                        @if ($numero->descripcion)
                            <p class="mt-4 leading-relaxed text-stone-600">{{ $numero->descripcion }}</p>
                        @endif
                        <p class="mt-3 text-sm text-stone-500">{{ $numero->fecha_publicacion?->translatedFormat('F Y') }}</p>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <a class="boton-revista" href="{{ route('revista.numero', $numero) }}" wire:navigate.hover>Ver artículos</a>
                            @if ($numero->pdf_url)
                                <a class="boton-revista" href="{{ $numero->pdf_url }}" target="_blank" rel="noopener">Descargar número completo (PDF)</a>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="grid gap-8 border-y border-stone-200 py-8 md:grid-cols-[8rem_1fr] md:items-center">
                    <div class="flex h-28 w-28 flex-col items-center justify-center gap-2 rounded-lg border border-stone-200 bg-white text-navy-950">
                        <x-ui-icon name="document" class="h-10 w-10" />
                        <span class="text-xs font-semibold uppercase tracking-wider">PDF</span>
                    </div>
                    <div>
                        <h2 class="text-3xl text-navy-950">{{ $revista->nombre_corto }} inicia su colección editorial</h2>
                        <p class="mt-4 leading-relaxed text-stone-600">El primer número se presentará en esta sección para su consulta y descarga en formato PDF.</p>
                        <a href="{{ route('revista.envios') }}" wire:navigate.hover class="boton-revista mt-6">Presentar un manuscrito</a>
                    </div>
                </div>
            @endif
        </div>

        <aside aria-label="Información de la revista">
            <x-revista-lateral :revista="$revista" />
        </aside>
    </div>
</section>
@endsection
