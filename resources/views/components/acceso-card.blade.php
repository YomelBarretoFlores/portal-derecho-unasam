@props(['titulo', 'descripcion', 'href', 'orden' => null])

{{-- Acceso directo.

     Era una celda de una rejilla de hairlines que al pasar por encima se
     volvía navy entera. Funcionaba, pero se leía como una tabla: nada
     distinguía un acceso de otro hasta leer su título, y el encargo del
     cliente fue justamente que el sitio «no es intuitivo».

     Ahora cada acceso es una tarjeta con su número, un marco de icono que se
     rellena de acento al pasar por encima y la barra superior de «.tarjeta».
     La geometría sigue recta, que es lo que el cliente sí quería conservar. --}}
<a href="{{ $href }}" wire:navigate.hover
   class="tarjeta foco-luz group flex min-h-48 flex-col p-6 md:p-7" data-foco>

    <div class="flex items-start justify-between gap-5">
        <span class="marco-icono" aria-hidden="true">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                <path d="M4 5h11a2 2 0 0 1 2 2v12H6a2 2 0 0 1-2-2V5Z"/>
                <path d="M8 9h5M8 13h5"/>
            </svg>
        </span>
        @if ($orden)
            <span class="cifra-fondo text-3xl" aria-hidden="true">{{ str_pad((string) $orden, 2, '0', STR_PAD_LEFT) }}</span>
        @endif
    </div>

    <h3 class="mt-6 text-lg font-semibold leading-snug text-navy-900">{{ $titulo }}</h3>
    <p class="mt-2 grow text-sm leading-relaxed text-stone-500">{{ $descripcion }}</p>

    <span class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold" style="color: var(--acento-suave)">
        Consultar
        <svg class="flecha-avanza h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
    </span>
</a>
