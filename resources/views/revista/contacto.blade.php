@extends('layouts.app')
@section('title', 'Contacto — '.$revista->nombre_corto)
@section('description', 'Canales oficiales del equipo editorial de '.$revista->nombre_corto.'.')

@section('content')
<x-revista-hero title="Contacto" subtitle="Canales oficiales del equipo editorial." :revista="$revista" />

<section class="mx-auto max-w-5xl px-6 py-16 md:py-20">
    @if ($contactos->isEmpty())
        <x-empty-state title="Los canales de contacto se publicarán aquí"
            description="Los correos y teléfonos del equipo editorial se administran desde el panel de la revista."
            action="Sobre la revista" :href="route('revista.sobre')" />
    @else
        <div class="stagger-children grid gap-5 md:grid-cols-2">
            @foreach ($contactos as $contacto)
                <article class="reveal tarjeta p-7">
                    <p class="chip">{{ \App\Models\RevistaContacto::TIPOS[$contacto->tipo] ?? $contacto->tipo }}</p>
                    <h2 class="mt-4 text-2xl leading-snug">{{ $contacto->nombre }}</h2>
                    @if ($contacto->cargo)
                        <p class="mt-2 text-sm text-stone-600">{{ $contacto->cargo }}</p>
                    @endif
                    <div class="mt-5 space-y-2 text-sm">
                        @if ($contacto->email)
                            <a class="link-arrow flex items-center gap-2.5 font-medium" style="color: var(--acento)"
                               href="mailto:{{ $contacto->email }}">
                                <x-ui-icon name="mail" class="h-4 w-4 shrink-0" /> {{ $contacto->email }}
                            </a>
                        @endif
                        @if ($contacto->telefono)
                            <a class="link-arrow flex items-center gap-2.5 font-medium" style="color: var(--acento)"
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
        <div class="reveal mt-10 flex flex-wrap gap-3">
            @if ($revista->facebook_url)
                <a class="btn btn-primary" href="{{ $revista->facebook_url }}" target="_blank" rel="noopener">Facebook oficial</a>
            @endif
            @if ($revista->whatsapp_url)
                <a class="btn btn-ghost" href="{{ $revista->whatsapp_url }}" target="_blank" rel="noopener">WhatsApp oficial</a>
            @endif
        </div>
    @endif
</section>

@include('revista.partials.continuar')
@endsection
