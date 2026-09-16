{{-- ════════════════════════════════════════════════════════════════════════
     PREGUNTAS FRECUENTES — MAQUETA EN LA FORMA, DATOS REALES EN EL FONDO
     ------------------------------------------------------------------------
     El acordeón que llevan las tres plantillas de referencia.

     A diferencia de los testimonios, aquí NO hay nada inventado: las seis
     respuestas son datos que el propio portal ya publica —la duración de la
     malla, el grado y el título, la sede, los dos planes vigentes, la ficha de
     la revista y el contacto oficial—. Se puede enseñar al cliente sin
     reparos.

     Lo que sí es provisional es que estén ESCRITAS EN LA PLANTILLA. Eso es
     justamente el defecto que vigila LaPortadaSigueSiendoAdministrableTest:
     contenido que el equipo no puede tocar desde el panel. Para hacerlo de
     verdad hace falta un recurso «Preguntas frecuentes» —pregunta, respuesta,
     orden y estado editorial—, como Objetivos o Competencias.

     Construido con <details>/<summary>: sin JavaScript abre y cierra igual, el
     teclado funciona solo y los lectores de pantalla anuncian el estado sin
     que haya que declarar nada.
     ════════════════════════════════════════════════════════════════════════ --}}
@php
    $preguntas = [
        ['¿Cuánto dura la carrera de Derecho en la UNASAM?',
         'Seis años, repartidos en doce ciclos académicos. Los planes de estudio 2019 y 2023 llegan ambos al ciclo XII.'],
        ['¿Qué grado y qué título se obtienen?',
         'Al concluir los estudios se obtiene el grado académico de Bachiller en Derecho y, tras el procedimiento correspondiente, el título profesional de Abogado o Abogada.'],
        ['¿Dónde se estudia y en qué modalidad?',
         'En la Ciudad Universitaria de la UNASAM, en Huaraz, Áncash. La modalidad es presencial.'],
        ['¿Qué plan de estudios está vigente?',
         'El plan 2023 es el vigente para quienes ingresan. El plan 2019 sigue publicado porque lo siguen cursando las promociones que empezaron con él; ambos pueden consultarse en la sección Estudiantes.'],
        ['¿El programa publica investigación propia?',
         'Sí. «Derecho y Cultura» es la revista científica de Derecho y Antropología Jurídica de la facultad: digital, semestral, con revisión por pares doble ciego y norma de citación APA 7.ª edición.'],
        ['¿Cómo se contacta con la facultad?',
         'Por la mesa de partes digital de la universidad y por el teléfono institucional, ambos publicados en el pie de esta página.'],
    ];
@endphp

<section class="relative overflow-hidden px-6 py-20 md:py-24">
    <div class="mx-auto max-w-4xl">
    <div class="aurora -top-10 right-[-6rem] h-[24rem] w-[24rem] aurora-navy" aria-hidden="true"></div>

    <div class="reveal text-center">
        <p class="chip mx-auto">Preguntas frecuentes</p>
        <h2 class="mt-4 text-3xl md:text-[2.75rem]">Lo que más nos preguntan</h2>
        <span class="mx-auto mt-4 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>
        <p class="mt-5 inline-flex items-center gap-2 rounded-full border border-dashed border-stone-400 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.12em] text-stone-600">
            Maqueta · pendiente de pasar al panel
        </p>
    </div>

    <div class="stagger-children mt-12 space-y-3">
        @foreach ($preguntas as $i => [$pregunta, $respuesta])
            <details class="reveal acordeon tarjeta" @if ($i === 0) open @endif>
                <summary>
                    <span>{{ $pregunta }}</span>
                    <span class="acordeon-signo" aria-hidden="true"></span>
                </summary>
                <div class="acordeon-cuerpo">{{ $respuesta }}</div>
            </details>
        @endforeach
    </div>
    </div>
</section>
