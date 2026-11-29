@extends('layouts.app')

@section('title', 'Mi perfil — '.$revista->nombre_corto)

@section('content')
    <x-marco-cuenta ancho="max-w-3xl" titulo="Mi perfil"
        entradilla="Estos son los datos con los que se presentan tus envíos nuevos.">

        @if (session('perfil_guardado'))
            <div class="aviso aviso-exito mb-6" role="status">Tus datos quedaron guardados.</div>
        @endif
        @if (session('contrasena_cambiada'))
            <div class="aviso aviso-exito mb-6" role="status">Tu contraseña quedó cambiada.</div>
        @endif

        {{-- Quien llega rebotado desde el formulario de envío tiene que saber
             por qué está aquí. Sin esto solo veía una lista de errores en una
             pantalla que no había pedido. --}}
        @if (session('perfil_incompleto'))
            <div class="aviso aviso-atencion mb-6" role="alert" tabindex="-1" x-data x-init="$el.focus()">
                <p class="font-semibold">Falta completar tu perfil antes de enviar.</p>
                <p class="mt-1 text-sm leading-relaxed">
                    Estos datos quedan copiados en cada manuscrito que presentas, así que tienen que
                    estar completos antes. Corrige lo que se indica abajo y vuelve a
                    <a class="enlace-acento" href="{{ route('revista.envios') }}" wire:navigate.hover>presentar tu manuscrito</a>.
                </p>
            </div>
        @endif

        <form method="post" action="{{ route('revista.autor.perfil.guardar') }}" class="rounded-lg border border-stone-200 bg-white p-6 md:p-8">
            @csrf

            @if ($errors->getBag('default')->any())
                <div class="aviso aviso-error mb-6" role="alert" tabindex="-1" x-data x-init="$el.focus()">
                    <ul class="list-disc pl-5 text-sm">
                        @foreach ($errors->getBag('default')->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <div class="grid gap-5 md:grid-cols-2">
                @foreach ([
                    ['nombres', 'Nombres', 'text', true],
                    ['apellidos', 'Apellidos', 'text', true],
                    ['documento_identidad', 'DNI o pasaporte', 'text', true],
                    ['afiliacion', 'Afiliación institucional', 'text', true],
                    ['ciudad', 'Ciudad', 'text', true],
                    ['pais', 'País', 'pais', true],
                    ['whatsapp', 'WhatsApp con código de país', 'tel', true],
                    ['orcid', 'ORCID (opcional)', 'text', false],
                ] as [$name, $label, $type, $obligatorio])
                    @if ($type === 'pais')
                        <x-campo-pais id="perfil-pais" :etiqueta="$label" :valor="$autor->pais" />
                    @else
                        <label class="block" for="perfil-{{ $name }}">
                            <span class="campo-etiqueta">{{ $label }}</span>
                            <input id="perfil-{{ $name }}" type="{{ $type }}" name="{{ $name }}"
                                   value="{{ old($name, $autor->{$name}) }}" @required($obligatorio) class="campo mt-2">
                        </label>
                    @endif
                @endforeach

                <label class="block md:col-span-2">
                    <span class="campo-etiqueta">Correo institucional</span>
                    <input type="email" value="{{ $autor->email }}" disabled class="campo mt-2">
                </label>
            </div>

            {{--
                Cambiar estos datos NO reescribe los envíos ya presentados: cada
                manuscrito guarda copia de lo que se declaró el día que se envió.
                Decirlo aquí evita que alguien corrija su afiliación creyendo que
                arregla un envío anterior, y que se sorprenda al ver que no.
            --}}
            <p class="mt-7 border-t border-stone-200 pt-6 text-sm leading-relaxed text-stone-600">
                Estos datos se usan en los envíos que hagas <strong>a partir de ahora</strong>. Los manuscritos ya
                presentados conservan los datos tal como los declaraste entonces: forman parte del expediente y por
                eso no cambian.
                Para corregir el correo de la cuenta, escribe a
                <a class="enlace-acento" href="mailto:{{ $revista->contacto_email }}">{{ $revista->contacto_email }}</a>.
            </p>

            <button class="boton-revista mt-7" type="submit">Guardar mis datos</button>
        </form>

        <form method="post" action="{{ route('revista.autor.perfil.contrasena') }}" class="mt-8 rounded-lg border border-stone-200 bg-white p-6 md:p-8">
            @csrf
            <h2 class="text-2xl text-navy-950">Cambiar mi contraseña</h2>

            @if ($errors->getBag('contrasena')->any())
                <div class="aviso aviso-error mt-6" role="alert" tabindex="-1" x-data x-init="$el.focus()">
                    <ul class="list-disc pl-5 text-sm">
                        @foreach ($errors->getBag('contrasena')->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <label class="mt-6 block" for="perfil-password-actual">
                <span class="campo-etiqueta">Contraseña actual</span>
                <input id="perfil-password-actual" type="password" name="password_actual" required
                       autocomplete="current-password" class="campo mt-2">
            </label>

            <div class="mt-5 grid gap-5 md:grid-cols-2">
                <label class="block" for="perfil-password">
                    <span class="campo-etiqueta">Contraseña nueva</span>
                    <input id="perfil-password" type="password" name="password" required
                           autocomplete="new-password" class="campo mt-2">
                </label>
                <label class="block" for="perfil-password-confirmation">
                    <span class="campo-etiqueta">Repite la nueva</span>
                    <input id="perfil-password-confirmation" type="password" name="password_confirmation" required
                           autocomplete="new-password" class="campo mt-2">
                </label>
            </div>

            <button class="boton-revista mt-7" type="submit">Cambiar la contraseña</button>
        </form>

        <x-slot:pie>
            <form method="post" action="{{ route('revista.autor.salir') }}">
                @csrf
                <button class="enlace-acento font-semibold" type="submit">Cerrar mi sesión</button>
            </form>
        </x-slot:pie>
    </x-marco-cuenta>
@endsection
