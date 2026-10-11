@extends('layouts.app')
@section('title', $title.' — '.$revista->nombre_corto)

@php
    /**
     * Páginas de texto de la revista.
     *
     * Ninguna llega a 600 caracteres —indexación 132, privacidad 173,
     * preservación 157, sobre la revista 570—, así que el problema no es
     * presentar texto largo: es que un párrafo suelto en una hoja de 1400 px
     * parece un descuido.
     *
     * Dos tratamientos según la página:
     *
     *  · las cortas se meten en un bloque de color, que convierte el párrafo en
     *    una declaración en vez de en un resto;
     *  · «Sobre la revista», que es la más larga y la que un autor consulta
     *    antes de enviar, gana la columna del autor.
     *
     * A las legales —privacidad, preservación— NO se les ofrece «Formatos y
     * plantillas» al lado: desentona ofrecer una descarga junto a una
     * declaración de privacidad.
     */
    $texto = trim(strip_tags(\Filament\Forms\Components\RichEditor\RichContentRenderer::make($content)->toText()));
    $esCorta = mb_strlen($texto) < 300;
    $conColumna = $title === 'Sobre la revista';
@endphp

@section('content')
<x-revista-hero :title="$title" :subtitle="$revista->subtitulo" :revista="$revista" />

<section class="mx-auto px-6 py-16 md:py-20 {{ $conColumna ? 'max-w-7xl' : 'max-w-4xl' }}">
    <div class="{{ $conColumna ? 'grid gap-10 lg:grid-cols-[minmax(0,1fr)_23rem] lg:gap-14' : '' }}">
        <div>
            @if ($esCorta)
                <div class="reveal bloque-color banda-revista overflow-hidden p-8 md:p-12">
                    <div class="greca greca-clara absolute inset-x-0 bottom-0" aria-hidden="true"></div>
                    <p class="chip chip-claro">{{ $title }}</p>
                    <div class="prose-editorial mt-6 max-w-2xl text-lg text-white/85 [&_a]:text-white [&_h2]:text-white [&_h3]:text-white">
                        {{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($content) }}
                    </div>
                </div>
            @else
                <div class="prose-editorial reveal">{{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($content) }}</div>
            @endif

            @if ($title === 'Indexación' && $revista->issn)
                <dl class="dato reveal baldosa baldosa-oro mt-8 p-7">
                    <dt>ISSN en línea</dt>
                    <dd class="!text-navy-900 !text-lg font-semibold">{{ $revista->issn }}</dd>
                </dl>
            @endif
        </div>

        @if ($conColumna)
            <aside class="lg:sticky lg:top-[calc(var(--alto-barra,4rem)_+_5rem)] lg:self-start" aria-label="Información de la revista">
                <x-revista-lateral :revista="$revista" :presentacion="false" />
            </aside>
        @endif
    </div>
</section>

@include('revista.partials.continuar')
@endsection
