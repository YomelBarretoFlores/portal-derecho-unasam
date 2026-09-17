@extends('layouts.app')

@section('title', 'Campo Laboral — Derecho UNASAM')
@section('description', 'Campo laboral del abogado UNASAM: las áreas profesionales donde se desempeñan los egresados del Programa de Derecho y Ciencias Políticas.')

@section('content')
    <x-page-hero title="Campo Laboral"
        subtitle="Las áreas profesionales donde se desempeñan nuestros egresados." />

    <section class="mx-auto max-w-7xl px-6 py-20">
        @if (collect($areas)->isEmpty())
            <x-empty-state title="Campo laboral" description="Las áreas de desempeño profesional se publicarán próximamente." />
        @else
        @php $tintes = ['baldosa-navy', 'baldosa-oro', 'baldosa-granate', 'baldosa-papel']; @endphp
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($areas as $i => $area)
                <x-reveal :delay="$i * 0.05">
                    <div class="baldosa flex h-full flex-col p-7 {{ $tintes[$i % count($tintes)] }}">
                        <span class="cifra-fondo absolute right-5 top-2 text-[4.5rem] leading-[0.8]" aria-hidden="true">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        {{-- h2: encima solo está el h1 de la página, no hay sección intermedia. --}}
                        <h2 class="relative text-lg font-semibold leading-snug text-navy-900">{{ $area->titulo }}</h2>
                        <p class="relative mt-2 font-sans text-sm leading-relaxed text-stone-600">{{ $area->descripcion }}</p>
                    </div>
                </x-reveal>
            @endforeach
        </div>
        @endif
    </section>

    <x-mas-en-seccion />
@endsection
