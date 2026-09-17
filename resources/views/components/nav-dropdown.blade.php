@props(['label', 'items' => []])

@php
    $actual = url()->current();
    // El grupo se marca cuando la página que se está leyendo es una de las suyas.
    $active = collect($items)->contains(fn (array $item): bool => $actual === $item[1]);

    // Un desplegable de diez entradas en una sola columna obliga a recorrer media
    // pantalla de arriba abajo. A partir de siete se parte en dos columnas, que
    // se leen de un vistazo y dejan el panel a la altura de los demás.
    $dosColumnas = count($items) > 6;
@endphp

{{-- Dropdown accesible: abre por hover (ratón) y por el botón (clic, toque, Enter
     o Espacio); cierra con Escape devolviendo el foco al disparador.

     Abrir también con @focusin lo dejaba inservible al tocarlo: en un dispositivo
     táctil el toque enfoca el botón —lo abre— y el clic del mismo gesto lo vuelve
     a cerrar. Con ratón no se notaba porque @mouseenter ya lo había abierto antes.
     El cierre por foco se conserva, pero solo cuando el foco sale del bloque. --}}
<div x-data="{ open: false }"
     @mouseenter="open = true" @mouseleave="open = false"
     @keydown.escape.stop="open = false; $refs.trigger.focus()"
     @focusout="if (! $el.contains($event.relatedTarget)) open = false"
     class="relative">
    <button x-ref="trigger" type="button" @click="open = !open"
            aria-haspopup="true" :aria-expanded="open"
            @if ($active) aria-current="true" @endif
            @class(['grupo-nav', 'esta-activo' => $active])>
        {{ $label }}
        <svg class="h-3.5 w-3.5 transition" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
    </button>

    <div x-show="open" x-cloak
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-1"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-1"
         @class(['absolute left-0 top-full z-50 pt-2', 'min-w-56' => ! $dosColumnas, 'min-w-[30rem]' => $dosColumnas])>
        <div role="menu" aria-label="{{ $label }}"
             @if ($dosColumnas) style="grid-template-rows: repeat({{ (int) ceil(count($items) / 2) }}, auto)" @endif
             @class([
                 'overflow-hidden rounded-[1.25rem] border border-stone-200 bg-white py-2 shadow-card-lg',
                 // «grid-flow-col» con filas fijas, no «grid-cols-2»: con el flujo
                 // por filas la lista se leía en zigzag —Presentación, Resumen /
                 // Misión, Objetivos— y se perdía el orden. Así la primera mitad
                 // baja por la columna izquierda y la segunda por la derecha.
                 'grid grid-flow-col gap-x-2' => $dosColumnas,
             ])>
            @foreach ($items as [$texto, $url])
                <a href="{{ $url }}" wire:navigate.hover role="menuitem" @click="open = false"
                   @if ($actual === $url) aria-current="page" @endif
                   @class(['opcion-menu', 'esta-activo' => $actual === $url])>
                    {{ $texto }}
                </a>
            @endforeach
        </div>
    </div>
</div>
