@props([
    'docente',
    /**
     * Nivel del encabezado. Por defecto h3, que es lo correcto en la portada:
     * allí la tarjeta cuelga de una sección que ya tiene su h2. En el listado,
     * en cambio, encima solo hay el h1 de la página, y saltar de 1 a 3 deja un
     * nivel 2 que no existe: quien navega por encabezados con lector de
     * pantalla oye el salto y no sabe qué se ha perdido. Allí se pasa «2».
     */
    'nivel' => 3,
])

@php
    $foto = $docente->_foto_url ?? '';
    if (! $foto && method_exists($docente, 'fotoPublicaUrl')) {
        $foto = $docente->fotoPublicaUrl('thumb');
    }
@endphp

<article class="tarjeta group flex h-full flex-col overflow-hidden">
    {{-- Portrait, or the generic avatar --}}
    <div class="aspect-[4/5] overflow-hidden bg-stone-50 p-2 [.piel-suave_&]:p-3">
        @if ($foto)
            <img src="{{ $foto }}" alt="Retrato de {{ $docente->name }}" loading="lazy" decoding="async"
                 class="h-full w-full object-contain object-top grayscale-[12%] transition duration-500 ease-out group-hover:scale-[1.04] group-hover:grayscale-0 [.piel-suave_&]:rounded-[1.25rem]">
        @else
            <x-avatar-docente :nombre="$docente->name" class="[.piel-suave_&]:rounded-[1.25rem]" />
        @endif
    </div>

    {{-- Datos.

         Columna flexible para que «Ver perfil» quede pegado abajo: el área
         ocupa una o tres líneas según el docente, y sin esto el enlace bailaba
         de altura entre las cuatro tarjetas de la fila. --}}
    <div class="flex grow flex-col p-5">
        {{-- Faculty post or council membership, as the UNASAM page shows it. --}}
        @if (filled($docente->cargo ?? null) || ($docente->consejo_facultad ?? false))
            <p class="mb-2 inline-flex self-start rounded-md bg-navy-950 px-2 py-1 text-[11px] font-semibold leading-tight text-white">
                {{ filled($docente->cargo ?? null) ? $docente->cargo : 'Consejo de Facultad' }}
            </p>
        @endif
        {{-- El área puede ser una lista larga («Derecho civil, familia, sucesiones y gestión pública»): como píldora de una línea se desbordaría, así que se queda como antetítulo. --}}
        <p class="text-xs font-semibold uppercase tracking-wide text-gold-600">{{ $docente->area }}</p>
        <h{{ $nivel }} class="mt-1 text-lg font-semibold leading-snug text-navy-900">
            <a href="{{ route('docentes.show', $docente->slug) }}" wire:navigate.hover class="transition hover:text-gold-600">
                {{ $docente->name }}
            </a>
        </h{{ $nivel }}>
        <p class="mt-0.5 text-xs text-stone-500">{{ $docente->grado }}</p>
        <p class="mt-auto pt-4 text-sm font-semibold" style="color: var(--acento-suave)">
            <a href="{{ route('docentes.show', $docente->slug) }}" wire:navigate.hover class="inline-flex items-center gap-2">Ver perfil <span class="flecha-avanza inline-flex"><x-ui-icon name="arrow-right" /></span></a>
        </p>
    </div>
</article>
