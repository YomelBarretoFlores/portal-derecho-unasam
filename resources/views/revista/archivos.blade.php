@extends('layouts.app')
@section('title', 'Archivos — '.$ficha->nombre_corto)
@section('description', 'Ediciones anteriores de '.$ficha->nombre_corto.' y sus artículos.')

@section('content')
<x-revista-hero title="Archivos" subtitle="Ediciones anteriores y sus artículos." :revista="$ficha" />

<section class="mx-auto max-w-7xl px-6 py-16 md:py-20">
    @if ($numeros->isEmpty())
        <x-empty-state title="Aún no hay ediciones anteriores"
            description="Las ediciones pasarán a este archivo cuando se publique un nuevo número actual."
            action="Ver número actual" :href="route('revista.actual')" />
    @else
        <div class="stagger-children grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($numeros as $numero)
                <article class="reveal tarjeta group flex flex-col overflow-hidden">
                    @if ($numero->portada_url)
                        <div class="overflow-hidden">
                            <img src="{{ $numero->portada_url }}" alt="Portada de {{ $numero->titulo }}"
                                 loading="lazy" decoding="async"
                                 class="aspect-[4/5] w-full object-cover transition duration-500 ease-out group-hover:scale-[1.04]">
                        </div>
                    @endif
                    <div class="flex grow flex-col p-6">
                        <p class="eyebrow">Vol. {{ $numero->volumen }} · Núm. {{ $numero->numero }}</p>
                        <h2 class="mt-3 text-2xl leading-snug">
                            <a href="{{ route('revista.numero', $numero) }}" wire:navigate.hover>{{ $numero->titulo }}</a>
                        </h2>
                        @if ($numero->descripcion)
                            <p class="mt-3 grow text-sm leading-relaxed text-stone-600">{{ $numero->descripcion }}</p>
                        @endif
                        <div class="mt-6 flex flex-wrap gap-4">
                            <a href="{{ route('revista.numero', $numero) }}" wire:navigate.hover class="enlace-acento text-sm">Ver artículos</a>
                            @if ($numero->pdf_url)
                                <a href="{{ $numero->pdf_url }}" class="enlace-acento text-sm" target="_blank" rel="noopener">PDF completo</a>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div class="mt-10">{{ $numeros->links() }}</div>
    @endif
</section>

@include('revista.partials.continuar')
@endsection
