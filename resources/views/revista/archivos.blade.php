@extends('layouts.app')
@section('title', 'Archivos — '.$ficha->nombre_corto)
@section('description', 'Ediciones anteriores de '.$ficha->nombre_corto.' y sus artículos.')

@section('content')
<x-revista-hero title="Archivos" subtitle="Ediciones anteriores y sus artículos." :revista="$ficha" />

<section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div class="min-w-0">
            @if ($numeros->isEmpty())
                <x-revista-vacio title="Aún no hay ediciones anteriores"
                    description="Las ediciones pasarán a este archivo cuando se publique un nuevo número actual."
                    action="Ver número actual" :href="route('revista.actual')" />
            @else
                <ul class="divide-y divide-stone-200 border-y border-stone-200">
                    @foreach ($numeros as $numero)
                        <li class="flex gap-5 py-6">
                            @if ($numero->portada_url)
                                <img src="{{ $numero->portada_url }}" alt="Portada de {{ $numero->titulo }}"
                                     loading="lazy" decoding="async"
                                     class="aspect-[4/5] w-24 shrink-0 rounded border border-stone-200 object-cover">
                            @endif
                            <article class="min-w-0">
                                <p class="text-sm text-stone-500">Vol. {{ $numero->volumen }} · Núm. {{ $numero->numero }}</p>
                                <h2 class="mt-1 text-xl leading-snug text-navy-950">
                                    <a href="{{ route('revista.numero', $numero) }}" wire:navigate.hover class="font-semibold hover:underline">{{ $numero->titulo }}</a>
                                </h2>
                                @if ($numero->descripcion)
                                    <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ $numero->descripcion }}</p>
                                @endif
                                <div class="mt-3 flex flex-wrap gap-4">
                                    <a href="{{ route('revista.numero', $numero) }}" wire:navigate.hover class="enlace-acento text-sm">Ver artículos</a>
                                    @if ($numero->pdf_url)
                                        <a href="{{ $numero->pdf_url }}" class="enlace-acento text-sm" target="_blank" rel="noopener">PDF completo</a>
                                    @endif
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-10">{{ $numeros->links() }}</div>
            @endif
        </div>

        <aside aria-label="Información de la revista">
            <x-revista-lateral :revista="$ficha" :presentacion="false" />
        </aside>
    </div>
</section>

@endsection
