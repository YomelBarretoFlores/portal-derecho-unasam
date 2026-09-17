@props(['revista' => null, 'presentacion' => true])

@php
    /**
     * Columna lateral de la revista: lo que un autor viene buscando.
     *
     * Es el patrón de OJS, que es lo que usa la propia UNASAM en Llalliq: su
     * barra lateral lleva las normas de publicación con su descarga, el botón
     * de enviar un artículo y la indización. No es decoración: es el camino del
     * autor, y sin ella «Actual» era una caja vacía con una frase mientras no
     * hubiera primer número.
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
            ->orderBy('orden')->take(3)->get()
        : collect();

    $convocatoria = $ficha
        ? \App\Models\RevistaAviso::query()->publicados()
            ->where('revista_id', $ficha->id)->latest('fecha_publicacion')->first()
        : null;
@endphp

{{-- La raíz es un <div>, no un <aside>: en la portada de la revista estos
     bloques se anidan dentro de la columna que ya existe, y dos <aside> uno
     dentro de otro no describen nada. Quien lo usa como columna propia lo
     envuelve él. --}}
<div {{ $attributes->class(['stagger-children flex flex-col gap-5']) }}>

        @if ($presentacion && $resumen)
            <article class="reveal bloque-color banda-revista overflow-hidden p-7">
                <div class="greca greca-clara absolute inset-x-0 bottom-0" aria-hidden="true"></div>
                <p class="chip chip-claro">La revista</p>
                <h2 class="mt-4 text-2xl text-white">{{ $revista->nombre_corto }}</h2>
                <p class="mt-4 text-sm leading-relaxed text-white/75">{{ $resumen }}</p>
                <a href="{{ route('revista.sobre') }}" wire:navigate.hover class="group mt-6 inline-flex items-center gap-3 text-sm font-semibold text-white">
                    Sobre la revista
                    <span class="boton-circular" aria-hidden="true">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </span>
                </a>
            </article>
        @endif

        @if ($convocatoria)
            <article class="reveal baldosa baldosa-oro p-7" data-reveal-delay="0.08">
                <p class="chip">Convocatoria</p>
                <h2 class="mt-4 text-xl leading-snug text-navy-900">{{ $convocatoria->titulo }}</h2>
                @if ($convocatoria->resumen)
                    <p class="mt-3 text-sm leading-relaxed text-stone-600">{{ \Illuminate\Support\Str::limit($convocatoria->resumen, 150) }}</p>
                @endif
                @if ($convocatoria->fecha_publicacion)
                    <p class="mt-4 text-xs font-medium uppercase tracking-[0.12em] text-stone-500">
                        {{ $convocatoria->fecha_publicacion->translatedFormat('d \d\e F \d\e Y') }}
                    </p>
                @endif
                <a href="{{ route('revista.avisos') }}" wire:navigate.hover class="link-arrow group mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-granate-800">
                    Ver todos los avisos
                    <svg class="h-4 w-4 transition group-hover:translate-x-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </article>
        @endif

        <article class="reveal tarjeta p-7" data-reveal-delay="0.16">
            <p class="chip">Para autores</p>
            <h2 class="mt-4 text-xl text-navy-900">Formatos y plantillas</h2>
            @if ($formatos->isNotEmpty())
                <ul class="mt-5 space-y-px">
                    @foreach ($formatos as $formato)
                        <li>
                            <a href="{{ $formato->download_url ?: route('revista.formatos') }}"
                               @if ($formato->download_url) target="_blank" rel="noopener" @else wire:navigate.hover @endif
                               class="group flex items-start gap-3 rounded-[0.9rem] px-3 py-2.5 transition-colors hover:bg-paper-deep">
                                <x-ui-icon name="document" class="mt-0.5 h-4 w-4 shrink-0 text-granate-700" />
                                <span class="text-sm leading-snug text-stone-600 group-hover:text-navy-900">{{ $formato->titulo }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="mt-4 text-sm leading-relaxed text-stone-600">Las plantillas editables se publicarán en esta sección.</p>
            @endif
            <a href="{{ route('revista.formatos') }}" wire:navigate.hover class="link-arrow group mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-granate-800">
                Todos los formatos
                <svg class="h-4 w-4 transition group-hover:translate-x-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </article>

        {{-- El botón de enviar es el que Llalliq tiene suelto en su lateral: es
             la acción que justifica que un autor esté leyendo esta página. --}}
        <a href="{{ route('revista.envios') }}" wire:navigate.hover class="reveal btn btn-primary w-full justify-center" data-reveal-delay="0.24">
            Enviar un artículo
        </a>
</div>
