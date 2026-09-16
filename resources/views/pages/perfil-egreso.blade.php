@extends('layouts.app')

@section('title', 'Perfil de Egreso — Derecho UNASAM')
@section('description', 'Perfil de egreso del Programa de Derecho de la UNASAM: el profesional que forma el Programa de Estudios de Derecho y Ciencias Políticas.')

@section('content')
    <x-page-hero title="Perfil de Egreso"
        subtitle="El profesional que forma el Programa de Estudios de Derecho y Ciencias Políticas." />

    <section class="relative mx-auto max-w-4xl overflow-hidden px-6 py-20">
        <div class="aurora -top-16 right-[-8rem] h-[28rem] w-[28rem] aurora-navy" aria-hidden="true"></div>
        @php
            $planes = [
                ['titulo' => 'Perfil de Egreso 2023', 'destacado' => true, 'cuerpo' => $egreso2023],
                ['titulo' => 'Perfil de Egreso 2019', 'destacado' => false, 'cuerpo' => $egreso2019],
            ];
        @endphp

        <div class="space-y-8">
            @foreach ($planes as $plan)
                <x-reveal>
                    <div class=" tarjeta p-8 md:p-10">
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 class="text-2xl md:text-3xl">{{ $plan['titulo'] }}</h2>
                            @if ($plan['destacado'])
                                <span class="pill bg-navy-50 text-navy-700">Vigente</span>
                            @endif
                        </div>
                        <span class="mt-4 block w-16" aria-hidden="true"><span class="subrayado-vivo"></span></span>
                        <div class="mt-5 space-y-4 font-sans text-[17px] leading-relaxed text-stone-600">
                            @foreach (preg_split('/\R{2,}/', trim((string) $plan['cuerpo'])) as $parrafo)
                                <p>{{ $parrafo }}</p>
                            @endforeach
                        </div>
                    </div>
                </x-reveal>
            @endforeach
        </div>
    </section>

    <x-mas-en-seccion />
@endsection
