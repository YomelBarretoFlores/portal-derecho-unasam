@extends('layouts.app')
@section('title', 'Número actual — '.$revista->nombre_corto)

@php
    $presentacion = $revista->presentacion
        ? \Illuminate\Support\Str::limit(
            \Filament\Forms\Components\RichEditor\RichContentRenderer::make($revista->presentacion)->toText(), 260)
        : null;
@endphp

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

        {{-- Columna de la derecha. Se queda a la vista al desplazar: es lo que
             el autor necesita tener delante mientras lee el número. --}}
        <aside class="lg:sticky lg:top-[calc(var(--alto-barra,4rem)_+_5rem)] lg:self-start">
            <div class="stagger-children flex flex-col gap-5">

                @if ($presentacion)
                    <article class="reveal bloque-color banda-revista overflow-hidden p-7">
                        <div class="greca greca-clara absolute inset-x-0 bottom-0" aria-hidden="true"></div>
                        <p class="chip chip-claro">La revista</p>
                        <h3 class="mt-4 text-2xl text-white">{{ $revista->nombre_corto }}</h3>
                        <p class="mt-4 text-sm leading-relaxed text-white/75">{{ $presentacion }}</p>
                        <a href="{{ route('revista') }}" wire:navigate.hover class="group mt-6 inline-flex items-center gap-3 text-sm font-semibold text-white">
                            Conocer la revista
                            <span class="boton-circular" aria-hidden="true">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                            </span>
                        </a>
                    </article>
                @endif

                @if ($convocatoria)
                    <article class="reveal baldosa baldosa-oro p-7" data-reveal-delay="0.08">
                        <p class="chip">Convocatoria</p>
                        <h3 class="mt-4 text-xl leading-snug text-navy-900">{{ $convocatoria->titulo }}</h3>
                        @if ($convocatoria->resumen)
                            <p class="mt-3 text-sm leading-relaxed text-stone-600">{{ \Illuminate\Support\Str::limit($convocatoria->resumen, 150) }}</p>
                        @endif
                        @if ($convocatoria->fecha_publicacion)
                            <p class="mt-4 text-xs font-medium uppercase tracking-[0.12em] text-stone-500">
                                {{ $convocatoria->fecha_publicacion->translatedFormat('d \d\e F \d\e Y') }}
                            </p>
                        @endif
                        <a href="{{ route('revista.avisos') }}" wire:navigate.hover class="link-arrow group mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-granate-800">
                            Ver todos los avisos
                            <svg class="h-4 w-4 transition group-hover:translate-x-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    </article>
                @endif

                <article class="reveal tarjeta p-7" data-reveal-delay="0.16">
                    <p class="chip">Para autores</p>
                    <h3 class="mt-4 text-xl text-navy-900">Formatos y plantillas</h3>
                    @if ($formatos->isNotEmpty())
                        <ul class="mt-5 space-y-px">
                            @foreach ($formatos as $formato)
                                <li>
                                    <a href="{{ $formato->download_url ?: route('revista.formatos') }}"
                                       @if ($formato->download_url) target="_blank" rel="noopener" @else wire:navigate.hover @endif
                                       class="group flex items-start gap-3 rounded-[0.9rem] px-3 py-2.5 transition-colors hover:bg-paper-deep">
                                        <x-ui-icon name="document" class="mt-0.5 h-4 w-4 shrink-0 text-granate-700" />
                                        <span class="text-sm leading-snug text-stone-600 group-hover:text-navy-900">{{ $formato->titulo }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-4 text-sm leading-relaxed text-stone-600">Las plantillas editables se publicarán en esta sección.</p>
                    @endif
                    <a href="{{ route('revista.formatos') }}" wire:navigate.hover class="link-arrow group mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-granate-800">
                        Todos los formatos
                        <svg class="h-4 w-4 transition group-hover:translate-x-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </article>
            </div>
        </aside>
    </div>
</section>
@endsection
