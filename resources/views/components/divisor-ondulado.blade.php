@props(['posicion' => 'superior', 'color' => 'text-paper-deep'])

{{-- División ondulada entre secciones.

     Las plantillas de referencia no cortan las secciones con una línea recta:
     las separan con una curva. Aquí la curva es MUY tendida a propósito —96 px
     de alto sobre 1440 de ancho, dos inflexiones suaves—, porque la onda
     marcada de las plantillas infantiles no encaja en una facultad de Derecho.
     Se nota que no es una raya, y no se nota que es una decoración.

     Cómo funciona: el SVG se pinta FUERA de la sección —por arriba con
     «bottom-full», por abajo con «top-full»— y se rellena con el color de la
     sección. El resultado es que el borde de la sección deja de ser recto.
     Por eso el color que se pasa es el de ESTA sección, no el de la vecina.

     La sección que lo use tiene que ser «relative» y NO llevar
     «overflow-hidden», o el divisor queda recortado justo donde debe asomar. --}}
<div aria-hidden="true"
     @class([
         'pointer-events-none absolute inset-x-0 z-0',
         'bottom-full' => $posicion === 'superior',
         'top-full' => $posicion === 'inferior',
     ])>
    <svg class="{{ $color }} block h-[clamp(2rem,5vw,4.5rem)] w-full {{ $posicion === 'inferior' ? '-scale-y-100' : '' }}"
         viewBox="0 0 1440 96" preserveAspectRatio="none" fill="currentColor" focusable="false">
        <path d="M0,56 C240,8 480,8 720,40 C960,72 1200,72 1440,24 L1440,96 L0,96 Z"/>
    </svg>
</div>
