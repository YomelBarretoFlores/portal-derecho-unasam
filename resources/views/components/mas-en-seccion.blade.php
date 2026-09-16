@props(['titulo' => null, 'descripcion' => null])

@php
    /**
     * «Sigue leyendo»: el resto de páginas del mismo grupo del menú.
     *
     * Varias páginas institucionales son cortas por naturaleza —Misión y
     * Visión son dos párrafos, y no hay más que decir— y terminaban en un
     * hueco blanco antes del pie. Esto lo llena sin inventar ni una palabra:
     * los destinos salen de App\Support\Navegacion, que es el mismo mapa que
     * alimenta el menú y el pie. Si mañana se añade o se quita una página del
     * menú, esta tira se actualiza sola.
     *
     * Solo se pinta si quedan al menos dos hermanas: con una sola, no es una
     * sección, es un enlace suelto disfrazado.
     */
    $rutaActual = request()->route()?->getName();
    $grupo = \App\Support\Navegacion::grupoDe($rutaActual);

    $hermanas = collect(\App\Support\Navegacion::grupos()[$grupo] ?? [])
        ->reject(fn (array $item): bool => $item[1] === $rutaActual)
        ->values();

    $tintes = ['baldosa-navy', 'baldosa-oro', 'baldosa-granate', 'baldosa-papel'];
@endphp

@if ($hermanas->count() >= 2)
    <section class="relative z-10 my-14 bg-paper-deep py-16 md:py-20">
        <x-divisor-ondulado posicion="superior" color="text-paper-deep" />
        <x-divisor-ondulado posicion="inferior" color="text-paper-deep" />

        <div class="mx-auto max-w-7xl px-6">
            <div class="reveal max-w-2xl">
                <p class="chip">{{ $grupo }}</p>
                <h2 class="mt-4 text-3xl md:text-4xl">{{ $titulo ?? 'Sigue explorando esta sección' }}</h2>
                <span class="mt-4 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>
                @if ($descripcion)
                    <p class="mt-5 leading-relaxed text-stone-600">{{ $descripcion }}</p>
                @endif
            </div>

            <div class="stagger-children mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                {{-- Los items del mapa llevan dos o tres posiciones —la tercera
                     son los parámetros de la ruta, y solo la tiene «Estadísticas»—,
                     así que no se pueden desestructurar de golpe sin avisos. --}}
                @foreach ($hermanas as $i => $item)
                    @php [$etiqueta, $ruta] = $item; $parametros = $item[2] ?? []; @endphp
                    <a href="{{ route($ruta, $parametros) }}" wire:navigate.hover
                       class="baldosa group flex items-center gap-4 p-6 transition-transform duration-300 hover:-translate-y-1 {{ $tintes[$i % count($tintes)] }}">
                        <span class="marco-icono border-white/70 bg-white/70" aria-hidden="true">
                            <x-acceso-icono :titulo="$etiqueta" :href="$ruta" />
                        </span>
                        <span class="min-w-0 flex-1 text-base font-semibold text-navy-900">{{ $etiqueta }}</span>
                        <span class="boton-circular h-9 w-9" aria-hidden="true">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif
