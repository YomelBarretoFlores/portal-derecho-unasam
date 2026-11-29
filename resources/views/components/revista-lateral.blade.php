@props(['revista' => null, 'presentacion' => true])

@php
    /**
     * Columna lateral de la revista: lo que un autor viene buscando.
     *
     * Es el patrón de OJS, que es lo que usa la propia UNASAM en Llalliq:
     * bloques con título azul marino —acreditación, normas, enviar, formatos,
     * acerca— y nada de decoración. La dirección de la revista pide que se vea
     * «así como Llalliq».
     *
     * Todo sale del panel —la presentación de la ficha, los formatos del
     * recurso Documentos y la convocatoria del recurso Avisos— y cada bloque
     * aparece solo si hay contenido. Sin avisos publicados no se inventa una
     * convocatoria.
     */
    /* La portada de la revista sirve su ficha desde la caché pública, que
       entrega un stdClass, mientras que las páginas interiores pasan el modelo.
       Para PINTAR da igual —ambos responden a nombre_corto y presentacion—,
       pero para CONSULTAR hace falta el modelo: un stdClass no tiene id ni
       relaciones. De ahí las dos variables. */
        /* Se resuelve en cada pintado, sin once(): once() memoriza para toda la
       vida del proceso, no para la petición. En producción cada petición es un
       proceso nuevo y no se nota, pero en la suite —y en cualquier servidor
       persistente— la cabecera acababa enseñando la ficha de una petición
       anterior. Es una consulta, y esta cabecera se pinta una vez por página. */
    $ficha = app(\App\Services\RevistaService::class)->revistaPublica();
    $revista ??= $ficha;

    $resumen = $revista?->presentacion
        ? \Illuminate\Support\Str::limit(
            \Filament\Forms\Components\RichEditor\RichContentRenderer::make($revista->presentacion)->toText(), 240)
        : null;

    $formatos = $ficha
        ? \App\Models\RevistaDocumento::query()->publicos()
            ->where('revista_id', $ficha->id)->where('categoria', 'formato')
            ->with('media')->orderBy('orden')->take(3)->get()
        : collect();

    $convocatoria = $ficha
        ? \App\Models\RevistaAviso::query()->publicados()
            ->where('revista_id', $ficha->id)->latest('fecha_publicacion')->first()
        : null;
@endphp

@php
    /* The "Acerca" block: the journal's credentials, once. They used to be a
       five-card band on the home page plus the header cards plus a sentence in
       the resolution summary. Only filled fields are shown: an empty ISSN is
       not written as "en trámite". */
    $acerca = collect([
        ['Arbitraje', $revista?->sistema_arbitraje ?? null],
        ['Periodicidad', $revista?->periodicidad ?? null],
        ['Norma de citación', $revista?->norma_citacion ?? null],
        ['Idiomas', is_array($revista?->idiomas ?? null)
            ? collect($revista->idiomas)->map(fn (string $i): string => ['es' => 'Español', 'en' => 'Inglés', 'pt' => 'Portugués'][$i] ?? strtoupper($i))->implode(' · ')
            : ($revista?->idiomas ?? null)],
        ['Modalidad', $revista?->modalidad ?? null],
        ['ISSN', $revista?->issn ?? null],
    ])->filter(fn (array $par): bool => filled($par[1]));
@endphp

{{-- The root is a <div>, not an <aside>: whoever uses it as a column wraps it.
     The slot goes last, for blocks only one page needs (the home page puts its
     institutional record there). --}}
<div {{ $attributes->class(['flex flex-col gap-5']) }}>

    @if ($presentacion && $resumen)
        <x-revista-bloque :titulo="$revista->nombre_corto">
            <p>{{ $resumen }}</p>
            <a href="{{ route('revista.sobre') }}" wire:navigate.hover class="enlace-acento mt-3 inline-block font-semibold">Sobre la revista</a>
        </x-revista-bloque>
    @endif

    <div class="bloque-revista">
        <p class="bloque-revista-cuerpo text-center text-base font-semibold text-navy-950">Revista acreditada por el Fondo Editorial de la UNASAM</p>
    </div>

    @if ($convocatoria)
        <x-revista-bloque titulo="Convocatoria">
            <p class="font-semibold text-navy-950">{{ $convocatoria->titulo }}</p>
            @if ($convocatoria->resumen)
                <p class="mt-2">{{ \Illuminate\Support\Str::limit($convocatoria->resumen, 150) }}</p>
            @endif
            <a href="{{ route('revista.avisos') }}" wire:navigate.hover class="enlace-acento mt-3 inline-block font-semibold">Ver todos los avisos</a>
        </x-revista-bloque>
    @endif

    <x-revista-bloque titulo="Normas de publicación">
        <a href="{{ route('revista.normas') }}" wire:navigate.hover class="flex items-center gap-2 font-semibold text-navy-950 hover:underline">
            <x-ui-icon name="document" class="h-4 w-4 shrink-0" /> Normas para autores
        </a>
        {{-- The send button Llalliq keeps loose in its sidebar: it is the
             action that brings an author to this page. --}}
        <a href="{{ route('revista.envios') }}" wire:navigate.hover class="boton-revista mt-4 w-full justify-center">Enviar un artículo</a>
    </x-revista-bloque>

    <x-revista-bloque titulo="Formatos y plantillas">
        @if ($formatos->isNotEmpty())
            <ul class="divide-y divide-stone-200">
                @foreach ($formatos as $formato)
                    <li>
                        <a href="{{ $formato->download_url ?: route('revista.formatos') }}"
                           @if ($formato->download_url) target="_blank" rel="noopener" @else wire:navigate.hover @endif
                           class="flex items-start gap-2 py-2 hover:text-navy-950 hover:underline">
                            <x-ui-icon name="document" class="mt-0.5 h-4 w-4 shrink-0 text-navy-700" />
                            <span>{{ $formato->titulo }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <p>Las plantillas editables se publicarán en esta sección.</p>
        @endif
        <a href="{{ route('revista.formatos') }}" wire:navigate.hover class="enlace-acento mt-3 inline-block font-semibold">Todos los formatos</a>
    </x-revista-bloque>

    @if ($acerca->isNotEmpty() || filled($revista?->contacto_email ?? null))
        <x-revista-bloque titulo="Acerca">
            <dl class="space-y-2">
                @foreach ($acerca as [$etiqueta, $valor])
                    <div><dt class="inline font-semibold text-navy-950">{{ $etiqueta }}:</dt> <dd class="inline">{{ $valor }}</dd></div>
                @endforeach
                @if (filled($revista?->contacto_email ?? null))
                    <div><dt class="inline font-semibold text-navy-950">Contacto:</dt> <dd class="inline"><a class="enlace-acento" href="mailto:{{ $revista->contacto_email }}">{{ $revista->contacto_email }}</a></dd></div>
                @endif
            </dl>
        </x-revista-bloque>
    @endif

    {{ $slot }}
</div>
