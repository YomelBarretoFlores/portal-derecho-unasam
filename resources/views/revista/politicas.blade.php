@extends('layouts.app')
@section('title', 'Políticas editoriales — '.$revista->nombre_corto)
@section('description', 'Políticas de acceso, ética, revisión por pares y derechos de autor de '.$revista->nombre_corto.'.')

@section('content')
<x-revista-hero title="Políticas editoriales"
    subtitle="Cómo se evalúa, se publica y se conserva lo que aparece en {{ $revista->nombre_corto }}."
    :revista="$revista" />

<section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div class="min-w-0">
            @if ($intro)
                <div class="prose-editorial max-w-3xl">
                    {{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($intro) }}
                </div>
            @endif

            @if ($grupos->isEmpty())
                {{-- Honest empty state: no ethics policy is invented on behalf of
                     the faculty. Writing them is up to the editorial committee. --}}
                <x-revista-vacio class="mt-10"
                    title="Las políticas se publicarán en esta sección"
                    description="El comité editorial está redactando las políticas de acceso abierto, ética, revisión por pares y derechos de autor."
                    action="Consultar las normas para autores" :href="route('revista.normas')" />
            @else
                <div class="mt-10 max-w-3xl space-y-10">
                    @foreach ($grupos as $clave => $politicas)
                        <section class="border-t border-stone-200 pt-10 first:border-t-0 first:pt-0">
                            <h2 class="text-2xl text-navy-950">{{ \App\Models\RevistaPolitica::GRUPOS[$clave] ?? 'Otras políticas' }}</h2>
                            <ul class="mt-5 divide-y divide-stone-200 border-y border-stone-200">
                                @foreach ($politicas as $politica)
                                    <li class="py-4">
                                        <h3 class="text-base font-semibold">
                                            <a href="{{ route('revista.politica', $politica->slug) }}" wire:navigate.hover class="enlace-acento">{{ $politica->titulo }}</a>
                                        </h3>
                                        @if ($politica->resumen)
                                            <p class="mt-1 text-sm leading-relaxed text-stone-600">{{ $politica->resumen }}</p>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            @endif
        </div>

        <aside aria-label="Información de la revista">
            <x-revista-lateral :revista="$revista" :presentacion="false" />
        </aside>
    </div>
</section>
@endsection
