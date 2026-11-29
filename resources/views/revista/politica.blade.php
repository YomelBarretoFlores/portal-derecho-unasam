@extends('layouts.app')
@section('title', $politica->titulo.' — '.$revista->nombre_corto)
@section('description', $politica->resumen ?: 'Política editorial de '.$revista->nombre_corto.'.')

@section('content')
<x-revista-hero :title="$politica->titulo" :subtitle="$politica->resumen" :revista="$revista" />

<section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div class="min-w-0">
            <a href="{{ route('revista.politicas') }}" wire:navigate.hover class="enlace-acento inline-flex items-center gap-2 text-sm">
                <x-ui-icon name="arrow-left" /> Todas las políticas
            </a>

            <h2 class="mt-8 text-2xl text-navy-950">{{ $politica->nombre_grupo }}</h2>

            <div class="prose-editorial mt-5 max-w-3xl">
                {{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($politica->contenido) }}
            </div>
        </div>

        <div class="space-y-6">
            {{-- Group siblings, not the author column: someone reading an ethics
                 policy usually wants the next one, not a template. --}}
            @if ($hermanas->isNotEmpty())
                <aside aria-label="Otras políticas de {{ $politica->nombre_grupo }}">
                    <x-revista-bloque :titulo="$politica->nombre_grupo">
                        <ul class="space-y-2">
                            @foreach ($hermanas as $hermana)
                                <li>
                                    <a href="{{ route('revista.politica', $hermana->slug) }}" wire:navigate.hover class="enlace-acento">{{ $hermana->titulo }}</a>
                                </li>
                            @endforeach
                        </ul>
                        <a href="{{ route('revista.politicas') }}" wire:navigate.hover class="enlace-acento mt-4 inline-block">Ver todas</a>
                    </x-revista-bloque>
                </aside>
            @endif

            <aside aria-label="Información de la revista">
                <x-revista-lateral :revista="$revista" :presentacion="false" />
            </aside>
        </div>
    </div>
</section>
@endsection
