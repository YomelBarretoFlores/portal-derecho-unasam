@php
    /**
     * El pie reproduce la MISMA arquitectura que el menú («La Facultad», «El
     * Programa», «Actualidad», «Transparencia»); antes usaba una agrupación
     * distinta —Formación / Publicaciones / Institucional— que obligaba al
     * lector a aprenderse dos mapas del mismo sitio.
     *
     * Y aquí sí caben todas: el mapa se genera desde App\Support\Navegacion, de
     * modo que una página nueva aparece en el pie el mismo día que entra en el
     * menú, sin que nadie tenga que acordarse de añadirla en dos ficheros.
     * Antes era una lista escrita a mano con «las principales de cada grupo», y
     * cada vez que el menú cambiaba había que revisarla a ojo.
     *
     * La revista no está en ningún grupo —es una publicación con su propia
     * barra—, así que se añade explícitamente al final.
     */
    $mapa = \App\Support\Navegacion::enlaces();
    $mapa['Publicación'] = [
        ['Revista Derecho y Cultura', route('revista')],
        ['Buscar en el portal', route('buscar')],
    ];
@endphp

<footer class="bg-navy-900 text-white">
    <div class="mx-auto max-w-7xl px-6 pb-7 pt-12">
        <div class="grid gap-x-10 gap-y-10 sm:grid-cols-2 lg:grid-cols-7">

            {{-- Marca + contacto + CTA --}}
            <div class="sm:col-span-2 lg:col-span-2">
                {{-- Sin <picture>: el <source> anunciaba webp y el <img> servía el
                     mismo webp, así que no había respaldo alguno, solo una etiqueta
                     de más. El PNG que hacía de respaldo dejó de referenciarse hace
                     tiempo y se retira del repositorio (pesaba 1 MB). --}}
                <img src="{{ asset('img/logo-derecho.webp') }}" alt="FDCCPP" loading="lazy" decoding="async" class="h-12 w-auto">
                {{-- h2 y no h3: el pie es una sección hermana del contenido, no
                     una subsección suya. Con h3 dejaba un salto de h1 a h3 en toda
                     página cuyo contenido no llegara a poner ningún h2 —las
                     pantallas de cuenta, por ejemplo—, y quien navega con lector
                     de pantalla pierde la estructura. Bajarlo no crea saltos
                     nuevos en ninguna página: volver a un nivel anterior sí es
                     válido. El tamaño lo dan las clases, no la etiqueta. --}}
                <h2 class="mt-5 text-lg font-semibold text-white">{{ $ajustes['footer_marca'] }}</h2>
                <p class="mt-2 max-w-xs text-sm leading-relaxed text-white/55">
                    {{ $ajustes['footer_descripcion'] }}
                </p>
                <address class="mt-4 grid gap-2 text-sm not-italic text-white/55 sm:grid-cols-2 lg:grid-cols-1">
                    <p class="flex items-start gap-2.5">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-white/40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-5.5-7-11a7 7 0 1 1 14 0c0 5.5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        {{ $ajustes['contacto_direccion'] }}
                    </p>
                    @if (! empty($ajustes['contacto_telefono']))
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $ajustes['contacto_telefono']) }}" class="flex items-center gap-2.5 transition hover:text-white">
                            <svg class="h-4 w-4 shrink-0 text-white/40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 5.5A2.5 2.5 0 0 1 5.5 3h2L9 7l-2 1.5a12 12 0 0 0 6.5 6.5L15 13l4 1.5v2a2.5 2.5 0 0 1-2.5 2.5A14 14 0 0 1 3 5.5z"/></svg>
                            {{ $ajustes['contacto_telefono'] }}
                        </a>
                    @endif
                    @if (! empty($ajustes['contacto_email']))
                        <a href="mailto:{{ $ajustes['contacto_email'] }}" class="flex items-center gap-2.5 transition hover:text-white">
                            <svg class="h-4 w-4 shrink-0 text-white/40" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            {{ $ajustes['contacto_email'] }}
                        </a>
                    @endif
                </address>
                <a href="{{ $ajustes['footer_cta_url'] }}" target="_blank" rel="noopener"
                   class="mt-5 inline-flex items-center gap-2 border border-white/20 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-white hover:text-navy-900">
                    {{ $ajustes['footer_cta_texto'] }}
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg>
                </a>
            </div>

            {{-- Mapa de sitio --}}
            @foreach ($mapa as $titulo => $enlaces)
                <nav aria-label="{{ $titulo }}">
                    <div class="accent-line mb-3"></div>
                    <h3 class="text-xs font-semibold uppercase tracking-[0.14em] text-white/60">{{ $titulo }}</h3>
                    <ul class="mt-4 space-y-2.5 text-sm text-white/60">
                        @foreach ($enlaces as [$texto, $url])
                            <li><a href="{{ $url }}" wire:navigate.hover class="transition hover:text-white">{{ $texto }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>

        <div class="mt-10 flex flex-col justify-between gap-2 border-t border-white/10 pt-5 text-xs text-white/60 sm:flex-row sm:items-center">
            <p>© {{ date('Y') }} UNASAM — {{ $ajustes['footer_marca'] }}.</p>
            <p class="tracking-wide text-white/60">{{ $ajustes['lema'] }}</p>
        </div>
    </div>
</footer>
