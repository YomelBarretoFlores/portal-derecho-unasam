@extends('layouts.app')
@section('title', $title.' — '.$revista->nombre_corto)
@section('description', $title.' de '.$revista->nombre_corto.'.')

@php
    /**
     * Cifras reales del equipo, no inventadas: se cuentan los miembros que se
     * están pintando en esta página. Para un evaluador de indexación la
     * composición del comité —cuántas instituciones, cuántos países— es de lo
     * primero que mira, y estaba enterrada en una lista de nombres.
     */
    // flatten(1), no flatten(): sin profundidad, Collection recurre dentro de
    // cada modelo —que es Arrayable— y devuelve los valores de sus atributos
    // sueltos. La banda llegó a anunciar «1 miembro · 0 instituciones».
    $todos = $grupos->flatten(1);
    $instituciones = $todos->pluck('afiliacion')->filter()->unique()->count();
    $paises = $todos->pluck('pais')->filter()->unique()->count();
@endphp

@section('content')
<x-revista-hero :title="$title" :subtitle="$revista->subtitulo" :revista="$revista" />

@if ($todos->isEmpty())
    <section class="mx-auto max-w-4xl bg-white px-6 py-12 md:py-14">
        <x-revista-vacio title="El equipo se publicará en esta sección"
            description="Los nombres, grados y afiliaciones de quienes componen el {{ mb_strtolower($title) }} se cargan desde el panel de la revista."
            action="Sobre la revista" :href="route('revista.sobre')" />
    </section>
@else
    <section class="bg-white">
      <div class="mx-auto max-w-7xl px-6 py-12 md:py-14">
        <div class="space-y-12">
            @foreach (\App\Models\RevistaMiembro::GRUPOS as $clave => $tituloGrupo)
                {{-- En bloque, no en una línea: la forma corta con paréntesis
                     anidados —el collect() de dentro— se compila mal y se traga
                     el resto de la plantilla. Y cuidado al comentarlo: nombrar
                     esa directiva dentro de un comentario de Blade la ejecuta,
                     porque el compilador la busca antes de retirar comentarios. --}}
                @php
                    $integrantes = $grupos->get($clave, collect());
                @endphp
                @if ($integrantes->isNotEmpty())
                    <section>
                        <h2 class="border-b-2 border-navy-950 pb-3 text-3xl text-navy-950">{{ $tituloGrupo }}</h2>

                        {{-- Plain bordered rows, like an OJS editorial board. Portrait
                             sent by the journal management; members without one keep
                             a monogram of their initials. --}}
                        <div class="mt-6 grid gap-x-8 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($integrantes as $item)
                                @php
                                    $iniciales = collect(preg_split('/\s+/', trim((string) $item->nombre)))
                                        ->filter()->take(2)->map(fn (string $p): string => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                                    $retrato = $item->foto_url;
                                    $bandera = $item->bandera_url;
                                @endphp
                                <article class="flex gap-4 border-b border-stone-200 py-5">
                                    @if ($retrato)
                                        {{-- Decorativa: el nombre va escrito al lado,
                                             así que un alt con el nombre lo diría dos
                                             veces a quien use lector de pantalla. --}}
                                        {{-- Sin «lazy» a propósito. Los retratos SON el
                                             contenido de esta página y pesan cuatro kilos
                                             cada uno: los treinta y dos juntos ocupan menos
                                             que la ilustración de la cabecera. Cargados
                                             tarde, las caras iban apareciendo de una en una
                                             mientras se baja, que es justo lo que se notaba.
                                             El tamaño va declarado, así que la maqueta no se
                                             mueve mientras llegan. --}}
                                        <img src="{{ $retrato }}" alt="" decoding="async"
                                             width="48" height="48"
                                             class="h-12 w-12 shrink-0 rounded-full object-cover">
                                    @else
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-stone-100 text-sm font-semibold text-navy-900"
                                              aria-hidden="true">{{ $iniciales }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <h3 class="font-semibold leading-snug text-navy-900">{{ trim($item->grado.' '.$item->nombre) }}</h3>
                                        @if ($item->afiliacion)
                                            <p class="mt-1.5 text-sm leading-relaxed text-stone-600">{{ $item->afiliacion }}</p>
                                        @endif
                                        @if ($item->pais)
                                            {{-- La bandera es decorativa y el país va
                                                 escrito al lado: así el dato se lee
                                                 igual sin imágenes y sin color. --}}
                                            <p class="mt-2 flex items-center gap-2 text-xs text-stone-500">
                                                @if ($bandera)
                                                    <img src="{{ $bandera }}" alt="" aria-hidden="true" decoding="async"
                                                         width="16" height="16" class="h-4 w-4 shrink-0 rounded-full">
                                                @endif
                                                {{ $item->pais }}
                                            </p>
                                        @endif
                                        @if ($item->email)
                                            <a class="enlace-acento mt-3 inline-flex text-sm"
                                               href="mailto:{{ $item->email }}">Correo institucional</a>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif
            @endforeach
        </div>
      </div>
    </section>
@endif

@endsection
