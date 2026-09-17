@php
    /**
     * Barra de secciones de la revista.
     *
     * Tenía siete entradas de primer nivel y ocho más dentro de «Acerca de».
     * Llalliq —la otra revista de la UNASAM, en OJS— tiene tres y seis. No es
     * que a nosotros nos sobre contenido: es que estaban todas al mismo nivel,
     * y cuatro de ellas contestaban la misma pregunta («¿cómo publico aquí?»).
     *
     * Ahora son tres preguntas y cada grupo contesta una:
     *
     *   qué se publica ahora   Actual · Archivos · Avisos
     *   cómo publico           Envíos
     *   quién es esta revista  Acerca de
     *
     * NO se ha perdido ningún destino: siguen siendo las mismas quince páginas,
     * repartidas en cinco entradas visibles en vez de ocho. «Políticas
     * editoriales» y los dos comités bajan de nivel, no desaparecen.
     * LaBarraDeLaRevistaNoPierdeSeccionesTest lo comprueba ruta por ruta.
     */
    $sueltos = [
        ['revista.actual', 'Actual'],
        ['revista.archivos', 'Archivos'],
        ['revista.avisos', 'Avisos'],
    ];

    $grupos = [
        'Envíos' => [
            ['revista.normas', 'Normas para autores'],
            ['revista.formatos', 'Formatos y plantillas'],
            ['revista.envios', 'Enviar un artículo'],
            ['revista.envios.consulta', 'Consultar mi envío'],
        ],
        'Acerca de' => [
            ['revista.sobre', 'Sobre la revista'],
            // El índice de políticas vive aquí, no en «Envíos»: habla de cómo se
            // comporta la revista, no de cómo mandar un manuscrito. Y sus
            // dieciséis páginas cuelgan de él, no del menú.
            ['revista.politicas', 'Políticas editoriales'],
            ['revista.comite-editorial', 'Comité editorial'],
            ['revista.comite-cientifico', 'Comité científico'],
            ['revista.indexacion', 'Indexación'],
            ['revista.contacto', 'Contacto'],
            ['revista.privacidad', 'Declaración de privacidad'],
            ['revista.preservacion', 'Preservación digital'],
        ],
    ];

    /*
     * La cuenta entra en «Envíos», que es el racimo del «cómo publico», y
     * cambia de rótulo según haya sesión o no. Solo aparece si las cuentas
     * están disponibles: mientras el servidor no mande correos, ofrecer
     * «Entrar» llevaría a un 503.
     *
     * No es una sección de la revista sino un acceso, igual que las descargas
     * del panel: por eso LaBarraDeLaRevistaNoPierdeSeccionesTest deja fuera las
     * rutas «.autor.» y el recuento de cinco entradas de la barra no cambia.
     */
    if (app(\App\Services\CuentasDeAutorService::class)->available()) {
        $grupos['Envíos'][] = auth('autor')->check()
            ? ['revista.autor.mis-envios', 'Mis envíos']
            : ['revista.autor.acceso', 'Entrar o crear cuenta'];
    }

    $todos = collect($sueltos)->merge(collect($grupos)->flatten(1));

    /*
     * Rótulo de la sección en curso: en móvil el disparador tiene que decir
     * dónde está el lector, porque la lista completa va plegada.
     *
     * Las pantallas de cuenta necesitan su propio mapa. No están en la lista de
     * secciones —son accesos, no secciones— así que ninguna coincidía y la
     * barra decía «Presentación» en casi todas ellas: el lector estaba en
     * «Recuperar contraseña» y el menú le aseguraba que estaba en otra página.
     */
    $rotulosDeCuenta = [
        'revista.autor.acceso' => 'Entrar',
        'revista.autor.registro' => 'Crear cuenta',
        'revista.autor.registro.hecho' => 'Confirma tu correo',
        'revista.autor.reenviar' => 'Reenviar confirmación',
        'revista.autor.recuperar' => 'Recuperar contraseña',
        'revista.autor.restablecer' => 'Contraseña nueva',
        'revista.autor.perfil' => 'Mi perfil',
        'revista.autor.mis-envios' => 'Mis envíos',
        'revista.autor.envio' => 'Mis envíos',
    ];

    $seccionActual = $todos->first(fn (array $i): bool => request()->routeIs($i[0]))[1]
        ?? collect($rotulosDeCuenta)->first(fn (string $rotulo, string $ruta): bool => request()->routeIs($ruta))
        ?? 'Presentación';
@endphp

{{-- Pegajosa y enganchada al menú del sitio: «--alto-barra» lo publica el
     JavaScript midiendo la cabecera de verdad, porque esa cabecera encoge al
     hacer scroll (de py-3 a py-1.5) y un valor fijo dejaría un hueco o un
     solape. El valor por defecto cubre el caso de que el script no llegue. --}}
