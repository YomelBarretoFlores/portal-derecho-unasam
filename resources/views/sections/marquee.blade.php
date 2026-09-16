{{-- Banda decorativa: ramas del derecho en scroll horizontal infinito --}}
@php
    $terminos = collect(preg_split('/\s*·\s*/', trim((string) ($ajustes['home_marquee'] ?? ''))))
        ->filter()
        ->values();
@endphp

@if ($terminos->isNotEmpty())
    @php $tintes = ['baldosa-navy', 'baldosa-oro', 'baldosa-granate', 'baldosa-papel']; @endphp

    <section class="marquee py-12" aria-hidden="true">
        <div class="marquee-track !gap-4">
            {{-- Se repite la lista dos veces para el bucle sin costuras (translateX -50%) --}}
            @foreach (range(1, 2) as $vuelta)
                @foreach ($terminos as $i => $termino)
                    <span class="pildora-marquesina {{ $tintes[$i % count($tintes)] }} text-navy-900">
                        {{ $termino }}
                    </span>
                @endforeach
            @endforeach
        </div>
    </section>
@endif
