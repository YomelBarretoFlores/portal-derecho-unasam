@extends('layouts.app')

@section('title', 'Crear cuenta — '.$revista->nombre_corto)
@section('description', 'Crea tu cuenta de autor para enviar manuscritos a la revista y seguir su estado editorial.')

@section('content')
    <x-marco-cuenta ancho="max-w-3xl" titulo="Crear tu cuenta de autor"
        entradilla="Estos son los datos que hoy se piden en cada envío. Los escribes una vez y ya no vuelven a pedírsete: a partir de ahora tus manuscritos se envían con ellos.">

        <form method="post" action="{{ route('revista.autor.registro.crear') }}" class="rounded-lg border border-stone-200 bg-white p-6 md:p-8">
            @csrf
            <input name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

            @if ($errors->any())
                <div class="aviso aviso-error mb-6" role="alert" tabindex="-1" x-data x-init="$el.focus()">
                    <p class="font-semibold">Revisa los datos:</p>
                    <ul class="mt-2 list-disc pl-5 text-sm">
                        @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div class="grid gap-5 md:grid-cols-2">
                @foreach ([
                    ['nombres', 'Nombres', 'text', true, 'given-name'],
                    ['apellidos', 'Apellidos', 'text', true, 'family-name'],
                    ['email', 'Correo institucional', 'email', true, 'username'],
                    ['documento_identidad', 'DNI o pasaporte', 'text', true, 'off'],
                    ['afiliacion', 'Afiliación institucional', 'text', true, 'organization'],
                    ['ciudad', 'Ciudad', 'text', true, 'address-level2'],
                    ['pais', 'País', 'pais', true, 'country-name'],
                    ['whatsapp', 'WhatsApp con código de país', 'tel', true, 'tel'],
                    ['orcid', 'ORCID (opcional)', 'text', false, 'off'],
                ] as [$name, $label, $type, $obligatorio, $autocomplete])
                    @if ($type === 'pais')
                        <x-campo-pais id="registro-pais" :etiqueta="$label" />
                    @else
                        <label class="block" for="registro-{{ $name }}">
                            <span class="campo-etiqueta">{{ $label }}</span>
                            <input id="registro-{{ $name }}" type="{{ $type }}" name="{{ $name }}"
                                   value="{{ old($name) }}" @required($obligatorio)
                                   autocomplete="{{ $autocomplete }}" class="campo mt-2">
                        </label>
                    @endif
                @endforeach
            </div>

            <div class="mt-8 border-t border-stone-200 pt-7">
                <h2 class="text-xl font-semibold text-navy-900">Tu contraseña</h2>
                <p class="mt-2 text-sm leading-relaxed text-stone-600">
                    Al menos 12 caracteres, con letras y números. El portal comprueba además que no sea una
                    contraseña que ya aparezca en filtraciones conocidas.
                </p>

                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <label class="block" for="registro-password">
                        <span class="campo-etiqueta">Contraseña</span>
                        <input id="registro-password" type="password" name="password" required
                               autocomplete="new-password" class="campo mt-2">
                    </label>
                    <label class="block" for="registro-password-confirmation">
                        <span class="campo-etiqueta">Repite la contraseña</span>
                        <input id="registro-password-confirmation" type="password" name="password_confirmation" required
                               autocomplete="new-password" class="campo mt-2">
                    </label>
                </div>
            </div>

            <label class="mt-8 flex gap-3 border-t border-stone-200 pt-7">
                <input type="checkbox" name="consentimiento" value="1" required class="mt-1">
                <span class="text-sm leading-relaxed">
                    Autorizo el tratamiento de mis datos personales para gestionar mi cuenta y mis envíos editoriales,
                    conforme a la
                    <a class="enlace-acento" href="{{ route('revista.privacidad') }}" wire:navigate.hover>declaración de privacidad</a>.
                </span>
            </label>

            <button class="boton-revista mt-7 w-full justify-center" type="submit">Crear mi cuenta</button>
        </form>

        <x-slot:pie>
            ¿Ya tienes cuenta?
            <a class="font-semibold enlace-acento" href="{{ route('revista.autor.acceso') }}" wire:navigate.hover>Entrar</a>.
        </x-slot:pie>
    </x-marco-cuenta>
@endsection
