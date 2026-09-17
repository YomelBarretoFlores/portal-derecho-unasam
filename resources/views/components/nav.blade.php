@php
    // La arquitectura vive en App\Support\Navegacion: menú, pie y migas de pan
    // beben de la misma fuente para que no puedan volver a contradecirse.
    $grupos = \App\Support\Navegacion::enlaces();
    $actual = url()->current();
@endphp

<header
    x-data="{ scrolled: false, mobile: false }"
    @scroll.window="scrolled = window.scrollY > 20"
    @keydown.escape.window="mobile = false"
    :class="scrolled ? 'bg-white/80 shadow-card backdrop-blur-md' : 'bg-white'"
    class="sticky top-0 z-50 border-b border-stone-200 transition-all duration-300"
>
    <nav class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-6 transition-all duration-300 sm:gap-6"
         :class="scrolled ? 'py-1.5' : 'py-3'">

        {{-- Branding --}}
        {{-- «shrink-0» en la marca hacía que a 320 px la cabecera fuera más ancha
             que la pantalla: el escudo, el nombre completo y el botón de menú no
             caben, y como la marca se negaba a encogerse, el botón se salía siete
             píxeles por la derecha. Desde sm vuelve a no encogerse. --}}
        <a href="{{ route('home') }}" wire:navigate.hover class="flex min-w-0 items-center gap-3 sm:shrink-0">
            <picture>
                <source srcset="{{ asset('img/escudo-unasam.webp') }}" type="image/webp">
                <img src="{{ asset('img/escudo-unasam.png') }}" alt="Escudo UNASAM" width="44" height="54" class="h-10 w-auto">
            </picture>
            <span class="min-w-0 text-sm font-semibold leading-tight text-navy-900">
                Derecho y Ciencias Políticas
                <span class="block font-sans text-xs font-normal text-navy-500">UNASAM · Huaraz</span>
            </span>
        </a>

        {{-- Menú de escritorio.

             El punto de corte es «xl» (1280 px) y no «lg» (1024). Medido: la
             barra completa —marca, seis entradas y los botones— ocupa 1179 px,
             así que a 1024 se salía 203 px por la derecha. Entre 1024 y 1279 se
             usa el menú plegable, que ya funciona bien y no obliga a recortar
             los nombres de los grupos hasta volverlos ilegibles. --}}
        <div class="hidden items-center gap-1 xl:flex">
            <x-nav-link :href="route('home')">Inicio</x-nav-link>

            @foreach ($grupos as $label => $items)
                <x-nav-dropdown :label="$label" :items="$items" />
            @endforeach

            {{-- La revista va suelta, no dentro de un grupo: tiene identidad
                 propia —su granate, su logo— y quince secciones con su propia
                 barra. Colgarla de «Actualidad» la reduciría a una novedad más. --}}
            <x-nav-link :href="route('revista')" :active="request()->routeIs('revista*')">Revista</x-nav-link>
        </div>

        {{-- Buscador + CTA + toggle móvil --}}
        <div class="flex items-center gap-3">
            {{-- Enlace, no panel plegable: funciona igual sin JavaScript y no
                 añade estado a una barra que ya gestiona tres desplegables. --}}
            <a href="{{ route('buscar') }}" wire:navigate.hover aria-label="Buscar en el portal"
               @if (request()->routeIs('buscar')) aria-current="page" @endif
               class="hidden p-2 text-navy-800 transition-colors hover:text-navy-950 xl:inline-flex">
                <x-ui-icon name="buscar" class="h-5 w-5" />
            </a>
            {{-- Fantasma, no relleno. Desde que el activo es una pastilla llena,
                 dos piezas llenas en la misma barra se leen como hermanas y
                 llenarse deja de significar «estás aquí». Además este enlace
                 lleva fuera del portal: no debe pesar más que las secciones
                 propias. --}}
            <a href="https://unasam.edu.pe" target="_blank" rel="noopener"
               class="btn btn-sm btn-ghost hidden sm:inline-flex">
                Portal UNASAM
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17 17 7M7 7h10v10"/></svg>
            </a>
            <button type="button" data-mobile-menu-toggle @click="mobile = !mobile" class="p-2 text-navy-900 xl:hidden"
                    :aria-expanded="mobile" aria-controls="mobile-menu"
                    :aria-label="mobile ? 'Cerrar menú' : 'Abrir menú'">
                <svg x-show="!mobile" class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg x-show="mobile" x-cloak class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6l12 12M6 18L18 6"/></svg>
            </button>
        </div>
    </nav>

    {{-- Menú móvil --}}
    <div id="mobile-menu" x-show="mobile" x-cloak @click.outside="mobile = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
        class="max-h-[calc(100dvh-5rem)] overflow-y-auto border-t border-stone-200 bg-paper-deep xl:hidden">
        <div class="space-y-1 px-6 py-5">
            <a href="{{ route('home') }}" wire:navigate.hover @click="mobile = false"
               @if ($actual === route('home')) aria-current="page" @endif
               @class(['enlace-movil', 'esta-activo' => $actual === route('home')])>Inicio</a>

            @foreach ($grupos as $label => $items)
                @php $grupoActivo = collect($items)->contains(fn (array $i): bool => $actual === $i[1]); @endphp
                {{-- El grupo de la página que se está leyendo llega ya abierto: si
                     no, al abrir el menú en móvil hay que adivinar en cuál de los
                     cuatro se está y desplegarlo a mano para comprobarlo. --}}
                <div x-data="{ open: {{ $grupoActivo ? 'true' : 'false' }} }" class="border-t border-stone-100 pt-1">
                    <button @click="open = !open" :aria-expanded="open"
                            @if ($grupoActivo) aria-current="true" @endif
                            @class(['grupo-movil flex items-center justify-between', 'esta-activo' => $grupoActivo])>
                        {{ $label }}
                        <svg class="h-4 w-4 transition" :class="open && 'rotate-180'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    <div x-show="open" x-cloak class="pl-3">
                        @foreach ($items as [$texto, $url])
                            <a href="{{ $url }}" wire:navigate.hover @click="mobile = false"
                               @if ($actual === $url) aria-current="page" @endif
                               @class(['opcion-movil', 'esta-activo' => $actual === $url])>{{ $texto }}</a>
                        @endforeach
                    </div>
                </div>
            @endforeach

            {{-- La raya separadora va en el envoltorio, no en el propio enlace:
                 ahora el activo es una pastilla llena y un borde superior sobre
                 ella la cortaría por la mitad. --}}
            <div class="border-t border-stone-100 pt-1">
                <a href="{{ route('revista') }}" wire:navigate.hover @click="mobile = false"
                   @if (request()->routeIs('revista*')) aria-current="page" @endif
                   @class(['enlace-movil', 'esta-activo' => request()->routeIs('revista*')])>Revista</a>
            </div>
            <div class="border-t border-stone-100 pt-1">
                <a href="{{ route('buscar') }}" wire:navigate.hover @click="mobile = false"
                   @if (request()->routeIs('buscar')) aria-current="page" @endif
                   @class(['enlace-movil flex items-center gap-2', 'esta-activo' => request()->routeIs('buscar')])>
                    <x-ui-icon name="buscar" class="h-4 w-4" /> Buscar
                </a>
            </div>

            <a href="https://unasam.edu.pe" target="_blank" rel="noopener" @click="mobile = false" class="btn btn-sm btn-ghost mt-3 w-full">Portal UNASAM <x-ui-icon name="external-link" class="h-3.5 w-3.5" /></a>
        </div>
    </div>

    {{-- Respaldo navegable en móvil cuando JavaScript está deshabilitado.

         No puede ir dentro de <noscript>: al navegar con wire:navigate, Livewire
         reconstruye el documento a partir del HTML recibido, y en ese análisis la
         bandera de scripting está apagada, así que el contenido de <noscript> pasa
         a ser DOM real. El <style> que ocultaba el botón se convertía en una hoja
         viva y el ícono de hamburguesa desaparecía en todas las páginas siguientes.

         En su lugar se marca el estado con la clase «js» en <html> (ver el layout)
         y se decide en CSS, que es inmune a cómo se analice el documento. --}}
    <nav data-sin-js aria-label="Navegación principal sin JavaScript"
         class="flex gap-5 overflow-x-auto border-t border-stone-200 bg-paper-deep px-6 py-3 text-sm font-medium text-navy-900 xl:hidden">
        <a href="{{ route('home') }}">Inicio</a>
        <a href="{{ route('historia') }}">La Facultad</a>
        <a href="{{ route('presentacion') }}">El Programa</a>
        <a href="{{ route('plan-2023') }}">Plan de estudios</a>
        <a href="{{ route('docentes') }}">Docentes</a>
        <a href="{{ route('revista') }}">Revista</a>
        <a href="{{ route('blog') }}">Blog</a>
        <a href="{{ route('comunicados') }}">Comunicados</a>
        <a href="{{ route('documentos') }}">Documentos</a>
        <a href="{{ route('buscar') }}">Buscar</a>
    </nav>
</header>
