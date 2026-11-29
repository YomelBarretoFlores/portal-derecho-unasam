@extends('layouts.app')

@section('title', 'Confirma tu correo — '.$revista->nombre_corto)

@section('content')
    {{--
        Esta pantalla dice exactamente lo mismo tanto si la cuenta se acaba de
        crear como si ese correo ya estaba registrado. No es vaguedad: si
        cambiara, el formulario de registro se convertiría en una forma de
        averiguar qué personas tienen cuenta probando direcciones.
    --}}
    <x-marco-cuenta titulo="Revisa tu correo"
        entradilla="Si la dirección es válida, te hemos enviado un mensaje con un enlace para confirmar tu cuenta.">

        <div class="rounded-lg border border-stone-200 bg-white p-6 md:p-8">
            <p class="leading-relaxed">
                El enlace caduca en una hora. Cuando lo abras, tu cuenta quedará confirmada y podrás entrar para
                enviar tu manuscrito.
            </p>
            <p class="mt-4 leading-relaxed text-stone-600">
                Si no lo encuentras, mira en la carpeta de correo no deseado antes de pedir otro.
            </p>

            <div class="mt-7 flex flex-wrap gap-3">
                <a class="boton-revista" href="{{ route('revista.autor.acceso') }}" wire:navigate.hover>Ir a entrar</a>
                <a class="boton-revista" href="{{ route('revista.autor.reenviar') }}" wire:navigate.hover>Pedir otro correo</a>
            </div>
        </div>

        <x-slot:pie>
            ¿Problemas para confirmar? Escribe a
            <a class="font-semibold enlace-acento" href="mailto:{{ $revista->contacto_email }}">{{ $revista->contacto_email }}</a>.
        </x-slot:pie>
    </x-marco-cuenta>
@endsection
