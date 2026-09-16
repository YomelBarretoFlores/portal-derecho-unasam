@props(['docente'])

@php
    $foto = $docente->_foto_url ?? '';
    if (! $foto && method_exists($docente, 'fotoPublicaUrl')) {
        $foto = $docente->fotoPublicaUrl('thumb');
    }
@endphp

<article class="tarjeta group flex h-full flex-col overflow-hidden">
    {{-- Foto / fallback iniciales --}}
    <div class="aspect-[4/5] overflow-hidden bg-stone-50 p-2 [.piel-suave_&]:p-3">
        @if ($foto)
            <img src="{{ $foto }}" alt="Retrato de {{ $docente->name }}" loading="lazy" decoding="async"
                 class="h-full w-full object-contain object-top grayscale-[12%] transition duration-500 ease-out group-hover:scale-[1.04] group-hover:grayscale-0 [.piel-suave_&]:rounded-[1.25rem]">
        @else
            <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-navy-800 to-navy-950 [.piel-suave_&]:rounded-[1.25rem]">
                <span class="text-4xl font-semibold tracking-tight text-white/90">{{ $docente->iniciales }}</span>
            </div>
        @endif
    </div>

    {{-- Datos.

         Columna flexible para que «Ver perfil» quede pegado abajo: el área
         ocupa una o tres líneas según el docente, y sin esto el enlace bailaba
         de altura entre las cuatro tarjetas de la fila. --}}
    <div class="flex grow flex-col p-5">
        {{-- El área puede ser una lista larga («Derecho civil, familia, sucesiones y gestión pública»): como píldora de una línea se desbordaría, así que se queda como antetítulo. --}}
        <p class="text-xs font-semibold uppercase tracking-wide text-gold-600">{{ $docente->area }}</p>
        <h3 class="mt-1 text-lg font-semibold leading-snug text-navy-900">
            <a href="{{ route('docentes.show', $docente->slug) }}" wire:navigate.hover class="transition hover:text-gold-600">
                {{ $docente->name }}
            </a>
        </h3>
        <p class="mt-0.5 text-xs text-stone-500">{{ $docente->grado }}</p>
        <p class="mt-auto pt-4 text-sm font-semibold" style="color: var(--acento-suave)">
            <a href="{{ route('docentes.show', $docente->slug) }}" wire:navigate.hover class="inline-flex items-center gap-2">Ver perfil <span class="flecha-avanza inline-flex"><x-ui-icon name="arrow-right" /></span></a>
        </p>
    </div>
</article>
