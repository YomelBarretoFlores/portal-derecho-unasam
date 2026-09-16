{{-- Banda decorativa: ramas del derecho en scroll horizontal infinito --}}
@php
    $terminos = collect(preg_split('/\s*·\s*/', trim((string) ($ajustes['home_marquee'] ?? ''))))
        ->filter()
        ->values();
@endphp

@if ($terminos->isNotEmpty())
    @php
        // En la portada cada rama va en su propia píldora de color; en el resto
        // del sitio se conserva la tira de texto en tinta y contorno. Mismo
        // criterio que «piel-suave»: la portada estrena y el resto espera a
        // que se apruebe.
        $enPortada = request()->routeIs('home');
        $tintes = ['baldosa-navy', 'baldosa-oro', 'baldosa-granate', 'baldosa-papel'];
    @endphp

    <section @class([
        'marquee',
        'border-y border-stone-200 bg-paper-deep py-10' => ! $enPortada,
        'py-12' => $enPortada,
    ]) aria-hidden="true">
        <div class="marquee-track {{ $enPortada ? '!gap-4' : '' }}">
            {{-- Se repite la lista dos veces para el bucle sin costuras (translateX -50%) --}}
            @foreach (range(1, 2) as $vuelta)
                @foreach ($terminos as $i => $termino)
                    @if ($enPortada)
                        <span class="pildora-marquesina {{ $tintes[$i % count($tintes)] }} text-navy-900">
                            {{ $termino }}
                        </span>
                    @else
                        <span class="flex items-center gap-12 whitespace-nowrap text-3xl font-bold tracking-tight md:text-4xl {{ $i % 2 === 0 ? 'text-navy-900' : 'text-outline-navy' }}">
                            {{ $termino }}
                            <span class="text-gold-400">·</span>
                        </span>
                    @endif
                @endforeach
            @endforeach
        </div>
    </section>
@endif
