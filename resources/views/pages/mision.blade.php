@extends('layouts.app')

@section('title', 'Misión y Visión — Derecho UNASAM')
@section('description', 'Misión y visión del Programa de Estudios de Derecho y Ciencias Políticas de la UNASAM: el propósito que nos guía y el horizonte al que aspiramos.')

@section('content')
    <x-page-hero title="Misión y Visión"
        subtitle="El propósito que nos guía y el horizonte al que aspiramos." />

    <section class="mx-auto max-w-7xl px-6 py-20">
        <div class="grid gap-8 lg:grid-cols-2">
            {{-- Misión (oscura) --}}
            <x-reveal>
                <div class="bloque-color banda-tinta relative flex h-full flex-col p-10 md:p-12">
                    <span class="pointer-events-none absolute -right-6 -top-10 select-none font-display text-[12rem] font-extrabold leading-none text-white/[0.05]" aria-hidden="true">§</span>
                    <p class="chip chip-claro relative w-fit">Misión</p>
                    <p class="relative mt-7 text-2xl leading-relaxed text-white/90">{{ $mision }}</p>
                </div>
            </x-reveal>

            {{-- Visión (clara) --}}
            <x-reveal :delay="0.12">
                <div class="baldosa baldosa-oro flex h-full flex-col p-10 md:p-12">
                    <p class="chip relative w-fit">Visión</p>
                    <p class="relative mt-7 text-2xl leading-relaxed text-navy-900">{{ $vision }}</p>
                </div>
            </x-reveal>
        </div>
    </section>

    <x-mas-en-seccion />
@endsection
