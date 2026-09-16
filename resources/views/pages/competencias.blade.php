@extends('layouts.app')

@section('title', 'Competencias — Derecho UNASAM')
@section('description', 'Competencias generales y específicas que desarrolla el Programa de Estudios de Derecho y Ciencias Políticas de la UNASAM.')

@section('content')
    <x-page-hero title="Competencias"
        subtitle="Capacidades generales y específicas que desarrolla el Programa de Estudios." />

    <section class="mx-auto max-w-6xl px-6 py-20">
        @if (collect($grupos)->isEmpty())
            <x-empty-state title="Competencias" description="Las competencias generales y específicas se publicarán conforme se aprueben." />
        @else
        <div class="space-y-16">
            @foreach ($grupos as $grupo)
                <div>
                    <div class="reveal">
                        <p class="chip">Competencias</p>
                        <h2 class="mt-4 text-2xl md:text-3xl">{{ $grupo['grupo'] }}</h2>
                        <span class="mt-4 block w-16" aria-hidden="true"><span class="subrayado-vivo"></span></span>
                    </div>

                    <div class="mt-8 space-y-12">
                        @foreach ($grupo['planes'] as $plan)
                            <div class="reveal">
                                <div class="flex items-center gap-3">
                                    <h3 class="text-lg font-semibold text-navy-700">{{ $plan['titulo'] }}</h3>
                                    @if ($plan['destacado'])
                                        <span class="pill bg-navy-50 text-navy-700">Vigente</span>
                                    @endif
                                </div>

                                <div class="stagger-children mt-5 grid gap-4 lg:grid-cols-2">
                                    @foreach ($plan['items'] as $i => $item)
                                        <div class="reveal tarjeta flex gap-5 p-6">
                                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-navy-900 font-sans text-xs font-semibold text-white">{{ $grupo['prefijo'] }}{{ $i + 1 }}</span>
                                            <div class="pt-0.5">
                                                @if (! empty($item['nombre']))
                                                    <p class="font-semibold text-navy-900">{{ $item['nombre'] }}</p>
                                                @endif
                                                <p class="@if (! empty($item['nombre'])) mt-1 @endif font-sans leading-relaxed text-stone-600">{{ $item['texto'] }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
        @endif
    </section>

    <x-mas-en-seccion />
@endsection
