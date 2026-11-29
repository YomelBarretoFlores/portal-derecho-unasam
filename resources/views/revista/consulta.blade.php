@extends('layouts.app')
@section('title','Consultar envío — '.$revista->nombre_corto)
@section('content')
<x-revista-hero title="Consultar mi envío" subtitle="Revisa en qué fase editorial se encuentra tu manuscrito." />

<section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div class="min-w-0 max-w-3xl">

        <form method="post" action="{{ route('revista.envios.consulta.buscar') }}" class="rounded-lg border border-stone-200 bg-white p-6 md:p-8">
            @csrf
            <h2 class="text-2xl text-navy-950">Datos de seguimiento</h2>
            <p class="mt-3 text-sm leading-relaxed text-stone-600">Introduce el código que recibiste al enviar tu manuscrito y el mismo correo institucional con el que lo presentaste.</p>

            <label class="mt-6 block text-sm font-semibold text-navy-900" for="consulta-codigo">Código de seguimiento</label>
            <input id="consulta-codigo" name="codigo_seguimiento" value="{{ old('codigo_seguimiento') }}" required
                   placeholder="DYC-XXXXXXXXXXXX" autocomplete="off"
                   @if($errors->getBag('consulta')->has('codigo_seguimiento')) aria-describedby="consulta-errores" aria-invalid="true" @endif
                   class="campo mt-2 font-mono uppercase">

            <label class="mt-5 block text-sm font-semibold text-navy-900" for="consulta-email">Correo institucional</label>
            <input id="consulta-email" type="email" name="email_consulta" value="{{ old('email_consulta') }}" required
                   @if($errors->getBag('consulta')->has('codigo_seguimiento')) aria-describedby="consulta-errores" @endif
                   class="campo mt-2">

            @if($errors->getBag('consulta')->any())
                <div id="consulta-errores" class="aviso aviso-error mt-5" role="alert" tabindex="-1" x-data x-init="$el.focus()">
                    <ul class="list-disc pl-5 text-sm">
                        @foreach($errors->getBag('consulta')->all() as $error)<li>{{ $error }}</li>@endforeach
                    </ul>
                </div>
            @endif

            <button class="boton-revista mt-6 w-full justify-center" type="submit">Consultar estado</button>

            <p class="mt-6 border-t border-stone-200 pt-5 text-sm leading-relaxed text-stone-600">
                ¿Perdiste tu código? Escribe a
                <a class="font-semibold enlace-acento" href="mailto:{{ $revista->contacto_email }}">{{ $revista->contacto_email }}</a>
                desde el mismo correo con el que hiciste el envío y el equipo editorial te lo recuperará.
            </p>
        </form>

        <div class="mt-10 border-t border-stone-200 pt-10">
            @if($resultado)
                <article>
                    <div>
                        <p class="font-mono text-sm text-stone-600">Envío {{ $resultado['codigo'] }}</p>
                        {{-- Con cuentas, el título no sale aquí: un código de
                             seguimiento se comparte por correo o por WhatsApp, y
                             quien lo tenga en la mano no tiene por qué saber
                             sobre qué escribe su autor. El expediente completo
                             está en «Mis envíos», detrás de la sesión. --}}
                        <h2 class="mt-2 text-2xl leading-tight text-navy-950">{{ $resultado['titulo'] ?? 'Seguimiento del manuscrito' }}</h2>
                    </div>

                    {{-- La misma línea de avance que la página de Envíos, pero
                         con la fase del manuscrito marcada: el autor ve lo
                         recorrido y lo que falta, no solo el nombre suelto de
                         una fase. Sale de FASES_PUBLICAS igual que el mapa, así
                         que los dos no pueden contradecirse. --}}
                    <div class="mt-6 border-t border-stone-200 pt-6">
                        <x-linea-pasos
                            class="linea-pasos-apilada"
                            :pasos="array_keys(\App\Models\RevistaEnvio::FASES_PUBLICAS)"
                            :actual="$resultado['fase'] ?? null"
                            aria-label="Avance editorial de tu manuscrito" />
                    </div>

                    <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                        <div class="dato border-t border-stone-200 pt-3">
                            <dt>Fase editorial</dt>
                            <dd class="mt-1 text-lg font-semibold text-navy-950">{{ $resultado['estado'] }}</dd>
                        </div>
                        <div class="dato border-t border-stone-200 pt-3">
                            <dt>Recibido el</dt>
                            <dd class="mt-1">{{ \Illuminate\Support\Carbon::parse($resultado['recibido_en'])->translatedFormat('d \d\e F \d\e Y, H:i') }}</dd>
                        </div>
                        @isset($resultado['tipo'])
                            <div class="dato border-t border-stone-200 pt-3">
                                <dt>Tipo de contribución</dt>
                                <dd class="mt-1">{{ $resultado['tipo'] }}</dd>
                            </div>
                        @endisset
                        @isset($resultado['versiones'])
                            <div class="dato border-t border-stone-200 pt-3">
                                <dt>Correcciones recibidas</dt>
                                <dd class="mt-1">{{ $resultado['versiones'] }}</dd>
                            </div>
                        @endisset
                        @if($resultado['linea'] ?? null)
                            <div class="dato border-t border-stone-200 pt-3 sm:col-span-2">
                                <dt>Línea de investigación</dt>
                                <dd class="mt-1">{{ $resultado['linea'] }}</dd>
                            </div>
                        @endif
                    </dl>

                    <div class="mt-6 border-t border-stone-200 pt-6">
                        @if($resultado['con_cuentas'] ?? false)
                            @if($resultado['admite_correccion'] ?? false)
                                <p class="leading-relaxed">
                                    El equipo editorial ha observado tu manuscrito: <strong>hay una corrección
                                    pendiente</strong>. Entra con tu cuenta para leer las observaciones y enviar tu
                                    versión corregida.
                                </p>
                            @else
                                <p class="leading-relaxed">
                                    Con una cuenta ves el expediente completo: el historial fechado, las observaciones que
                                    hayas recibido y quién tomó cada decisión. Y envías tus correcciones sin este código.
                                </p>
                            @endif
                            <div class="mt-5 flex flex-wrap gap-3">
                                <a class="boton-revista" href="{{ route('revista.autor.registro') }}" wire:navigate.hover>Crear una cuenta</a>
                                <a class="boton-revista" href="{{ route('revista.autor.acceso') }}" wire:navigate.hover>Ya tengo cuenta</a>
                            </div>
                        @elseif($resultado['admite_correccion'] ?? false)
                            <p class="leading-relaxed">El equipo editorial ha observado tu manuscrito: <strong>puedes enviar tu versión corregida ahora</strong>.</p>
                            <a class="boton-revista mt-5" href="{{ route('revista.envios') }}#correccion">Enviar corrección</a>
                        @else
                            <p class="leading-relaxed text-stone-600">Tu manuscrito no está en fase de corrección en este momento. El equipo editorial se comunicará contigo por correo cuando haya novedades.</p>
                        @endif
                    </div>
                </article>
            @else
                <div>
                    <h2 class="text-2xl text-navy-950">Consulta el estado de tu manuscrito</h2>
                    @if($conCuentas)
                        <p class="mt-4 max-w-xl leading-relaxed">Completa el formulario con tu código de seguimiento y tu correo institucional para ver en qué fase está tu envío.</p>
                        <p class="mt-4 max-w-xl leading-relaxed text-stone-600">
                            El expediente completo —el historial fechado, las observaciones y quién tomó cada
                            decisión— está en tu cuenta.
                        </p>
                        <div class="mt-7 flex flex-wrap gap-3">
                            <a class="boton-revista" href="{{ route('revista.autor.acceso') }}" wire:navigate.hover>Entrar en mi cuenta</a>
                            <a class="boton-revista" href="{{ route('revista.autor.registro') }}" wire:navigate.hover>Crear una cuenta</a>
                        </div>
                    @else
                        <p class="mt-4 max-w-xl leading-relaxed">Completa el formulario con tu código de seguimiento y tu correo institucional. Verás la fase editorial en la que se encuentra tu envío y si puedes presentar una versión corregida.</p>
                    @endif
                </div>
            @endif
        </div>
        </div>

        <aside aria-label="Información de la revista">
            <x-revista-lateral :revista="$revista" :presentacion="false" />
        </aside>
    </div>
</section>
@endsection
