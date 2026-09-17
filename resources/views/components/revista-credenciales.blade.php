@props(['revista', 'claro' => false])

@php
    /**
     * Credenciales académicas de la revista.
     *
     * Es la idea aprovechable de la referencia PUCP —su portada dedica una banda
     * entera a rankings e indizaciones—, pero ejecutada como la propia Derecho
     * PUCP lo hace en su sitio de revista: datos verificables separados por
     * reglas finas, no medallones con volumen. Para un evaluador de indexación
     * esto es lo primero que busca; para el resto, es la prueba de que la
     * revista tiene proceso editorial de verdad.
     *
     * Solo se muestran los campos con contenido: un ISSN vacío no se rellena
     * con «en trámite» ni con un guion. La revista es nueva y aún no lo tiene.
     */
    $credenciales = collect([
        ['ISSN', $revista->issn ?? null],
        ['Arbitraje', $revista->sistema_arbitraje ?? null],
        ['Norma de citación', $revista->norma_citacion ?? null],
        ['Periodicidad', $revista->periodicidad ?? null],
        ['Modalidad', $revista->modalidad ?? null],
        ['Idiomas', is_array($revista->idiomas ?? null)
            ? collect($revista->idiomas)->map(fn (string $i): string => ['es' => 'Español', 'en' => 'Inglés', 'pt' => 'Portugués'][$i] ?? strtoupper($i))->implode(' · ')
            : ($revista->idiomas ?? null)],
    ])->filter(fn (array $par): bool => filled($par[1]));
@endphp

@if ($credenciales->count() >= 3)
    {{-- «claro» es para cuando la ficha se pinta sobre un bloque de color: allí
         el antetítulo granate y las reglas grises no se ven, y las celdas se
         separan con hueco real en vez de con hairlines de 1px. --}}
    <div {{ $attributes->class(['reveal mt-12 pt-8', 'border-t border-stone-200' => ! $claro, 'border-t border-white/20' => $claro]) }}>
        <p @class(['eyebrow', 'text-white' => $claro])>Credenciales académicas</p>
        {{-- Antes la rama clara dibujaba sus reglas con «gap-px» sobre un fondo
             gris, lo que además obligaba a rellenar las celdas sobrantes de la
             última fila para que no asomara ese gris. Ahora las dos ramas son
             baldosas con hueco real: el relleno deja de hacer falta. --}}
        <dl class="stagger-children mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($credenciales as [$etiqueta, $valor])
                <div @class([
                    'reveal rounded-[1.25rem] p-5',
                    'border border-stone-200 bg-white shadow-card' => ! $claro,
                    'border border-white/15 bg-white/10 backdrop-blur-sm' => $claro,
                ])>
                    <dt @class(['eyebrow', 'text-gold-300' => $claro])>{{ $etiqueta }}</dt>
                    <dd @class(['mt-2 text-sm leading-relaxed', 'text-stone-600' => ! $claro, 'text-white/85' => $claro])>{{ $valor }}</dd>
                </div>
            @endforeach

        </dl>
    </div>
@endif
