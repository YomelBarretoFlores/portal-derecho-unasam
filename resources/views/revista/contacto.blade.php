@extends('layouts.app')
@section('title', 'Contacto — '.$revista->nombre_corto)
@section('description', 'Canales oficiales del equipo editorial de '.$revista->nombre_corto.'.')

@section('content')
<x-revista-hero title="Contacto" subtitle="Canales oficiales del equipo editorial." :revista="$revista" />

<section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div class="min-w-0">
            @if ($contactos->isEmpty())
                <x-revista-vacio title="Los canales de contacto se publicarán aquí"
                    description="Los correos y teléfonos del equipo editorial se administran desde el panel de la revista."
                    action="Sobre la revista" :href="route('revista.sobre')" />
            @else
                <div class="divide-y divide-stone-200 border-y border-stone-200">
                    @foreach ($contactos as $contacto)
                        <article class="py-6">
                            <p class="text-sm text-stone-500">{{ \App\Models\RevistaContacto::TIPOS[$contacto->tipo] ?? $contacto->tipo }}</p>
                            <h2 class="mt-1 text-xl leading-snug text-navy-950">{{ $contacto->nombre }}</h2>
                            @if ($contacto->cargo)
                                <p class="mt-1 text-sm text-stone-600">{{ $contacto->cargo }}</p>
                            @endif
                            <div class="mt-3 space-y-1.5 text-sm">
                                @if ($contacto->email)
                                    <a class="enlace-acento flex items-center gap-2.5"
                                       href="mailto:{{ $contacto->email }}">
                                        <x-ui-icon name="mail" class="h-4 w-4 shrink-0" /> {{ $contacto->email }}
                                    </a>
                                @endif
                                @if ($contacto->telefono)
                                    <a class="enlace-acento flex items-center gap-2.5"
                                       href="tel:+51{{ preg_replace('/\D/', '', $contacto->telefono) }}">
                                        <x-ui-icon name="phone" class="h-4 w-4 shrink-0" /> {{ $contacto->telefono }}
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            @if ($revista->facebook_url || $revista->whatsapp_url)
                <div class="mt-10 flex flex-wrap gap-3">
                    @if ($revista->facebook_url)
                        <a class="boton-revista" href="{{ $revista->facebook_url }}" target="_blank" rel="noopener">Facebook oficial</a>
                    @endif
                    @if ($revista->whatsapp_url)
                        <a class="boton-revista" href="{{ $revista->whatsapp_url }}" target="_blank" rel="noopener">WhatsApp oficial</a>
                    @endif
                </div>
            @endif
        </div>

        <aside aria-label="Información de la revista">
            <x-revista-lateral :revista="$revista" :presentacion="false" />
        </aside>
    </div>
</section>

@endsection
