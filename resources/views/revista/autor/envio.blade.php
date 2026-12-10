@extends('layouts.app')

@section('title', 'Envío '.$envio->codigo_seguimiento.' — '.$revista->nombre_corto)

@section('content')
    <x-marco-cuenta ancho="max-w-4xl" titulo="{{ $envio->titulo }}"
        entradilla="Expediente {{ $envio->codigo_seguimiento }}">

        @if (session('correccion_enviada'))
            <div class="aviso aviso-exito mb-6" role="status">
                Tu versión corregida quedó registrada. El equipo editorial la revisará y verás el resultado aquí mismo.
            </div>
        @endif

        {{-- La misma línea de avance que usa la consulta pública y el diagrama
             de «Envíos»: las tres salen de FASES_PUBLICAS, así que no pueden
             contradecirse entre ellas. --}}
        <div class="rounded-lg border border-stone-200 bg-white p-6 md:p-8">
            <x-linea-pasos
                class="linea-pasos-apilada"
                :pasos="array_keys(\App\Models\RevistaEnvio::FASES_PUBLICAS)"
                :actual="$fase"
                aria-label="Avance editorial de tu manuscrito" />
        </div>

        <dl class="mt-6 grid gap-4 sm:grid-cols-2">
            <div class="dato border-t border-stone-200 pt-3">
                <dt>Tipo de contribución</dt>
                <dd class="mt-2">{{ \App\Models\RevistaEnvio::TIPOS[$envio->tipo_contribucion] ?? $envio->tipo_contribucion }}</dd>
            </div>
            <div class="dato border-t border-stone-200 pt-3">
                <dt>Enviado el</dt>
                <dd class="mt-2">{{ $envio->created_at?->translatedFormat('d \d\e F \d\e Y, H:i') }}</dd>
            </div>
            @if ($envio->lineaInvestigacion)
                <div class="dato border-t border-stone-200 pt-3 sm:col-span-2">
                    <dt>Línea de investigación</dt>
                    <dd class="mt-2">{{ $envio->lineaInvestigacion->nombre }}</dd>
                </div>
            @endif
        </dl>

        {{-- El historial: lo que el cliente pedía. Sale de la bitácora que el
             equipo editorial escribe desde el panel, filtrada por
             «visible_para_autor», así que las notas internas no llegan aquí
             aunque vivan en las mismas filas. --}}
        <section class="mt-10 border-t border-stone-200 pt-10">
            <h2 class="text-2xl text-navy-950">Historial</h2>

            @if ($eventos->isEmpty())
                <p class="mt-4 leading-relaxed text-stone-600">Todavía no hay movimientos que mostrar.</p>
            @else
                <ol class="mt-6 space-y-4">
                    @foreach ($eventos->sortByDesc('ocurrido_en') as $evento)
                        <li class="rounded-lg border border-stone-200 bg-white p-5">
                            <p class="text-sm text-stone-600">{{ $evento->ocurrido_en->translatedFormat('d \d\e F \d\e Y, H:i') }}</p>
                            <h3 class="mt-2 text-lg font-semibold text-navy-900">{{ $evento->etiqueta }}</h3>

                            @if ($evento->nota_publica)
                                <p class="mt-3 leading-relaxed">{{ $evento->nota_publica }}</p>
                            @endif

                            {{-- Al autor se le habla en nombre del equipo, no de la persona:
                                 el nombre del editor queda en el panel para el registro interno. --}}
                            @if ($evento->actor_type)
                                <p class="mt-3 text-sm text-stone-600">Registrado por el equipo editorial</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="mt-10 border-t border-stone-200 pt-10">
            <h2 class="text-2xl text-navy-950">Lo que enviaste</h2>
            <ul class="mt-5 grid gap-3 sm:grid-cols-2">
                @foreach (['manuscrito' => 'Manuscrito', 'carta' => 'Carta de presentación', 'declaracion' => 'Declaración', 'constancia' => 'Constancia de estilo'] as $tipo => $etiqueta)
                    <li>
                        <a class="boton-revista w-full justify-center" href="{{ route('revista.autor.envio.archivo', [$envio->codigo_seguimiento, $tipo]) }}">
                            Descargar {{ $etiqueta }}
                        </a>
                    </li>
                @endforeach
                @foreach ($versiones as $version)
                    <li>
                        <a class="boton-revista w-full justify-center" href="{{ route('revista.autor.envio.version', [$envio->codigo_seguimiento, $version->numero]) }}">
                            Descargar Versión corregida {{ $version->numero }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>

        @if ($admiteCorreccion)
            <section class="mt-10 border-t border-stone-200 pt-10" id="correccion">
                <h2 class="text-2xl text-navy-950">Enviar tu versión corregida</h2>
                <p class="mt-3 leading-relaxed text-stone-600">
                    No hace falta ningún código: ya sabemos que este manuscrito es tuyo.
                </p>

                <form method="post" action="{{ route('revista.autor.envio.correccion', $envio->codigo_seguimiento) }}"
                      enctype="multipart/form-data" class="mt-6 rounded-lg border border-stone-200 bg-white p-6 md:p-8">
                    @csrf
                    <input name="website_correction" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                    @if ($errors->any())
                        <div class="aviso aviso-error mb-6" role="alert" tabindex="-1" x-data x-init="$el.focus()">
                            <ul class="list-disc pl-5 text-sm">
                                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    <label class="block" for="correccion-archivo">
                        <span class="campo-etiqueta">Manuscrito corregido (DOCX)</span>
                        <input id="correccion-archivo" type="file" name="manuscrito_corregido" accept=".docx" required
                               class="campo-archivo mt-2">
                    </label>

                    <label class="mt-5 block" for="correccion-nota">
                        <span class="campo-etiqueta">Nota para el equipo editorial (opcional)</span>
                        <textarea id="correccion-nota" name="nota_autor" rows="4" class="campo mt-2"></textarea>
                    </label>

                    <button class="boton-revista mt-7" type="submit">Enviar la corrección</button>
                </form>
            </section>
        @endif

        <x-slot:pie>
            <a class="font-semibold enlace-acento" href="{{ route('revista.autor.mis-envios') }}" wire:navigate.hover>Volver a mis envíos</a>
            ·
            ¿Alguna duda? Escribe a
            <a class="font-semibold enlace-acento" href="mailto:{{ $revista->contacto_email }}">{{ $revista->contacto_email }}</a>.
        </x-slot:pie>
    </x-marco-cuenta>
@endsection
