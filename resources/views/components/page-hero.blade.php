@props(['title', 'seccion' => null, 'subtitle' => null, 'variant' => null])

@php
    // Si no se indica sección, se deduce de la ruta actual. Así la miga de pan
    // nombra el mismo grupo por el que el visitante llegó desde el menú.
    $seccion ??= \App\Support\Navegacion::grupoDe(request()->route()?->getName()) ?? 'La Facultad';

    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Inicio', 'item' => route('home')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $seccion],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $title, 'item' => url()->current()],
        ],
    ];
    // La revista lleva cabecera oscura en todas sus secciones: es una
    // publicación con identidad propia dentro del sitio, como hacen Harvard Law
    // Review o la propia Derecho PUCP con su cabecera de color.
    $variant ??= match ($seccion) {
        'Revista' => 'publication',
        'Estudiantes' => 'academic',
        default => 'institutional',
    };
@endphp
@push('schema')
    <script type="application/ld+json">
        {!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
    </script>
@endpush

{{-- La cabecera habla el mismo idioma que la de la portada: esquinas
     inferiores curvas, antetítulo en píldora, filete de oro bajo el titular y
     una aurora de fondo. Antes era un rectángulo de papel con una miga de pan
     encima, y era lo primero que veía el visitante en las veinte páginas
     interiores del sitio. --}}
<section @class([
    'relative overflow-hidden rounded-b-[2.25rem]',
    'bg-paper-deep' => $variant !== 'publication',
    'banda-revista' => $variant === 'publication',
])>
    @if ($variant !== 'publication')
        <div class="aurora -top-40 right-[-8rem] h-[34rem] w-[34rem] aurora-oro" aria-hidden="true"></div>
        <div class="aurora -bottom-40 left-[-6rem] h-[28rem] w-[28rem] aurora-navy" aria-hidden="true"></div>
    @endif

    @if ($variant === 'institutional')
        <div class="absolute inset-y-0 right-0 hidden w-[42%] lg:block">
            <picture>
                {{-- Aquí va al 20 % de opacidad como textura de fondo, así que
                     basta con la versión pequeña en cualquier pantalla. --}}
                <source srcset="{{ asset('img/campus-derecho-800.webp') }}" type="image/webp">
                <img src="{{ asset('img/campus-derecho.jpg') }}" alt="" loading="lazy" decoding="async" class="h-full w-full object-cover opacity-20" aria-hidden="true">
            </picture>
            {{-- El degradado tiene que fundirse con el color de la banda, no con el
                     del lienzo. Cuando el body pasó de blanco a papel y la banda a
                     papel hondo, este degradado siguió apuntando al papel: el lado
                     derecho de todas las cabeceras interiores quedaba más claro que
                     el izquierdo, con una costura vertical a media página. --}}
                <div class="absolute inset-0 bg-gradient-to-r from-paper-deep via-paper-deep/80 to-paper-deep/20"></div>
        </div>
    @elseif ($variant === 'academic')
        <div class="paper-grid absolute inset-0 opacity-70" aria-hidden="true"></div>
    @else
        {{-- La cabecera de la revista lleva su propio motivo: el monograma al
             fondo y la greca del logo cerrando la banda por abajo. Antes la
             cabecera era un rectángulo navy liso, idéntico al resto del sitio
             salvo por el color: nada decía que se había entrado en otra casa. --}}
        <div class="absolute right-6 top-1/2 hidden -translate-y-1/2 font-display text-[11rem] font-bold leading-none text-white/[0.06] md:block" aria-hidden="true">DC</div>
        <div class="greca absolute inset-x-0 bottom-0 greca-clara" aria-hidden="true"></div>
    @endif

    <div @class([
        'relative mx-auto max-w-7xl px-6 py-14 md:py-20',
        'pb-16 md:pb-24' => $variant === 'publication',
    ])>
        {{-- stone-600 y no stone-500: las migas se pintan sobre papel hondo, y
             ahí el 500 se queda en 4,11:1, por debajo del 4,5 que exige AA para
             texto normal. Sobre el papel claro de la página el 500 pasaba por
             los pelos (4,54), y de ahí venía el despiste. --}}
        <nav class="flex items-center gap-2 text-sm text-stone-600">
            <a href="{{ route('home') }}" wire:navigate.hover class="transition {{ $variant === 'publication' ? 'text-white/55 hover:text-white' : 'hover:text-navy-900' }}">Inicio</a>
            <span aria-hidden="true" @class(['text-white/25' => $variant === 'publication', 'text-stone-300' => $variant !== 'publication'])>/</span>
            <span @class(['text-white/55' => $variant === 'publication'])>{{ $seccion }}</span>
            <span aria-hidden="true" @class(['text-white/25' => $variant === 'publication', 'text-stone-300' => $variant !== 'publication'])>/</span>
            <span class="truncate {{ $variant === 'publication' ? 'text-white/80' : 'text-navy-800' }}">{{ $title }}</span>
        </nav>

        <p class="reveal mt-7">
            <span @class(['chip', 'chip-claro' => $variant === 'publication'])>{{ $seccion }}</span>
        </p>

        <h1 class="reveal hero-title mt-5 max-w-3xl text-4xl md:text-6xl {{ $variant === 'publication' ? 'text-white' : 'text-navy-900' }}" data-reveal-delay="0.06">{{ $title }}</h1>

        <span class="reveal mt-6 block w-20" data-reveal-delay="0.12" aria-hidden="true"><span class="subrayado-vivo"></span></span>

        @if ($subtitle)
            <p class="reveal mt-6 max-w-2xl text-lg leading-relaxed {{ $variant === 'publication' ? 'text-white/75' : 'text-stone-600' }}" data-reveal-delay="0.18">{{ $subtitle }}</p>
        @endif
    </div>
</section>
