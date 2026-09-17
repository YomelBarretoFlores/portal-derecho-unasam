@extends('layouts.app')
@section('title', 'Número actual — '.$revista->nombre_corto)

@section('content')
<x-revista-hero title="Actual" :subtitle="$numero ? 'Número vigente de '.$revista->nombre_corto.'.' : 'La colección editorial de '.$revista->nombre_corto.' comenzará con su primer número.'" :revista="$revista" />

<section class="mx-auto max-w-7xl px-6 py-16 md:py-20">
    {{-- Dos columnas: el número a la izquierda y, a la derecha, lo que un autor
         viene buscando. Mientras no haya primer número publicado, la columna de
         la derecha es lo único que sostiene la página: sin ella «Actual» era
         una caja vacía con una frase. --}}
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_23rem] lg:gap-14">

        <div>
            @if ($numero)
                <div class="grid gap-10 sm:grid-cols-[16rem_minmax(0,1fr)]">
                    @if ($numero->portada_url)
                        <img src="{{ $numero->portada_url }}" alt="Portada de {{ $numero->titulo }}"
                             class="reveal w-full rounded-[1.25rem] border border-stone-200 shadow-card">
                    @else
                        <div class="reveal paper-grid flex aspect-[4/5] flex-col items-center justify-center gap-3 rounded-[1.25rem] border border-stone-200 text-granate-800">
                            <x-ui-icon name="document" class="h-16 w-16" />
                            <span class="text-sm font-semibold uppercase tracking-wider">PDF</span>
                        </div>
                    @endif

                    <div class="reveal" data-reveal-delay="0.08">
                        <p class="eyebrow">Vol. {{ $numero->volumen }} · Núm. {{ $numero->numero }}</p>
                        <h2 class="mt-4 text-3xl md:text-4xl">{{ $numero->titulo }}</h2>
                        <span class="mt-5 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>
                        @if ($numero->descripcion)
                            <p class="mt-6 text-lg leading-relaxed text-stone-600">{{ $numero->descripcion }}</p>
                        @endif
                        <p class="mt-4 text-sm text-stone-500">{{ $numero->fecha_publicacion?->translatedFormat('F Y') }}</p>
                        <div class="mt-8 flex flex-wrap gap-3">
                            <a class="btn btn-primary" href="{{ route('revista.numero', $numero) }}" wire:navigate.hover>Ver artículos</a>
                            @if ($numero->pdf_url)
                                <a class="btn btn-ghost" href="{{ $numero->pdf_url }}" target="_blank" rel="noopener">Descargar número completo (PDF)</a>
                            @endif
                        </div>
                    </div>
                </div>
            @else
                <div class="reveal editorial-empty grid gap-8 md:grid-cols-[8rem_1fr] md:items-center">
                    <div class="flex h-28 w-28 flex-col items-center justify-center gap-2 rounded-[1.25rem] border border-granate-200 bg-white text-granate-800">
                        <x-ui-icon name="document" class="h-10 w-10" />
                        <span class="text-xs font-semibold uppercase tracking-wider">PDF</span>
                    </div>
                    <div>
                        <p class="eyebrow">Primera edición</p>
                        <h2 class="mt-3 text-3xl">{{ $revista->nombre_corto }} inicia su colección editorial</h2>
                        <p class="mt-4 leading-relaxed text-stone-600">El primer número se presentará en esta sección para su consulta y descarga en formato PDF.</p>
                        <a href="{{ route('revista.envios') }}" wire:navigate.hover class="btn btn-primary mt-7">Presentar un manuscrito</a>
                    </div>
                </div>
            @endif
        </div>

        <aside class="lg:sticky lg:top-[calc(var(--alto-barra,4rem)_+_5rem)] lg:self-start" aria-label="Información de la revista">
            <x-revista-lateral :revista="$revista" />
        </aside>
    </div>
</section>
@endsection
