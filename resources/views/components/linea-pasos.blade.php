@props([
    // Nombres de los pasos, en orden.
    'pasos',
    // Nombre del paso en curso, o null para dibujar el recorrido sin marcar
    // ninguno (que es el caso del mapa del flujo editorial: allí es un mapa).
    'actual' => null,
    // Cuando la línea sirve de índice de un formulario por pasos, cada nombre
    // es un botón que devuelve a ese paso. Quién puede pulsarse y quién no lo
    // decide el JavaScript, que es el único que sabe por dónde va el autor.
    'navegable' => false,
])

@php
    $lista = collect($pasos)->values();

    // search() devuelve false —no null— cuando no encuentra, y false pasaría
    // por 0 en la comparación de más abajo, marcando el primer paso como el
    // actual. Un estado que no case con ninguna fase debe dejar la línea sin
    // marcar, no señalar «Recepción».
    $indiceActual = $actual === null ? null : $lista->search($actual);
    $indiceActual = $indiceActual === false ? null : $indiceActual;
@endphp

<ol {{ $attributes->class('linea-pasos stagger-children') }}>
    @foreach ($lista as $i => $paso)
        <li @class([
                'paso reveal',
                'esta-hecho' => $indiceActual !== null && $i < $indiceActual,
                'es-actual' => $i === $indiceActual,
            ])
            @if ($i === $indiceActual) aria-current="step" @endif>
            {{-- El lector de pantalla no anuncia la numeración de un <ol> de
                 forma fiable, así que el orden se dice con palabras y la cifra
                 dibujada se oculta para no leerlo dos veces. --}}
            <span class="sr-only">Paso {{ $i + 1 }} de {{ $lista->count() }}:</span>
            <span class="paso-num" aria-hidden="true">{{ $i + 1 }}</span>
            <span>
                @if ($navegable)
                    {{-- El botón vive en la columna del texto para no romper la
                         rejilla, pero su área de pulsación cubre la fila entera
                         (ver «.paso-enlace::after»): así el número también vale
                         como diana, que es donde la gente pulsa. --}}
                    {{-- Nace desactivado, y lo habilita el guion.

                         Sin JavaScript estos botones seguían siendo pulsables y
                         enfocables con el tabulador, y no hacían absolutamente
                         nada: un control que parece un control y no lo es.
                         Naciendo desactivados, sin guion se ven y se leen como
                         lo que son —el índice de los pasos— y con guion
                         pintar() los enciende en cuanto arranca. --}}
                    <button type="button" class="paso-nombre paso-enlace" data-ir-al-paso="{{ $i }}" disabled>{{ $paso }}</button>
                @else
                    <span class="paso-nombre">{{ $paso }}</span>
                @endif
                @if ($i === $indiceActual)
                    <span class="paso-nota">Aquí está tu manuscrito ahora.</span>
                @endif
            </span>
        </li>
    @endforeach
</ol>