<nav class="barra-secciones border-b border-granate-100 bg-granate-50/95" aria-label="Navegación de la revista">

    {{-- Móvil: lista plegable.

         Antes esto era la misma tira horizontal del escritorio con overflow-x-auto.
         A 380px solo cabían dos secciones y media: el resto quedaba fuera de la
         pantalla sin ningún indicio de que hubiera más, y el botón «Acerca de»,
         que guarda siete destinos, era inalcanzable sin arrastrar de lado. --}}
    <div x-data="{ abierto: false }" class="lg:hidden"
         @keydown.escape.stop="abierto = false; $refs.disparador.focus()">
        <button x-ref="disparador" type="button" @click="abierto = ! abierto"
                :aria-expanded="abierto" aria-controls="revista-secciones"
                class="flex w-full items-center justify-between gap-3 px-6 py-3 text-left text-sm font-medium text-granate-800">
            <span class="min-w-0">
                <span class="eyebrow block text-stone-600">Secciones de la revista</span>
                <span class="block truncate">{{ $seccionActual }}</span>
            </span>
            <x-ui-icon name="chevron-down" class="h-4 w-4 shrink-0 text-stone-600 transition" ::class="abierto && 'rotate-180'" />
        </button>

        <div id="revista-secciones" x-show="abierto" x-cloak
             class="space-y-0.5 border-t border-stone-200 bg-paper-deep px-6 py-3">
            @foreach ($sueltos as [$routeName, $label])
                <a href="{{ route($routeName) }}" wire:navigate.hover @click="abierto = false"
                   @if (request()->routeIs($routeName)) aria-current="page" @endif
                   @class(['enlace-movil', 'esta-activo' => request()->routeIs($routeName)])>{{ $label }}</a>
            @endforeach

            @foreach ($grupos as $titulo => $items)
                <p class="eyebrow mt-3 border-t border-stone-200 pt-3 text-stone-600">
                    {{ $titulo }}
                </p>
                @foreach ($items as [$routeName, $label])
                    <a href="{{ route($routeName) }}" wire:navigate.hover @click="abierto = false"
                       @if (request()->routeIs($routeName)) aria-current="page" @endif
                       @class(['opcion-movil', 'esta-activo' => request()->routeIs($routeName)])>{{ $label }}</a>
                @endforeach
            @endforeach
        </div>
    </div>

    {{-- Escritorio: la tira. --}}
    <div class="mx-auto hidden max-w-7xl items-center gap-1 px-6 py-3 text-sm lg:flex">
        @foreach ($sueltos as [$routeName, $label])
            <a href="{{ route($routeName) }}" wire:navigate.hover
               @if (request()->routeIs($routeName)) aria-current="page" @endif
               @class([
                   'shrink-0 rounded-full border px-4 py-2 font-medium transition-colors',
                   'border-granate-800 bg-granate-800 text-white' => request()->routeIs($routeName),
                   'border-transparent text-stone-600 hover:border-granate-200 hover:bg-white hover:text-granate-800' => ! request()->routeIs($routeName),
               ])>{{ $label }}</a>
        @endforeach

        @foreach ($grupos as $titulo => $items)
            @php $grupoActivo = collect($items)->contains(fn (array $i): bool => request()->routeIs($i[0])); @endphp

            {{-- Mismo desplegable que el del menú del sitio, y con el mismo trato:
                 se abre al acercar el ratón y también con el botón, para quien
                 navega con clic, toque o teclado.

                 Abrir además con @focusin lo dejaba inservible al tocarlo: en un
                 dispositivo táctil el toque enfoca el botón —lo abre— y el clic
                 del mismo gesto lo vuelve a cerrar. Con ratón no se notaba
                 porque @mouseenter ya lo había abierto antes. El cierre por foco
                 sí se conserva, pero solo cuando el foco sale del bloque. --}}
            <div x-data="{ open: false }"
                 @mouseenter="open = true" @mouseleave="open = false"
                 @keydown.escape.stop="open = false; $refs.trigger{{ $loop->index }}.focus()"
                 @click.outside="open = false"
                 @focusout="if (! $el.contains($event.relatedTarget)) open = false"
                 class="relative shrink-0">
                <button x-ref="trigger{{ $loop->index }}" type="button" @click="open = ! open"
                        aria-haspopup="true" :aria-expanded="open"
                        @if ($grupoActivo) aria-current="true" @endif
                        @class([
                            'flex items-center gap-1.5 rounded-full border px-4 py-2 font-medium transition-colors',
                            'border-granate-800 bg-granate-800 text-white' => $grupoActivo,
                            'border-transparent text-stone-600 hover:border-granate-200 hover:bg-white hover:text-granate-800' => ! $grupoActivo,
                        ])>
                    {{ $titulo }}
                    <x-ui-icon name="chevron-down" class="h-3.5 w-3.5 transition" ::class="open && 'rotate-180'" />
                </button>

                {{-- El hueco entre el botón y el panel va como relleno del
                     contenedor, no como margen: con margen es zona muerta, el
                     ratón la cruza, dispara @mouseleave y el menú se cierra en
                     la cara del que iba a pulsarlo. --}}
                <div x-show="open" x-cloak class="absolute left-0 top-full z-40 min-w-64 pt-1">
                    <div role="menu" aria-label="{{ $titulo }}" class="panel-menu overflow-hidden py-2">
                        @foreach ($items as [$routeName, $label])
                            <a href="{{ route($routeName) }}" wire:navigate.hover role="menuitem" @click="open = false"
                               @if (request()->routeIs($routeName)) aria-current="page" @endif
                               @class(['opcion-menu', 'esta-activo' => request()->routeIs($routeName)])>{{ $label }}</a>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</nav>
