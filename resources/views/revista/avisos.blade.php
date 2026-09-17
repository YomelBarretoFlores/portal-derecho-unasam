@extends('layouts.app')
@section('title', 'Avisos — '.$ficha->nombre_corto)
@section('description', 'Convocatorias, recepción de artículos y fechas editoriales de '.$ficha->nombre_corto.'.')

@section('content')
<x-revista-hero title="Avisos" subtitle="Convocatorias, recepción de artículos y fechas editoriales." :revista="$ficha" />

<section class="mx-auto max-w-5xl px-6 py-16 md:py-20">
    @if ($avisos->isEmpty())
        <x-empty-state title="Sin avisos vigentes"
            description="Las convocatorias, fechas editoriales y aperturas de recepción de artículos se publican en esta sección."
            action="Consultar envíos" :href="route('revista.envios')" />
    @else
        <div class="stagger-children space-y-6">
            @foreach ($avisos as $aviso)
                <article class="reveal tarjeta p-7 md:p-9">
                    @if ($aviso->fecha_publicacion)
                        <p class="chip">{{ $aviso->fecha_publicacion->translatedFormat('d \d\e F \d\e Y') }}</p>
                    @endif
                    <h2 class="mt-4 text-2xl leading-snug md:text-3xl">{{ $aviso->titulo }}</h2>
                    <span class="mt-5 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>
                    @if ($aviso->resumen)
                        <p class="mt-5 text-lg leading-relaxed text-stone-600">{{ $aviso->resumen }}</p>
                    @endif
                    @if ($aviso->contenido)
                        <div class="prose-editorial mt-5">{{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($aviso->contenido) }}</div>
                    @endif
                    @if ($aviso->enlace || $aviso->adjunto_url)
                        <div class="mt-7 flex flex-wrap gap-3">
                            @if ($aviso->enlace)
                                <a class="btn btn-primary" href="{{ $aviso->enlace }}" target="_blank" rel="noopener">Más información</a>
                            @endif
                            @if ($aviso->adjunto_url)
                                <a class="btn btn-ghost" href="{{ $aviso->adjunto_url }}" target="_blank" rel="noopener">Ver adjunto</a>
                            @endif
                        </div>
                    @endif
                </article>
            @endforeach
        </div>
        <div class="mt-10">{{ $avisos->links() }}</div>
    @endif
</section>

@include('revista.partials.continuar')
@endsection
