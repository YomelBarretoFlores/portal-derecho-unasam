@extends('layouts.app')
@section('title', 'Avisos — '.$ficha->nombre_corto)
@section('description', 'Convocatorias, recepción de artículos y fechas editoriales de '.$ficha->nombre_corto.'.')

@section('content')
<x-revista-hero title="Avisos" subtitle="Convocatorias, recepción de artículos y fechas editoriales." :revista="$ficha" />

<section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div class="min-w-0">
            @if ($avisos->isEmpty())
                <x-revista-vacio title="Sin avisos vigentes"
                    description="Las convocatorias, fechas editoriales y aperturas de recepción de artículos se publican en esta sección."
                    action="Consultar envíos" :href="route('revista.envios')" />
            @else
                <div class="divide-y divide-stone-200 border-y border-stone-200">
                    @foreach ($avisos as $aviso)
                        <article class="py-8">
                            @if ($aviso->fecha_publicacion)
                                <p class="text-sm text-stone-500">{{ $aviso->fecha_publicacion->translatedFormat('d \d\e F \d\e Y') }}</p>
                            @endif
                            <h2 class="mt-1 text-2xl leading-snug text-navy-950">{{ $aviso->titulo }}</h2>
                            @if ($aviso->resumen)
                                <p class="mt-3 leading-relaxed text-stone-600">{{ $aviso->resumen }}</p>
                            @endif
                            @if ($aviso->contenido)
                                <div class="prose-editorial mt-4 max-w-3xl">{{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($aviso->contenido) }}</div>
                            @endif
                            @if ($aviso->enlace || $aviso->adjunto_url)
                                <div class="mt-5 flex flex-wrap gap-3">
                                    @if ($aviso->enlace)
                                        <a class="boton-revista" href="{{ $aviso->enlace }}" target="_blank" rel="noopener">Más información</a>
                                    @endif
                                    @if ($aviso->adjunto_url)
                                        <a class="boton-revista" href="{{ $aviso->adjunto_url }}" target="_blank" rel="noopener">Ver adjunto</a>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
                <div class="mt-10">{{ $avisos->links() }}</div>
            @endif
        </div>

        <aside aria-label="Información de la revista">
            <x-revista-lateral :revista="$ficha" :presentacion="false" />
        </aside>
    </div>
</section>

@endsection
