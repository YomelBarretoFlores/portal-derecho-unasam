@props(['actual' => null])

@php
    /**
     * Cierre de las páginas de texto de la revista.
     *
     * Varias son muy cortas —indexación, preservación y privacidad no llegan a
     * doscientos caracteres— y terminaban en medio metro de vacío antes del pie:
     * el contenedor reserva la altura de la ventana y no había nada que la
     * ocupara. Redactar esos textos es trabajo del equipo editorial, pero una
     * página corta no tiene por qué parecer abandonada.
     *
     * Se ofrecen las tres secciones siguientes, saltando la que se está leyendo.
     */
    // Son los pasos siguientes de quien quiere publicar, no un índice de la
    // revista: el índice ya es la barra de secciones que hay arriba. De ahí se
    // cayeron «Comité editorial» —que es un directorio de personas, no un paso—
    // e «Indexación»: repetían la barra sin añadir nada.
    $siguientes = collect([
        ['revista.normas', 'Normas para autores', 'Requisitos de presentación y evaluación.'],
        ['revista.politicas', 'Políticas editoriales', 'Criterios de aceptación y proceso editorial.'],
        ['revista.formatos', 'Formatos y plantillas', 'Documentos editables para presentar un manuscrito.'],
        // La misma frase que se corrigió en la cabecera de Envíos, que aquí se
        // había quedado atrás: con las cuentas activadas, prometer «sin crear
        // una cuenta» es exactamente lo contrario de lo que ocurre.
        ['revista.envios', 'Envíos', app(\App\Services\CuentasDeAutorService::class)->available()
            ? 'Presentar un manuscrito con tu cuenta de autor.'
            : 'Presentar un manuscrito sin crear una cuenta.'],
    ])->reject(fn (array $s): bool => request()->routeIs($s[0]))->take(3);
@endphp

{{-- El cierre va sobre papel hondo y separado con una onda, no con una regla
     recta: es la misma costura que usan las secciones de la portada. --}}
<section class="relative bg-paper-deep py-16">
    <x-divisor-ondulado posicion="superior" color="text-paper" />

    <div class="mx-auto max-w-7xl px-6">
        <p class="eyebrow reveal">Continuar en la revista</p>
        <div class="stagger-children mt-7 grid gap-5 md:grid-cols-3">
            @foreach ($siguientes as [$ruta, $titulo, $descripcion])
                <a href="{{ route($ruta) }}" wire:navigate.hover
                   class="reveal tarjeta group flex flex-col p-7 transition hover:-translate-y-0.5">
                    <h2 class="font-display text-xl leading-snug text-navy-900">{{ $titulo }}</h2>
                    <p class="mt-2 grow text-sm leading-relaxed text-stone-600">{{ $descripcion }}</p>
                    <span class="link-arrow mt-5 inline-flex items-center gap-2 text-sm font-semibold"
                          style="color: var(--acento)">
                        Consultar
                        <span class="boton-circular" aria-hidden="true">
                            <x-ui-icon name="arrow-right" class="h-4 w-4" />
                        </span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
