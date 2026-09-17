@props([
    'titulo',
    'entradilla' => null,
    'ancho' => 'max-w-lg',
])

{{--
    El marco común de las pantallas de cuenta.

    Son siete y todas tienen la misma forma: un título, un párrafo corto y una
    tarjeta estrecha con un formulario. Repetirlo siete veces es siete sitios
    donde el espaciado se desvía. Aquí no hay ni una clase nueva: todo sale del
    sistema que ya usa el resto del micrositio.
--}}
{{--
    La barra de la revista también aquí.

    Estas pantallas no llevan la cabecera grande del micrositio —un autor que
    viene a escribir su contraseña no necesita el ISSN ni la periodicidad
    delante—, pero sin ella se perdía además la barra de secciones, que es la
    navegación de la revista: quien entraba a «Entrar» se quedaba sin forma de
    volver a Archivos, Normas o Avisos salvo con el botón de atrás.
--}}
@include('revista.partials.nav')

<section class="mx-auto {{ $ancho }} px-6 py-16 md:py-20">
    <div class="reveal">
        <h1 class="text-3xl leading-tight md:text-4xl">{{ $titulo }}</h1>
        @if ($entradilla)
            <p class="mt-4 leading-relaxed text-stone-600">{{ $entradilla }}</p>
        @endif
    </div>

    <div class="reveal mt-8" data-reveal-delay="0.05">
        {{ $slot }}
    </div>

    @isset($pie)
        <div class="reveal mt-8 border-t border-stone-200 pt-6 text-sm leading-relaxed text-stone-600" data-reveal-delay="0.1">
            {{ $pie }}
        </div>
    @endisset
</section>
