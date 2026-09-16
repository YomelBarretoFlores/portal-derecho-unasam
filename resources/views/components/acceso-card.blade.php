@props(['titulo', 'descripcion', 'href', 'orden' => null, 'tinte' => 'papel'])

{{-- Acceso directo, en el lenguaje de las plantillas de Framer: baldosa de
     color con las esquinas muy curvas, número grande de fondo y un botón
     circular con la flecha que gira al pasar por encima.

     Los cuatro tintes salen de la propia paleta —navy, granate, oro y papel—.
     La referencia que pidió el cliente es la FORMA de esas plantillas, no su
     gama: una guardería puede permitirse verde menta y rosa; una facultad de
     Derecho, no. --}}
<a href="{{ $href }}" wire:navigate.hover
   @class([
       'baldosa group flex min-h-52 flex-col p-7 transition-transform duration-300 hover:-translate-y-1',
       'baldosa-navy' => $tinte === 'navy',
       'baldosa-granate' => $tinte === 'granate',
       'baldosa-oro' => $tinte === 'oro',
       'baldosa-papel' => $tinte === 'papel',
   ])>

    @if ($orden)
        {{-- Dentro del recuadro, no a caballo del borde: la baldosa recorta
             y el número salía partido por la mitad. --}}
        <span class="cifra-fondo absolute right-5 top-3 text-[4.5rem] leading-[0.8]" aria-hidden="true">{{ str_pad((string) $orden, 2, '0', STR_PAD_LEFT) }}</span>
    @endif

    {{-- Cada acceso lleva el icono de su destino, no el mismo dibujo cuatro
         veces: con un solo icono repetido las tarjetas eran indistinguibles de
         un vistazo, que es lo contrario de lo que hace un acceso directo. --}}
    <span class="marco-icono relative border-white/70 bg-white/70" aria-hidden="true">
        <x-acceso-icono :titulo="$titulo" :href="$href" />
    </span>

    <h3 class="relative mt-6 text-lg font-semibold leading-snug text-navy-900">{{ $titulo }}</h3>
    <p class="relative mt-2 grow text-sm leading-relaxed text-stone-600">{{ $descripcion }}</p>

    <span class="relative mt-6 flex items-center justify-between gap-3">
        <span class="text-sm font-semibold" style="color: var(--acento-suave)">Consultar</span>
        <span class="boton-circular" aria-hidden="true">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </span>
    </span>
</a>
