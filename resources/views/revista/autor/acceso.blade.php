@extends('layouts.app')

@section('title', 'Entrar — '.$revista->nombre_corto)
@section('description', 'Accede a tu cuenta para enviar manuscritos y seguir su estado editorial.')

@section('content')
    <x-marco-cuenta titulo="Entrar en tu cuenta"
        entradilla="Con tu cuenta envías manuscritos sin volver a escribir tus datos y sigues en qué fase está cada uno.">

        @if (session('verificacion_hecha'))
            <div class="aviso aviso-exito mb-6" role="status">Tu correo quedó confirmado. Ya puedes entrar.</div>
        @endif
        @if (session('verificacion_ya_hecha'))
            <div class="aviso aviso-exito mb-6" role="status">Ese correo ya estaba confirmado. Puedes entrar con normalidad.</div>
        @endif
        @if (session('verificacion_fallida'))
            <div class="aviso aviso-error mb-6" role="alert">Ese enlace de confirmación no es válido o ya caducó. Puedes pedir uno nuevo.</div>
        @endif
        @if (session('contrasena_restablecida'))
            <div class="aviso aviso-exito mb-6" role="status">Tu contraseña quedó cambiada. Entra con la nueva.</div>
        @endif

        <form method="post" action="{{ route('revista.autor.acceso.entrar') }}" class="rounded-lg border border-stone-200 bg-white p-6 md:p-8">
            @csrf
            <input name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

            @if ($errors->any())
                <div class="aviso aviso-error mb-6" role="alert" tabindex="-1" x-data x-init="$el.focus()">
                    <ul class="list-disc pl-5 text-sm">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <label class="block" for="acceso-email">
                <span class="campo-etiqueta">Correo institucional</span>
                <input id="acceso-email" type="email" name="email" value="{{ old('email') }}" required
                       autocomplete="username" class="campo mt-2">
            </label>

            <label class="mt-5 block" for="acceso-password">
                <span class="campo-etiqueta">Contraseña</span>
                <input id="acceso-password" type="password" name="password" required
                       autocomplete="current-password" class="campo mt-2">
            </label>

            <button class="boton-revista mt-7 w-full justify-center" type="submit">Entrar</button>

            <p class="mt-5 text-center text-sm">
                <a class="enlace-acento" href="{{ route('revista.autor.recuperar') }}" wire:navigate.hover>He olvidado mi contraseña</a>
            </p>
        </form>

        <x-slot:pie>
            ¿Todavía no tienes cuenta?
            <a class="font-semibold enlace-acento" href="{{ route('revista.autor.registro') }}" wire:navigate.hover>Crear una cuenta</a>.
            <br>
            ¿No te llegó el correo de confirmación?
            <a class="font-semibold enlace-acento" href="{{ route('revista.autor.reenviar') }}" wire:navigate.hover>Pedir otro</a>.
        </x-slot:pie>
    </x-marco-cuenta>
@endsection
