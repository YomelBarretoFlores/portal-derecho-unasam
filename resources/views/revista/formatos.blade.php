@extends('layouts.app')
@section('title', 'Formatos y plantillas — '.$ficha->nombre_corto)
@section('description', 'Documentos editables requeridos para presentar un manuscrito a '.$ficha->nombre_corto.'.')

@section('content')
<x-revista-hero title="Formatos y plantillas" subtitle="Documentos editables requeridos para presentar un manuscrito." :revista="$ficha" />

<section class="mx-auto max-w-5xl px-6 py-16 md:py-20">
    @if ($documentos->isEmpty())
        <x-empty-state title="Las plantillas se publicarán en esta sección"
            description="Los formatos editables que el equipo editorial exige para presentar un manuscrito se cargan desde el panel de la revista."
            action="Consultar las normas para autores" :href="route('revista.normas')" />
    @else
        <div class="stagger-children grid gap-5 md:grid-cols-3">
            @foreach ($documentos as $documento)
                <article class="reveal tarjeta group flex flex-col p-7">
                    <span class="marco-icono" style="color: var(--acento)" aria-hidden="true">
                        <x-ui-icon name="document" class="h-5 w-5" />
                    </span>
                    <p class="mt-5 text-[11px] font-semibold uppercase tracking-[0.14em] text-stone-500">
                        {{ str_pad((string) ($loop->iteration), 2, '0', STR_PAD_LEFT) }} · DOCX
                    </p>
                    <h2 class="mt-2 text-xl leading-snug">{{ $documento->titulo }}</h2>
                    @if ($documento->descripcion)
                        <p class="mt-3 grow text-sm leading-relaxed text-stone-600">{{ $documento->descripcion }}</p>
                    @endif
                    <a href="{{ $documento->download_url }}" class="btn btn-primary mt-7" download>Descargar Word</a>
                </article>
            @endforeach
        </div>
    @endif
</section>

@include('revista.partials.continuar')
@endsection
