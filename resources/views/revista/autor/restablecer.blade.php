@extends('layouts.app')

@section('title', 'Elegir contraseña nueva — '.$revista->nombre_corto)

@section('content')
    <x-marco-cuenta titulo="Elige una contraseña nueva"
        entradilla="Al menos 12 caracteres, con letras y números, y que no aparezca en filtraciones conocidas.">

        <form method="post" action="{{ route('revista.autor.restablecer.guardar') }}" class="rounded-lg border border-stone-200 bg-white p-6 md:p-8">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            @if ($errors->any())
                <div class="aviso aviso-error mb-6" role="alert" tabindex="-1" x-data x-init="$el.focus()">
                    <ul class="list-disc pl-5 text-sm">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <label class="block" for="restablecer-email">
                <span class="campo-etiqueta">Correo institucional</span>
                <input id="restablecer-email" type="email" name="email" value="{{ old('email', $email) }}" required
                       autocomplete="username" class="campo mt-2">
            </label>

            <label class="mt-5 block" for="restablecer-password">
                <span class="campo-etiqueta">Contraseña nueva</span>
                <input id="restablecer-password" type="password" name="password" required
                       autocomplete="new-password" class="campo mt-2">
            </label>

            <label class="mt-5 block" for="restablecer-password-confirmation">
                <span class="campo-etiqueta">Repite la contraseña nueva</span>
                <input id="restablecer-password-confirmation" type="password" name="password_confirmation" required
                       autocomplete="new-password" class="campo mt-2">
            </label>

            <button class="boton-revista mt-7 w-full justify-center" type="submit">Guardar la contraseña</button>
        </form>
    </x-marco-cuenta>
@endsection
