@extends('layouts.app')
@section('title', $title.' — '.$revista->nombre_corto)

@php
    /**
     * Journal text pages (about, indexing, privacy, preservation).
     *
     * Plain text on the left and the journal sidebar on the right, on every
     * page, as Llalliq does. The coloured block that dressed up short pages
     * and the "Continuar en la revista" cards (which repeated the bar and the
     * sidebar) were removed as visual noise.
     */
    $esSobre = request()->routeIs('revista.sobre');
@endphp

@section('content')
<x-revista-hero :title="$title" :subtitle="$revista->subtitulo" :revista="$revista" />

<section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div class="min-w-0">
            <div class="prose-editorial max-w-3xl">{{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($content) }}</div>

            @if ($title === 'Indexación' && $revista->issn)
                <p class="mt-8 text-stone-700"><span class="font-semibold text-navy-950">ISSN en línea:</span> {{ $revista->issn }}</p>
            @endif

            {{-- What the creation resolution approves. It used to sit on the
                 journal home sidebar; it lives here so the home stays short
                 and the text is still one click away. --}}
            @if ($esSobre && ($revista->resolucion_numero || $revista->resolucion_resumen))
                <div class="mt-12 max-w-3xl border-t border-stone-200 pt-10">
                    <h2 class="text-2xl text-navy-950">Resolución de creación</h2>
                    @if ($revista->resolucion_numero)
                        <p class="mt-3 font-semibold text-stone-700">{{ $revista->resolucion_numero }}@if ($revista->resolucion_fecha), {{ $revista->resolucion_fecha->translatedFormat('d \d\e F \d\e Y') }}@endif</p>
                    @endif
                    @if ($revista->resolucion_resumen)
                        <p class="mt-2 leading-relaxed text-stone-600">{{ $revista->resolucion_resumen }}</p>
                    @endif
                </div>
            @endif
        </div>

        <aside aria-label="Información de la revista">
            <x-revista-lateral :revista="$revista" :presentacion="false" />
        </aside>
    </div>
</section>
@endsection
