@extends('layouts.app')

@section('title', 'Recuperar contraseña — '.$revista->nombre_corto)

@section('content')
    <x-marco-cuenta titulo="Recuperar tu contraseña"
        entradilla="Escribe tu correo institucional y te enviaremos un enlace para elegir una nueva.">

        @if (session('recuperacion_enviada'))
            <div class="aviso aviso-exito mb-6" role="status">
                Si esa dirección corresponde a una cuenta, ya va en camino un correo con el enlace. Caduca en una hora.
            </div>
        @endif

        <form method="post" action="{{ route('revista.autor.recuperar.enviar') }}" class="rounded-lg border border-stone-200 bg-white p-6 md:p-8">
            @csrf
            <input name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

            @if ($errors->any())
                <div class="aviso aviso-error mb-6" role="alert" tabindex="-1" x-data x-init="$el.focus()">
                    <ul class="list-disc pl-5 text-sm">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <label class="block" for="recuperar-email">
                <span class="campo-etiqueta">Correo institucional</span>
                <input id="recuperar-email" type="email" name="email" value="{{ old('email') }}" required
                       autocomplete="username" class="campo mt-2">
            </label>

            <button class="boton-revista mt-7 w-full justify-center" type="submit">Enviarme el enlace</button>
        </form>

        <x-slot:pie>
            <a class="font-semibold enlace-acento" href="{{ route('revista.autor.acceso') }}" wire:navigate.hover>Volver a entrar</a>
        </x-slot:pie>
    </x-marco-cuenta>
@endsection
