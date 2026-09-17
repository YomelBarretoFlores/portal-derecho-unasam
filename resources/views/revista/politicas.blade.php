@extends('layouts.app')
@section('title', 'Políticas editoriales — '.$revista->nombre_corto)
@section('description', 'Políticas de acceso, ética, revisión por pares y derechos de autor de '.$revista->nombre_corto.'.')

@section('content')
<x-revista-hero title="Políticas editoriales"
    subtitle="Cómo se evalúa, se publica y se conserva lo que aparece en {{ $revista->nombre_corto }}."
    :revista="$revista" />

<section class="mx-auto max-w-7xl px-6 py-16 md:py-20">
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_23rem] lg:gap-14">
        <div>
            @if ($intro)
                <div class="prose-editorial reveal max-w-3xl">
                    {{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($intro) }}
                </div>
            @endif

            @if ($grupos->isEmpty())
                {{-- Estado vacío honesto: no se inventa una política de ética en
                     nombre de la facultad. Redactarlas es del comité editorial. --}}
                <x-empty-state class="mt-10"
                    title="Las políticas se publicarán en esta sección"
                    description="El comité editorial está redactando las políticas de acceso abierto, ética, revisión por pares y derechos de autor."
                    action="Consultar las normas para autores" :href="route('revista.normas')" />
            @else
                <div class="mt-12 space-y-12">
                    @foreach ($grupos as $clave => $politicas)
                        <section class="reveal">
                            <p class="eyebrow">{{ \App\Models\RevistaPolitica::GRUPOS[$clave] ?? 'Otras políticas' }}</p>
                            <div class="stagger-children mt-6 grid gap-px border border-stone-200 bg-stone-200 sm:grid-cols-2">
                                @foreach ($politicas as $politica)
                                    <a href="{{ route('revista.politica', $politica->slug) }}" wire:navigate.hover
                                       class="reveal group flex flex-col bg-white p-6 transition-colors hover:bg-paper-deep">
                                        <h2 class="font-display text-lg leading-snug text-navy-900">{{ $politica->titulo }}</h2>
                                        @if ($politica->resumen)
                                            <p class="mt-2 grow text-sm leading-relaxed text-stone-600">{{ $politica->resumen }}</p>
                                        @endif
                                        <span class="mt-4 inline-flex items-center gap-1.5 text-sm font-medium text-granate-700">
                                            Consultar
                                            <svg class="h-4 w-4 transition group-hover:translate-x-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                        </span>
                                    </a>
                                @endforeach
                                {{-- Relleno: la rejilla dibuja sus reglas con gap-px sobre
                                     fondo gris, y una celda de menos enseñaría ese gris. --}}
                                @if ($politicas->count() % 2)
                                    <div class="hidden bg-white sm:block" aria-hidden="true"></div>
                                @endif
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif
        </div>

        <aside class="lg:sticky lg:top-[calc(var(--alto-barra,4rem)_+_5rem)] lg:self-start" aria-label="Información de la revista">
            <x-revista-lateral :revista="$revista" :presentacion="false" />
        </aside>
    </div>
</section>
@endsection
