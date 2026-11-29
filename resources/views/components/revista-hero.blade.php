@props(['title', 'subtitle' => null, 'revista' => null])

@php
    /**
     * Journal header: the masthead banner on every page, then (on inner pages)
     * a title band with the trail and the page name.
     *
     * The banner replaced the logo tile and the three credential cards: the
     * journal's direction sent it with that information drawn in and asked for
     * it as is, following Llalliq.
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

    $nombreCorto = $revista?->nombre_corto ?: 'Derecho y Cultura';

    /*
     * The masthead banner carries the logo, the accreditation, the peer review
     * and the frequency drawn into the image (the journal's direction sent it
     * as final). The alt text says the same, in the order they asked for.
     */
    $bannerAlt = 'Derecho y Cultura, Revista científica de Derecho y Antropología Jurídica. '
        .'Revista acreditada por el Fondo Editorial de la UNASAM. '
        .'Arbitraje: revisión por pares doble ciego. '
        .'Periodicidad: semestral.';

    // The journal's own subtitle is already drawn in the banner: printing it
    // again under the page title only repeats it.
    $subtitleVisible = filled($subtitle) && ! in_array(
        mb_strtolower(trim((string) $subtitle)),
        [mb_strtolower(trim((string) ($revista?->subtitulo ?? ''))), 'revista científica de derecho y antropología jurídica'],
        true,
    );
@endphp

@push('schema')
    <script type="application/ld+json">
        {!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

{{-- Masthead: the banner the journal's direction sent ("ESE FONDO"), on every
     page, the way Llalliq shows its own. Its edges are navy, so the band
     around it is navy too and wide screens do not show a seam. On inner pages
     it links back to the journal home, which is the OJS convention. --}}
<div class="cabecera-revista bg-navy-950">
    <div class="mx-auto max-w-[1600px]">
        @if ($enLaPortada)
            <img src="{{ asset(\App\Models\Revista::BANNER_PUBLIC_PATH) }}" alt="{{ $bannerAlt }}"
                 width="1600" height="552" loading="eager" fetchpriority="high" decoding="async"
                 class="block h-auto w-full">
        @else
            <a href="{{ route('revista') }}" wire:navigate.hover class="block" aria-label="Portada de {{ $nombreCorto }}">
                <img src="{{ asset(\App\Models\Revista::BANNER_PUBLIC_PATH) }}" alt="{{ $bannerAlt }}"
                     width="1600" height="552" loading="eager" fetchpriority="high" decoding="async"
                     class="block h-auto w-full">
            </a>
        @endif
    </div>
</div>

{{-- La barra de secciones va DEBAJO de la cabecera, no encima: primero se dice
     en qué publicación se está y luego se ofrece por dónde moverse. Y es
     pegajosa, así que al bajar queda enganchada bajo el menú del sitio, los dos
     juntos. --}}
@include('revista.partials.nav')

@if ($enLaPortada)
    {{-- The banner already says the name: the home page keeps its heading for
         screen readers and search engines only. --}}
    <h1 class="sr-only">{{ $title }}</h1>
@else
    {{-- Inner pages: a plain title under the bar, as Llalliq does (banner,
         bar, title, content). The granate illustrated band that sat here
         stacked a second heavy header under the banner. A subtitle that only
         repeats the journal's own (already drawn in the banner) is skipped. --}}
    <section class="titulo-revista border-b border-stone-200 bg-white">
        <div class="mx-auto max-w-7xl px-6 pb-10 pt-8 md:pb-12 md:pt-10">
            <nav class="flex items-center gap-2 text-sm" aria-label="Ruta de navegación">
                @foreach ($migas as $i => [$etiqueta, $destino])
                    @if (! $loop->first)
                        <span class="text-stone-300" aria-hidden="true">/</span>
                    @endif
                    @if ($loop->last)
                        <span class="truncate text-stone-700">{{ $etiqueta }}</span>
                    @else
                        <a href="{{ $destino }}" wire:navigate.hover class="text-stone-500 hover:text-navy-950 hover:underline">{{ $etiqueta }}</a>
                    @endif
                @endforeach
            </nav>

            <h1 class="mt-4 max-w-3xl text-4xl text-navy-950 md:text-5xl">{{ $title }}</h1>

            @if ($subtitleVisible)
                <p class="mt-3 max-w-2xl text-lg leading-relaxed text-stone-600">{{ $subtitle }}</p>
            @endif
        </div>
    </section>
@endif
