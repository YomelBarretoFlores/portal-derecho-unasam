@props(['articulo', 'numero' => null])

@php
    $numeroSlug = $numero?->slug ?? (isset($articulo->numero) ? $articulo->numero?->slug : null);
    $pdfUrl = $articulo->_pdf_url ?? '';
    if (! $pdfUrl && $articulo instanceof \App\Models\Articulo) {
        $pdfUrl = $articulo->pdf_url;
    }
@endphp

{{-- One article in a plain list, as Llalliq draws its table of contents.
     The caller wraps these in a divided <ul>. --}}
<li class="py-5">
    <article>
        <p class="text-sm text-stone-500">{{ $articulo->categoria }}</p>
        <h3 class="mt-1 text-lg font-semibold leading-snug text-navy-950">
            @if ($numeroSlug)
                <a href="{{ route('revista.articulo', [$numeroSlug, $articulo->slug]) }}" wire:navigate.hover class="hover:underline">{{ $articulo->titulo }}</a>
            @else
                {{ $articulo->titulo }}
            @endif
        </h3>
        <p class="mt-2 text-sm leading-relaxed text-stone-600">{{ Str::limit($articulo->resumen, 180) }}</p>

        <div class="mt-2 text-sm text-stone-500">
            <p class="font-medium text-stone-600">{{ implode(' · ', $articulo->autores) }}</p>
            <p class="mt-0.5">pp. {{ $articulo->paginas }} · DOI: {{ $articulo->doi }}</p>
        </div>

        <div class="mt-3 flex flex-wrap gap-4 text-sm">
            @if ($numeroSlug)
                <a href="{{ route('revista.articulo', [$numeroSlug, $articulo->slug]) }}" wire:navigate.hover class="enlace-acento">Ver artículo</a>
            @endif
            @if ($pdfUrl)
                <a href="{{ $pdfUrl }}" target="_blank" rel="noopener" class="enlace-acento">PDF</a>
            @endif
        </div>
    </article>
</li>
