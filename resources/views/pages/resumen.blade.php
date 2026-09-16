@extends('layouts.app')

@section('title', 'Resumen del Programa — Derecho UNASAM')
@section('description', 'Resumen del Programa de Estudios de Derecho y Ciencias Políticas de la UNASAM: currículo flexible y por competencias.')

@section('content')
    <x-page-hero title="Resumen del Programa de Estudios"
        subtitle="Programa de Estudio de Derecho y Ciencias Políticas." />

    <section class="mx-auto max-w-6xl px-6 py-20">
        <div class="reveal max-w-3xl">
            <p class="chip">Plan de estudios</p>
            <h2 class="mt-4 text-3xl md:text-4xl">{{ $titulo ?: 'Currículo flexible y por competencias' }}</h2>
            <span class="mt-5 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>

            <div class="mt-6 space-y-4 font-sans text-[17px] leading-relaxed text-stone-600">
                @foreach (preg_split('/\R{2,}/', trim((string) $cuerpo)) as $parrafo)
                    <p>{{ $parrafo }}</p>
                @endforeach
            </div>
        </div>

        {{-- Marco legal.

             Va en dos columnas con la mascota al lado: son dos citas de la Ley
             Universitaria, texto denso y gris, y en una sola columna larga la
             página entera se leía como un documento sin maquetar. La
             ilustración ya viaja en el repositorio; no hay que subir nada. --}}
        <div class="mt-12 grid items-start gap-10 lg:grid-cols-[minmax(0,1fr)_16rem]">

            <div>
                <div class="reveal space-y-5" data-reveal-delay="0.1">
                    <blockquote class="rounded-[1.25rem] border-l-4 border-navy-300 bg-paper-deep p-6">
                        <p class="font-sans text-[15px] leading-relaxed text-stone-600">
                            <span class="font-semibold text-navy-900">Ley Universitaria N.º 30220, artículo 40.º (Diseño Curricular):</span>
                            {{ $cita1 }}
                        </p>
                    </blockquote>

                    <blockquote class="rounded-[1.25rem] border-l-4 border-navy-700 bg-paper-deep p-6">
                        <p class="font-sans text-[15px] leading-relaxed text-stone-600">
                            <span class="font-semibold text-navy-900">Artículo 79.º — De la Actualización del Currículo (2015):</span>
                            {{ $cita2 }}
                        </p>
                    </blockquote>
                </div>

                <p class="reveal mt-8 font-sans text-[17px] leading-relaxed text-stone-600" data-reveal-delay="0.15">
                    {{ $cierre }}
                </p>
            </div>

            <div class="reveal reveal-zoom hidden lg:block" data-reveal-delay="0.2" aria-hidden="true">
                <div class="baldosa baldosa-oro flex items-center justify-center p-6">
                    <img src="{{ asset('img/mascota-leyendo.webp') }}" alt="" loading="lazy" decoding="async"
                         class="h-auto w-full max-w-[12rem]">
                </div>
            </div>
        </div>
    </section>

    <x-mas-en-seccion />
@endsection
