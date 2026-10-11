@extends('layouts.app')

@php
    $nombre = $revista?->nombre_corto ?: 'Derecho y Cultura';
    $descripcion = $revista?->presentacion
        ? \Illuminate\Support\Str::limit(\Filament\Forms\Components\RichEditor\RichContentRenderer::make($revista->presentacion)->toText(), 155)
        : 'Revista Científica de Derecho y Antropología Jurídica de la UNASAM.';
    $resolucionUrl = $revista?->_resolucion_url ?? '';
    if (! $resolucionUrl && $revista && isset($revista->resolution_url)) {
        $resolucionUrl = $revista->resolution_url;
    }
@endphp

@section('title', $nombre.' — UNASAM')
@section('description', $descripcion)

@if ($revista)
    @push('schema')
        <script type="application/ld+json">
            {!! json_encode(array_filter([
                '@context' => 'https://schema.org',
                '@type' => 'Periodical',
                'name' => $revista->nombre,
                'alternateName' => $revista->nombre_corto,
                'description' => $descripcion,
                'url' => route('revista'),
                'issn' => $revista->issn,
                'inLanguage' => $revista->idiomas,
                'isAccessibleForFree' => true,
                'publisher' => [
                    '@type' => 'CollegeOrUniversity',
                    'name' => 'Universidad Nacional Santiago Antúnez de Mayolo',
                ],
            ]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
    @endpush
@endif

@section('content')
    <x-revista-hero
        :title="$nombre"
        :subtitle="$revista?->subtitulo ?: 'Revista Científica de Derecho y Antropología Jurídica'"
    />

    @include('revista.partials.numero-actual', ['actual' => $actual])

    <section class="mx-auto max-w-7xl px-6 py-16 md:py-20">
        @if ($revista)
            <div class="grid gap-12 border-b border-stone-200 pb-16 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-20">
                <div>
                    <div class="reveal flex items-center gap-4">
                        {{-- El logo sale del panel. Antes era un archivo fijo del
                             repositorio, así que el campo «Logo» de la ficha de la
                             revista existía y no servía para nada: se podía subir
                             uno nuevo y el sitio seguía enseñando el viejo. --}}
                        {{-- Se pinta a 80x80, así que se pide la versión
                             reducida. El logo grande sigue existiendo y es el
                             que viaja como og:image al compartir la revista. --}}
                        <img src="{{ $revista->_logo_miniatura_url ?: asset(\App\Models\Revista::LOGO_MINIATURA_PUBLIC_PATH) }}"
                             alt="Logo oficial de {{ $revista->nombre_corto ?: 'Derecho y Cultura' }}"
                             width="80" height="80" loading="lazy" decoding="async"
                             class="h-20 w-20 shrink-0 border border-stone-200 object-cover">
                        <div>
                            <p class="eyebrow">Presentación</p>
                            <p class="mt-1 text-sm text-stone-500">Revista científica institucional · UNASAM</p>
                        </div>
                    </div>
                    @if ($revista->presentacion)
                        <div class="prose-editorial mt-7 max-w-3xl">
                            {{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($revista->presentacion) }}
                        </div>
                    @endif
                    {{-- Sin «Formatos y plantillas»: la columna de la derecha ya
                         lo lleva, y además con los documentos listados uno por
                         uno. Dos botones iguales a la misma altura de pantalla
                         obligan al lector a comprobar si van al mismo sitio. --}}
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('revista.normas') }}" wire:navigate.hover class="btn btn-primary">Normas para autores</a>
                        <a href="{{ route('revista.comite-editorial') }}" wire:navigate.hover class="btn btn-ghost">Comité editorial</a>
                    </div>
                </div>

                <aside class="reveal baldosa baldosa-papel p-7" aria-label="Ficha institucional de la revista">
                    <p class="eyebrow">Ficha institucional</p>
                    <dl class="mt-5 space-y-5 text-sm">
                        <div>
                            <dt class="font-semibold text-navy-900">Unidad responsable</dt>
                            <dd class="mt-1 leading-relaxed text-stone-600">{{ $revista->unidad_responsable }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-navy-900">Resolución de creación</dt>
                            <dd class="mt-1 text-stone-600">{{ $revista->resolucion_numero }}</dd>
                            @if($revista->resolucion_fecha)<dd class="text-stone-600">{{ $revista->resolucion_fecha->translatedFormat('d \d\e F \d\e Y') }}</dd>@endif
                            {{-- Qué aprueba esa resolución, no solo su número.
                                 Lo escribe el panel y no salía en ninguna parte:
                                 el número solo obliga a descargar el PDF para
                                 saber de qué va, y es justo lo que un evaluador
                                 de indexación quiere leer sin abrir nada. --}}
                            @if($revista->resolucion_resumen)
                                <dd class="mt-3 border-t border-stone-200 pt-3 leading-relaxed text-stone-600">{{ $revista->resolucion_resumen }}</dd>
                            @endif
                        </div>
                        <div>
                            <dt class="font-semibold text-navy-900">Contacto editorial</dt>
                            <dd class="mt-1"><a class="enlace-acento" href="mailto:{{ $revista->contacto_email }}">{{ $revista->contacto_email }}</a></dd>
                        </div>
                        @if($revista->issn)<div>
                            <dt class="font-semibold text-navy-900">ISSN en línea</dt>
                            <dd class="mt-1 text-stone-600">{{ $revista->issn }}</dd>
                        </div>@endif
                    </dl>
                    @if ($resolucionUrl)
                        <a href="{{ $resolucionUrl }}" target="_blank" rel="noopener" class="mt-7 inline-flex items-center gap-2 text-sm font-semibold text-granate-800 underline underline-offset-4">
                            Consultar resolución oficial <x-ui-icon name="external-link" />
                        </a>
                    @endif

                    {{-- El camino del autor —convocatoria, formatos, enviar—, en la
                         misma columna y en las mismas piezas que en «Actual». Sin
                         el resumen de la revista: aquí está el texto completo a la
                         izquierda y repetirlo en pequeño al lado sería absurdo. --}}
                    <x-revista-lateral :revista="$revista" :presentacion="false" class="mt-8" />
                </aside>
            </div>

            {{-- Esta ficha era una rejilla de cuatro columnas escrita a mano, con
                 «Doble ciego» fijo en la plantilla pese a que el sistema de
                 arbitraje es un campo administrable: si el equipo editorial lo
                 cambiaba, la página seguía afirmando lo anterior. Además omitía
                 la norma de citación. Pasa a compartir componente con la portada
                 del sitio, de modo que ambas digan siempre lo mismo. --}}
            <x-revista-credenciales :revista="$revista" class="!mt-0 border-b border-t-0 border-stone-200 pb-14 pt-0" />

            @if ($revista->enfoque_alcance)
                <div class="grid gap-10 py-16 lg:grid-cols-[16rem_minmax(0,1fr)] lg:gap-20">
                    <div>
                        <p class="eyebrow">Identidad académica</p>
                        <h2 class="mt-3 text-3xl md:text-4xl">Enfoque y alcance</h2>
                    </div>
                    <div class="prose-editorial max-w-3xl">
                        {{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($revista->enfoque_alcance) }}
                    </div>
                </div>
            @endif
        @endif

        <div class="border-t border-stone-200 pt-14">
            <div class="flex flex-col justify-between gap-5 md:flex-row md:items-end">
                <div>
                    <p class="eyebrow">Archivo editorial</p>
                    <h2 class="mt-3 text-3xl md:text-4xl">Números publicados</h2>
                </div>
                <form method="get" class="flex w-full max-w-xl gap-3" role="search">
                    <label class="sr-only" for="q-revista">Buscar número</label>
                    <input id="q-revista" name="q" value="{{ $q }}" type="search" placeholder="Buscar por título…" class="campo min-w-0 flex-1 text-sm">
                    <button class="btn btn-primary" type="submit">Buscar</button>
                </form>
            </div>

            @if ($numeros->isEmpty())
                <x-empty-state class="mt-10" title="Primera edición" description="La colección editorial comenzará con el primer número de Derecho y Cultura." action="Consultar normas para autores" :href="route('revista.normas')" />
            @else
                <div class="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($numeros as $numero)
                        @php
                            // Esta vista recibe stdClass desde la caché pública y modelos
                            // Eloquent desde la vista previa del panel.
                            $portadaUrl = $numero->_portada_url ?? '';
                            if (! $portadaUrl && $numero instanceof \App\Models\RevistaNumero) {
                                $portadaUrl = $numero->portada_url;
                            }
                        @endphp
                        <article class="tarjeta">
                            @if ($portadaUrl)<img src="{{ $portadaUrl }}" alt="Portada de {{ $numero->titulo }}" class="aspect-[4/5] w-full object-cover">@endif
                            <div class="p-6">
                                <p class="text-xs font-semibold uppercase tracking-wider text-granate-700">Vol. {{ $numero->volumen }} · Núm. {{ $numero->numero }}</p>
                                <h3 class="mt-3 text-2xl leading-tight"><a href="{{ route('revista.numero', $numero->slug) }}" wire:navigate.hover>{{ $numero->titulo }}</a></h3>
                                @if ($numero->descripcion)<p class="mt-3 text-sm leading-relaxed text-stone-500">{{ \Illuminate\Support\Str::limit($numero->descripcion, 170) }}</p>@endif
                                @if($numero->fecha_publicacion)<time class="mt-5 block text-xs text-stone-500">{{ $numero->fecha_publicacion->translatedFormat('F Y') }}</time>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
                <div class="mt-10">{{ $numeros->links() }}</div>
            @endif
        </div>
    </section>
@endsection
