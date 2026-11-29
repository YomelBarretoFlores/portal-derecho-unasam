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

    {{-- Laid out like Llalliq, which the journal's direction uses as its
         model: content on the left, fixed blocks on the right, every fact
         once and no decoration. --}}
    <section class="bg-white">
        <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
            <div class="min-w-0 space-y-12">
                @if ($revista)
                    <div>
                        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:gap-7">
                            {{-- The full logo, drawn large: the journal's
                                 direction found the 80x80 thumbnail "muy
                                 pequeño". --}}
                            <img src="{{ $revista->_logo_url ?: asset(\App\Models\Revista::LOGO_PUBLIC_PATH) }}"
                                 alt="Logo oficial de {{ $revista->nombre_corto ?: 'Derecho y Cultura' }}"
                                 width="176" height="176" loading="lazy" decoding="async"
                                 class="h-36 w-36 shrink-0 rounded-lg border border-stone-200 bg-white object-contain sm:h-44 sm:w-44">
                            <h2 class="text-3xl text-navy-950">Presentación</h2>
                        </div>
                        @if ($revista->presentacion)
                            <div class="prose-editorial mt-6 max-w-3xl">
                                {{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($revista->presentacion) }}
                            </div>
                        @endif
                    </div>
                @endif

                @include('revista.partials.numero-actual', ['actual' => $actual])

                @if ($revista?->enfoque_alcance)
                    <div class="border-t border-stone-200 pt-10">
                        <h2 class="text-3xl text-navy-950">Enfoque y alcance</h2>
                        <div class="prose-editorial mt-6 max-w-3xl">
                            {{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($revista->enfoque_alcance) }}
                        </div>
                    </div>
                @endif

                {{-- The archive only appears once there is something in it:
                     with no issues it was a heading, a search box and an empty
                     box saying the same as "Primera edición". --}}
                @if ($numeros->isNotEmpty() || filled($q))
                    <div class="border-t border-stone-200 pt-10">
                        <div class="flex flex-col justify-between gap-5 md:flex-row md:items-end">
                            <h2 class="text-3xl text-navy-950">Números publicados</h2>
                            <form method="get" class="flex w-full max-w-md gap-3" role="search">
                                <label class="sr-only" for="q-revista">Buscar número</label>
                                <input id="q-revista" name="q" value="{{ $q }}" type="search" placeholder="Buscar por título…" class="campo min-w-0 flex-1 text-sm">
                                <button class="boton-revista" type="submit">Buscar</button>
                            </form>
                        </div>

                        @if ($numeros->isEmpty())
                            <p class="mt-6 text-stone-600">No hay números que coincidan con la búsqueda.</p>
                        @else
                            <ul class="mt-6 divide-y divide-stone-200 border-y border-stone-200">
                                @foreach ($numeros as $numero)
                                    <li class="py-4">
                                        <p class="text-sm text-stone-500">Vol. {{ $numero->volumen }} · Núm. {{ $numero->numero }}@if($numero->fecha_publicacion) · {{ $numero->fecha_publicacion->translatedFormat('F Y') }}@endif</p>
                                        <h3 class="mt-1 text-lg font-semibold text-navy-950"><a href="{{ route('revista.numero', $numero->slug) }}" wire:navigate.hover class="hover:underline">{{ $numero->titulo }}</a></h3>
                                    </li>
                                @endforeach
                            </ul>
                            <div class="mt-8">{{ $numeros->links() }}</div>
                        @endif
                    </div>
                @endif
            </div>

            @if ($revista)
                <aside aria-label="Información de la revista">
                    <x-revista-lateral :revista="$revista" :presentacion="false">
                        {{-- Only the essentials: who answers for the journal
                             and the resolution that created it, with the
                             official document one click away. --}}
                        <x-revista-bloque titulo="Ficha institucional">
                            <dl class="space-y-2">
                                <div><dt class="font-semibold text-navy-950">Unidad responsable</dt><dd>{{ $revista->unidad_responsable }}</dd></div>
                                <div>
                                    <dt class="font-semibold text-navy-950">Resolución de creación</dt>
                                    <dd>{{ $revista->resolucion_numero }}@if($revista->resolucion_fecha), {{ $revista->resolucion_fecha->translatedFormat('d \d\e F \d\e Y') }}@endif</dd>
                                </div>
                            </dl>
                            @if ($resolucionUrl)
                                <a href="{{ $resolucionUrl }}" target="_blank" rel="noopener" class="enlace-acento mt-3 inline-flex items-center gap-1.5 font-semibold">
                                    Ver resolución oficial <x-ui-icon name="external-link" />
                                </a>
                            @endif
                        </x-revista-bloque>
                    </x-revista-lateral>
                </aside>
            @endif
        </div>
    </section>
@endsection
