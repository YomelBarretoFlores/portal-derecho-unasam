@props(['actual'])

{{-- El número en curso encabeza la portada de la revista.

     Antes la colección vivía al final de la página, bajo «Números publicados»,
     detrás de la presentación, la ficha institucional y el enfoque. En una
     publicación seria el número ES la noticia: Harvard Law Review abre con
     «Volumen 139 · Número 8 · Junio 2026» y la tabla de contenidos, y Derecho
     PUCP pone «Número actual» arriba del todo. Quien llega a la portada de una
     revista viene a ver qué se acaba de publicar. --}}
@php
    // Esta vista se sirve tanto desde la caché pública —que entrega stdClass—
    // como desde la vista previa del panel, que entrega modelos Eloquent. La
    // portada y la lista de artículos se resuelven distinto en cada caso.
    $portadaActual = $actual?->_portada_url
        ?? ($actual instanceof \App\Models\RevistaNumero ? $actual->portada_url : '');
    $articulosActual = collect($actual?->articulos ?? []);
@endphp

@if ($actual)
    {{-- Inside the left column, as Llalliq shows its current issue: cover on
         one side, data and table of contents on the other. --}}
    <div class="border-t border-stone-200 pt-10">
        <h2 class="text-3xl text-navy-950">Número actual</h2>
        <p class="mt-2 text-stone-600">
            Vol. {{ $actual->volumen }} · Núm. {{ $actual->numero }}@if ($actual->fecha_publicacion) · {{ $actual->fecha_publicacion->translatedFormat('F \d\e Y') }}@endif
        </p>

        <div @class(['mt-6 grid gap-8', 'sm:grid-cols-[10rem_minmax(0,1fr)]' => (bool) $portadaActual])>
            @if ($portadaActual)
                <a href="{{ route('revista.numero', $actual->slug) }}" wire:navigate.hover class="block">
                    <img src="{{ $portadaActual }}" alt="Portada de {{ $actual->titulo }}"
                         class="w-full border border-stone-200 object-cover" style="aspect-ratio: 4/5">
                </a>
            @endif

            <div class="min-w-0">
                <h3 class="text-xl font-semibold leading-snug text-navy-950">
                    <a href="{{ route('revista.numero', $actual->slug) }}" wire:navigate.hover class="hover:underline">{{ $actual->titulo }}</a>
                </h3>
                @if ($actual->descripcion)
                    <p class="mt-3 leading-relaxed text-stone-600">{{ $actual->descripcion }}</p>
                @endif
            </div>
        </div>

        @if ($articulosActual->isNotEmpty())
            <h3 class="mt-8 border-b border-stone-200 pb-2 text-lg text-stone-500">Tabla de contenidos</h3>
            <ol class="divide-y divide-stone-200">
                @foreach ($articulosActual as $articulo)
                    <li class="py-4">
                        @if ($articulo->categoria)
                            <p class="text-xs font-semibold uppercase tracking-wider text-stone-500">{{ $articulo->categoria }}</p>
                        @endif
                        <h4 class="mt-1 font-semibold leading-snug text-navy-950">
                            <a href="{{ route('revista.articulo', [$actual->slug, $articulo->slug]) }}" wire:navigate.hover class="hover:underline">{{ $articulo->titulo }}</a>
                        </h4>
                        <p class="mt-1 text-sm text-stone-500">
                            {{ implode(', ', $articulo->autores) }}@if ($articulo->paginas) — pp. {{ $articulo->paginas }}@endif
                        </p>
                    </li>
                @endforeach
            </ol>
        @endif

        <a href="{{ route('revista.numero', $actual->slug) }}" wire:navigate.hover class="boton-revista mt-6">Ver el número completo</a>
    </div>
@else
    {{-- No issue yet: one line, not a pretend "Número actual". --}}
    <div class="border-t border-stone-200 pt-10">
        <h2 class="text-3xl text-navy-950">Primera edición</h2>
        <p class="mt-3 text-stone-600">El primer número de {{ $revista?->nombre_corto ?: 'Derecho y Cultura' }} está en preparación. Consulta las <a href="{{ route('revista.normas') }}" wire:navigate.hover class="enlace-acento font-semibold">normas para autores</a> para enviar tu artículo.</p>
    </div>
@endif
