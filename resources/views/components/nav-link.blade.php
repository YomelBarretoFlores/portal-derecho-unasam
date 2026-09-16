@props(['href', 'active' => null])

@php
    // «active» permite forzar el estado cuando la sección tiene más de una ruta:
    // la revista son quince páginas, y comparando solo la URL exacta el enlace
    // se apagaba en cuanto se entraba en «Sobre la revista» o en un artículo.
    $activo = $active ?? (url()->current() === $href);
@endphp

{{-- Todo el estado —color, peso, filete— vive en .enlace-nav (app.css). Aquí no
     se ponen utilidades de color: en Tailwind v4 la capa «utilities» se emite
     después de «components», así que un hover:bg-… suelto ganaría por orden de
     cascada y volvería a dejar el activo en gris. --}}
<a href="{{ $href }}" wire:navigate.hover
   @if ($activo) aria-current="page" @endif
   {{ $attributes->class(['enlace-nav', 'esta-activo' => $activo]) }}>
    {{ $slot }}
</a>
