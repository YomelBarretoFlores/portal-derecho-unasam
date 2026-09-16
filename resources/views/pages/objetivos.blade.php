@extends('layouts.app')

@section('title', 'Objetivos Educacionales — Derecho UNASAM')
@section('description', 'Objetivos educacionales del Programa de Derecho de la UNASAM: logros que se esperan de nuestros egresados según cada plan de estudios.')

@section('content')
    <x-page-hero title="Objetivos Educacionales"
        subtitle="Logros que se espera de nuestros egresados, según cada plan de estudios." />

    <section class="mx-auto max-w-6xl px-6 py-20">
        @if (collect($planes)->isEmpty())
            <x-empty-state title="Objetivos educacionales" description="Los objetivos por plan de estudios se publicarán conforme se aprueben." />
        @else
        <div class="space-y-14">
            @foreach ($planes as $plan)
                <div class="reveal">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-2xl md:text-3xl">{{ $plan['titulo'] }}</h2>
                        @if ($plan['destacado'])
                            <span class="pill bg-navy-50 text-navy-700">Vigente</span>
                        @endif
                    </div>

                    <span class="mt-4 block w-16" aria-hidden="true"><span class="subrayado-vivo"></span></span>

                    <ol class="stagger-children mt-6 grid gap-4 lg:grid-cols-2">
                        @foreach ($plan['objetivos'] as $i => $texto)
                            <li class="reveal tarjeta flex gap-5 p-6">
                                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-navy-900 text-sm font-semibold text-white">OE{{ $i + 1 }}</span>
                                <p class="pt-1 font-sans leading-relaxed text-stone-600">{{ $texto }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
        @endif
    </section>

    <x-mas-en-seccion />
@endsection
