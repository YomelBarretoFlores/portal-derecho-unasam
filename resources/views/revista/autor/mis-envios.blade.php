@extends('layouts.app')

@section('title', 'Mis envíos — '.$revista->nombre_corto)

@section('content')
    <x-marco-cuenta ancho="max-w-4xl" titulo="Mis envíos"
        entradilla="Cada manuscrito que has presentado, con la fase en la que se encuentra.">

        @if ($envios->isEmpty())
            <x-revista-vacio :nivel="2" title="Todavía no has enviado ningún manuscrito"
                description="Cuando presentes tu primer trabajo aparecerá aquí, con su expediente y las fechas de cada fase."
                action="Enviar un manuscrito" :href="route('revista.envios')" />
        @else
            <ul class="space-y-4">
                @foreach ($envios as $envio)
                    @php($fase = \App\Models\RevistaEnvio::fasePublica($envio->estado))
                    <li>
                        <a href="{{ route('revista.autor.envio', $envio->codigo_seguimiento) }}" wire:navigate.hover
                           class="block rounded-lg border border-stone-200 bg-white p-5 hover:border-navy-700 md:p-6">
                            <p class="font-mono text-sm text-stone-600">{{ $envio->codigo_seguimiento }}</p>
                            <h2 class="mt-2 text-xl leading-snug text-navy-950">{{ $envio->titulo }}</h2>

                            <dl class="mt-5 grid gap-4 sm:grid-cols-3">
                                <div class="dato">
                                    <dt>Fase</dt>
                                    <dd class="mt-1 font-semibold text-navy-900">{{ $fase ?? \App\Models\RevistaEnvio::ESTADOS[$envio->estado] ?? $envio->estado }}</dd>
                                </div>
                                <div class="dato">
                                    <dt>Enviado el</dt>
                                    <dd class="mt-1">{{ $envio->created_at?->translatedFormat('d \d\e F \d\e Y') }}</dd>
                                </div>
                                <div class="dato">
                                    <dt>Correcciones</dt>
                                    <dd class="mt-1">{{ $envio->versiones_count }}</dd>
                                </div>
                            </dl>

                            @if (in_array($envio->estado, \App\Models\RevistaEnvio::ESTADOS_ADMITEN_CORRECCION, true))
                                <p class="aviso aviso-error mt-5 text-sm">
                                    El equipo editorial ha observado este manuscrito: puedes enviar tu versión corregida.
                                </p>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        <x-slot:pie>
            <a class="font-semibold enlace-acento" href="{{ route('revista.autor.perfil') }}" wire:navigate.hover>Mi perfil</a>
            ·
            <a class="font-semibold enlace-acento" href="{{ route('revista.envios') }}" wire:navigate.hover>Enviar otro manuscrito</a>
        </x-slot:pie>
    </x-marco-cuenta>
@endsection
