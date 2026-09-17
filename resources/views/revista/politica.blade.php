@extends('layouts.app')
@section('title', $politica->titulo.' — '.$revista->nombre_corto)
@section('description', $politica->resumen ?: 'Política editorial de '.$revista->nombre_corto.'.')

@section('content')
<x-revista-hero :title="$politica->titulo" :subtitle="$politica->resumen" :revista="$revista" />

<section class="mx-auto max-w-7xl px-6 py-16 md:py-20">
    <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div>
            <a href="{{ route('revista.politicas') }}" wire:navigate.hover
               class="link-arrow inline-flex items-center gap-2 text-sm font-semibold" style="color: var(--acento)">
                <x-ui-icon name="arrow-left" /> Todas las políticas
            </a>

            <p class="eyebrow reveal mt-8">{{ $politica->nombre_grupo }}</p>

            <div class="prose-editorial reveal mt-6 max-w-3xl" data-reveal-delay="0.06">
                {{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($politica->contenido) }}
            </div>
        </div>

        {{-- Las hermanas de grupo, no la columna del autor: quien lee una
             política de ética suele querer la siguiente, no una plantilla. --}}
        @if ($hermanas->isNotEmpty())
            <aside class="lg:sticky lg:top-[calc(var(--alto-barra,4rem)_+_5rem)] lg:self-start"
                   aria-label="Otras políticas de {{ $politica->nombre_grupo }}">
                <div class="reveal tarjeta p-7">
                    <p class="chip">{{ $politica->nombre_grupo }}</p>
                    <ul class="mt-5 space-y-px">
                        @foreach ($hermanas as $hermana)
                            <li>
                                <a href="{{ route('revista.politica', $hermana->slug) }}" wire:navigate.hover
                                   class="block rounded-[0.9rem] px-3 py-2.5 text-sm leading-snug text-stone-600 transition-colors hover:bg-paper-deep hover:text-navy-900">
                                    {{ $hermana->titulo }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('revista.politicas') }}" wire:navigate.hover
                       class="link-arrow group mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-granate-800">
                        Ver todas
                        <svg class="h-4 w-4 transition group-hover:translate-x-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                </div>
            </aside>
        @endif
    </div>
</section>
@endsection
