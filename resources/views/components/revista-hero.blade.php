@props(['title', 'subtitle' => null, 'revista' => null])

@php
    /**
     * Cabecera propia de la revista.
     *
     * Antes las quince secciones usaban la misma «x-page-hero» que el resto del
     * sitio, con una variante de color. Servía, pero la publicación se
     * presentaba con el mismo mueble que una página de trámites: el logo que el
     * equipo sube en el panel no aparecía por ninguna parte y las credenciales
     * —arbitraje, periodicidad, norma de citación— quedaban enterradas en una
     * banda a media página, cuando son lo primero que mira un evaluador de
     * indexación.
     *
     * Todo lo que se pinta aquí sale del panel. Si no hay logo, no se inventa
     * uno; si no hay ISSN, no se escribe «en trámite».
     */
        /* Se resuelve en cada pintado, sin once(): once() memoriza para toda la
       vida del proceso, no para la petición. En producción cada petición es un
       proceso nuevo y no se nota, pero en la suite —y en cualquier servidor
       persistente— la cabecera acababa enseñando la ficha de una petición
       anterior. Es una consulta, y esta cabecera se pinta una vez por página. */
    $revista ??= app(\App\Services\RevistaService::class)->revistaPublica();

    /*
     * En la portada de la revista el rastro se mordía la cola: «Revista»
     * llevaba a esta misma página y el tercer eslabón repetía el título. Allí
     * son dos eslabones, y el segundo es donde ya estás.
     */
    $enLaPortada = request()->routeIs('revista');

    $migas = $enLaPortada
        ? [['Inicio', route('home')], [$title, url()->current()]]
        : [['Inicio', route('home')], ['Revista', route('revista')], [$title, url()->current()]];

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($migas)->values()
            ->map(fn (array $miga, int $i): array => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $miga[0], 'item' => $miga[1],
            ])->all(),
    ];

    // Tres credenciales como mucho: la banda completa ya vive en la portada de
    // la revista, y una cabecera con seis datos deja de ser una cabecera.
    $credenciales = collect([
        // Por orden de lo que busca un evaluador de indexación, y de paso de
        // más corto a más largo: la periodicidad de esta revista es una frase
        // entera y como primera ficha desequilibraba la cabecera.
        ['ISSN', $revista?->issn],
        ['Arbitraje', $revista?->sistema_arbitraje],
        ['Citación', $revista?->norma_citacion],
        ['Periodicidad', $revista?->periodicidad],
    ])->filter(fn (array $par): bool => filled($par[1]))->take(3);

    $logo = $revista?->_logo_miniatura_url ?: asset(\App\Models\Revista::LOGO_MINIATURA_PUBLIC_PATH);
@endphp

