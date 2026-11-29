@extends('layouts.app')
@section('title', 'Formatos y plantillas — '.$ficha->nombre_corto)
@section('description', 'Documentos editables requeridos para presentar un manuscrito a '.$ficha->nombre_corto.'.')

@section('content')
<x-revista-hero title="Formatos y plantillas" subtitle="Documentos editables requeridos para presentar un manuscrito." :revista="$ficha" />

<section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div class="min-w-0">
            @if ($documentos->isEmpty())
                <x-revista-vacio title="Las plantillas se publicarán en esta sección"
                    description="Los formatos editables que el equipo editorial exige para presentar un manuscrito se cargan desde el panel de la revista."
                    action="Consultar las normas para autores" :href="route('revista.normas')" />
            @else
                <ul class="divide-y divide-stone-200 border-y border-stone-200">
                    @foreach ($documentos as $documento)
                        <li class="flex flex-wrap items-start justify-between gap-4 py-6">
                            <article class="min-w-0 max-w-2xl">
                                <p class="text-sm text-stone-500">{{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }} · DOCX</p>
                                <h2 class="mt-1 text-xl leading-snug text-navy-950">{{ $documento->titulo }}</h2>
                                @if ($documento->descripcion)
                                    <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ $documento->descripcion }}</p>
                                @endif
                            </article>
                            <a href="{{ $documento->download_url }}" class="boton-revista" download>Descargar Word</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>

        <aside aria-label="Información de la revista">
            <x-revista-lateral :revista="$ficha" :presentacion="false" />
        </aside>
    </div>
</section>

@endsection
