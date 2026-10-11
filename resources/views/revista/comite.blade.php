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
    <section class="mx-auto max-w-4xl px-6 py-16 md:py-20">
        <x-empty-state title="El equipo se publicará en esta sección"
            description="Los nombres, grados y afiliaciones de quienes componen el {{ mb_strtolower($title) }} se cargan desde el panel de la revista."
            action="Sobre la revista" :href="route('revista.sobre')" />
    </section>
@else
    {{-- Banda de cifras. Va en granate sobre la greca: es la primera prueba de
         que detrás de la revista hay un equipo y no una intención. --}}
    <section class="px-4 pt-12 md:px-6">
        <div class="bloque-color banda-revista mx-auto max-w-7xl overflow-hidden px-6 py-12 md:px-12">
            <div class="greca greca-clara absolute inset-x-0 bottom-0" aria-hidden="true"></div>
            <dl class="stagger-children grid gap-8 sm:grid-cols-3">
                {{-- Los rótulos concuerdan: el comité editorial es local y da
                     «1 país», y en singular no chirría. --}}
                {{-- Concordancia a mano: Str::plural pluraliza en inglés y con
                     «Institución» devolvería un invento. Y el comité editorial
                     es local, así que «1 país» en singular ocurre de verdad. --}}
                <x-stat class="reveal" :value="$todos->count()" :label="$todos->count() === 1 ? 'Miembro' : 'Miembros'" />
                <x-stat class="reveal" :value="$instituciones" :label="$instituciones === 1 ? 'Institución' : 'Instituciones'" />
                <x-stat class="reveal" :value="$paises" :label="$paises === 1 ? 'País' : 'Países'" />
            </dl>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-6 py-16 md:py-20">
        <div class="space-y-16">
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
                        <div class="reveal flex flex-wrap items-baseline gap-4">
                            <h2 class="text-3xl md:text-4xl">{{ $tituloGrupo }}</h2>
                            <span class="chip">{{ $integrantes->count() }}</span>
                        </div>
                        <span class="reveal mt-5 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>

                        {{-- Cada persona en su ficha, no como una regla de 1px. Con
                             su retrato, que mandó la dirección de la revista en dos
                             documentos de Word; quien no lo tenga sigue con el
                             monograma de sus iniciales, igual que en las fichas de
                             docentes. --}}
                        <div class="stagger-children mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($integrantes as $item)
                                @php
                                    $iniciales = collect(preg_split('/\s+/', trim((string) $item->nombre)))
                                        ->filter()->take(2)->map(fn (string $p): string => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                                    $retrato = $item->foto_url;
                                    $bandera = $item->bandera_url;
                                @endphp
                                <article class="reveal tarjeta flex gap-4 p-6">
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
                                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-granate-50 text-sm font-semibold"
                                              style="color: var(--acento)" aria-hidden="true">{{ $iniciales }}</span>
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
                                            <p class="mt-2 flex items-center gap-2 text-xs font-medium uppercase tracking-[0.12em] text-stone-500">
                                                @if ($bandera)
                                                    <img src="{{ $bandera }}" alt="" aria-hidden="true" decoding="async"
                                                         width="16" height="16" class="h-4 w-4 shrink-0 rounded-full">
                                                @endif
                                                {{ $item->pais }}
                                            </p>
                                        @endif
                                        @if ($item->email)
                                            <a class="link-arrow mt-3 inline-flex text-sm font-semibold" style="color: var(--acento)"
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
    </section>
@endif

@include('revista.partials.continuar')
@endsection