@push('schema')
    <script type="application/ld+json">
        {!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

{{-- El filete de oro va arriba, separando la publicación del menú del sitio:
     es el aviso de que se ha entrado en otra casa. Antes lo llevaba la barra de
     secciones, que ahora va por debajo de esta cabecera. --}}
<section class="banda-revista relative overflow-hidden">
    <div class="absolute inset-x-0 top-0 h-0.5 bg-gold-500" aria-hidden="true"></div>

    {{-- Monograma al fondo y greca del logo cerrando la banda. La greca es el
         hombro escalonado de la «C» de «Cultura»; la columna jónica del logo es
         el Derecho. Las dos mitades del nombre. --}}
    <div class="absolute right-4 top-1/2 hidden -translate-y-1/2 font-display text-[13rem] font-bold leading-none text-white/[0.05] lg:block" aria-hidden="true">DC</div>
    <div class="aurora -bottom-32 left-[-8rem] h-[26rem] w-[26rem]" style="background: rgba(220,193,121,0.14)" aria-hidden="true"></div>
    <div class="greca greca-clara absolute inset-x-0 bottom-0" aria-hidden="true"></div>

    <div class="relative mx-auto max-w-7xl px-6 pb-14 pt-10 md:pb-16 md:pt-12">
        <nav class="flex items-center gap-2 text-sm">
            @foreach ($migas as $i => [$etiqueta, $destino])
                @if (! $loop->first)
                    <span class="text-white/25" aria-hidden="true">/</span>
                @endif
                @if ($loop->last)
                    <span class="truncate text-white/80">{{ $etiqueta }}</span>
                @else
                    <a href="{{ $destino }}" wire:navigate.hover class="text-white/55 transition hover:text-white">{{ $etiqueta }}</a>
                @endif
            @endforeach
        </nav>

        <div class="mt-8 flex flex-col gap-7 md:flex-row md:items-end md:justify-between md:gap-10">
            <div class="min-w-0">
                {{-- El logo y el nombre son el masthead: llevan a la portada de
                     la publicación. Es la convención de OJS, y es lo que hace
                     innecesaria una entrada «Presentación» en la tira. --}}
                @if ($enLaPortada)
                    {{-- En la propia portada la pastilla sobra: dice el nombre
                         que el título repite justo debajo, y el enlace lleva a
                         donde ya estás. Queda el logo. --}}
                    <img src="{{ $logo }}" alt="Logo de {{ $revista?->nombre_corto ?: 'Derecho y Cultura' }}"
                         width="56" height="56" loading="eager" decoding="async"
                         class="reveal h-14 w-14 shrink-0 rounded-[0.9rem] bg-white/95 p-1.5 shadow-card">
                @else
                    <a href="{{ route('revista') }}" wire:navigate.hover
                       class="reveal group inline-flex items-center gap-4"
                       aria-label="Portada de {{ $revista?->nombre_corto ?: 'Derecho y Cultura' }}">
                        <img src="{{ $logo }}" alt="Logo de {{ $revista?->nombre_corto ?: 'Derecho y Cultura' }}"
                             width="56" height="56" loading="eager" decoding="async"
                             class="h-14 w-14 shrink-0 rounded-[0.9rem] bg-white/95 p-1.5 shadow-card transition group-hover:scale-105">
                        <span class="chip chip-claro transition group-hover:border-white/50">{{ $revista?->nombre_corto ?: 'Derecho y Cultura' }}</span>
                    </a>
                @endif

                <h1 class="reveal hero-title mt-6 max-w-3xl text-4xl text-white md:text-6xl" data-reveal-delay="0.06">{{ $title }}</h1>

                <span class="reveal mt-6 block w-20" data-reveal-delay="0.12" aria-hidden="true"><span class="subrayado-vivo"></span></span>

                @if ($subtitle)
                    <p class="reveal mt-6 max-w-2xl text-lg leading-relaxed text-white/75" data-reveal-delay="0.18">{{ $subtitle }}</p>
                @endif
            </div>

            @if ($credenciales->isNotEmpty())
                {{-- Las credenciales en la propia cabecera, no a media página:
                     para un evaluador de indexación son lo primero que busca, y
                     para el resto son la prueba de que hay proceso editorial. --}}
                <dl class="reveal grid shrink-0 gap-3 sm:grid-cols-3 md:w-[22rem] md:grid-cols-1" data-reveal-delay="0.24">
                    @foreach ($credenciales as [$etiqueta, $valor])
                        <div class="rounded-[1rem] border border-white/15 bg-white/10 px-4 py-3 backdrop-blur-sm">
                            <dt class="text-[10px] font-semibold uppercase tracking-[0.16em] text-gold-300">{{ $etiqueta }}</dt>
                            <dd class="mt-1 text-sm leading-snug text-white/85">{{ \Illuminate\Support\Str::limit($valor, 72) }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
        </div>
    </div>
</section>

{{-- La barra de secciones va DEBAJO de la cabecera, no encima: primero se dice
     en qué publicación se está y luego se ofrece por dónde moverse. Y es
     pegajosa, así que al bajar queda enganchada bajo el menú del sitio, los dos
     juntos. --}}
@include('revista.partials.nav')
