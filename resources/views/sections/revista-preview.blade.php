{{-- Sección Revista (preview) --}}
@php $featured = $revista->first(); $resto = $revista->slice(1)->take(3); @endphp
{{-- La sección lleva el tema de la revista: dentro de ella el acento es
     granate, igual que en sus páginas. Es un anticipo de la publicación, no
     una sección más de la facultad. --}}
<section class="tema-revista px-4 pb-10 pt-16 md:px-6">
    <div class="bloque-color banda-revista mx-auto max-w-7xl px-6 py-16 md:px-12 md:py-20">
        {{-- La greca del logo cierra el bloque por abajo, igual que en la
             cabecera de la revista: es lo que lo identifica como suyo. --}}
        <div class="greca greca-clara deriva-scroll absolute inset-x-[-6%] bottom-0" aria-hidden="true"></div>
        <div class="reveal flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="chip chip-claro">{{ $home['home_revista_eyebrow'] }}</p>
                <h2 class="mt-4 text-3xl text-white md:text-[2.75rem]">{{ $home['home_revista_titulo'] }}</h2>
                <span class="mt-4 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>
            </div>
            @if ($revistaNumero)
                <a href="{{ route('revista.numero', $revistaNumero->slug) }}" wire:navigate.hover class="pill border border-white/25 bg-white/10 text-white">
                    Vol. {{ $revistaNumero->volumen }} · Núm. {{ $revistaNumero->numero }} — {{ $revistaNumero->fecha_publicacion->translatedFormat('M Y') }}
                </a>
            @endif
        </div>

        @if ($featured && $revistaNumero)
        <div class="mt-12 grid gap-8 lg:grid-cols-[1.2fr_1fr] lg:items-start">
            {{-- Featured --}}
            <article class="reveal tarjeta flex flex-col p-8">
                <span class="w-fit bg-granate-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-granate-700">{{ $featured->categoria }}</span>
                <h3 class="mt-4 text-2xl font-semibold leading-snug text-navy-900">{{ $featured->titulo }}</h3>
                <p class="mt-3 grow text-[15px] leading-relaxed text-stone-500">{{ Str::limit($featured->resumen, 240) }}</p>
                <p class="mt-4 text-sm text-stone-600">{{ implode(' · ', $featured->autores) }} — pp. {{ $featured->paginas }}</p>
                @php $pdfUrl = $featured->_pdf_url ?? ''; @endphp
                @if ($pdfUrl)
                    <div class="mt-5 flex gap-2">
                        <a href="{{ $pdfUrl }}" target="_blank" rel="noopener" class=" border border-granate-800 px-4 py-1.5 text-xs font-semibold text-navy-900 transition hover:bg-granate-800 hover:text-white">PDF</a>
                    </div>
                @endif
                <a href="{{ route('revista.articulo', [$revistaNumero->slug, $featured->slug]) }}" wire:navigate.hover class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-granate-700">Leer artículo <x-ui-icon name="arrow-right" /></a>
            </article>

            {{-- Lista --}}
            <div class="stagger-children flex flex-col gap-4">
                @foreach ($resto as $art)
                    <article class="reveal tarjeta p-5">
                        <span class="text-[11px] font-semibold uppercase tracking-wide text-granate-700">{{ $art->categoria }}</span>
                        <h4 class="mt-1.5 font-semibold leading-snug text-navy-900"><a href="{{ route('revista.articulo', [$revistaNumero->slug, $art->slug]) }}" wire:navigate.hover>{{ $art->titulo }}</a></h4>
                        <p class="mt-1 text-xs text-stone-500">{{ implode(' · ', $art->autores) }}</p>
                    </article>
                @endforeach
                <a href="{{ route('revista') }}" wire:navigate.hover class="link-arrow group inline-flex items-center gap-1.5 text-sm font-semibold text-white">
                    Ver todos los artículos
                    <svg class="h-4 w-4 transition group-hover:translate-x-1.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            </div>
        </div>
        @elseif ($revistaInstitucional)
            @php
                $presentacionRevista = $revistaInstitucional->presentacion
                    ? \Filament\Forms\Components\RichEditor\RichContentRenderer::make($revistaInstitucional->presentacion)->toText()
                    : null;
            @endphp
            <div class="tarjeta mt-12 grid overflow-hidden lg:grid-cols-[minmax(0,1.35fr)_minmax(19rem,0.65fr)]">
                <article class="reveal p-8 md:p-10 lg:p-12">
                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-granate-700">Revista científica institucional</p>
                    <h3 class="mt-4 max-w-3xl text-3xl font-semibold leading-tight text-navy-900 md:text-4xl">
                        {{ $revistaInstitucional->nombre_corto }}
                    </h3>
                    @if ($presentacionRevista)
                        <p class="mt-5 max-w-3xl text-[15px] leading-7 text-stone-600">
                            {{ \Illuminate\Support\Str::limit($presentacionRevista, 390) }}
                        </p>
                    @endif
                    {{-- Periodicidad y modalidad se publicaban aquí como píldoras y
                         además en la banda de credenciales de abajo; se quedan solo
                         en la banda, que es donde el lector las busca junto al resto. --}}
                    <a href="{{ route('revista') }}" wire:navigate.hover class="group mt-8 inline-flex items-center gap-3 text-sm font-semibold text-granate-800">
                        Conocer la revista
                        <span class="boton-circular" aria-hidden="true">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </span>
                    </a>
                </article>

                <aside class="reveal bg-granate-900 p-8 text-white md:p-10" aria-label="Creación oficial de la revista">
                    <span class="pill border border-white/25 bg-white/10 text-white/85">Información institucional</span>
                    <dl class="mt-8 space-y-6 text-sm">
                        <div>
                            <dt class="text-xs uppercase tracking-wider text-white/55">Resolución</dt>
                            <dd class="mt-2 font-semibold leading-relaxed">{{ $revistaInstitucional->resolucion_numero }}</dd>
                            @if ($revistaInstitucional->resolucion_fecha)
                                <dd class="mt-1 text-white/65">{{ $revistaInstitucional->resolucion_fecha->translatedFormat('d \d\e F \d\e Y') }}</dd>
                            @endif
                        </div>
                        <div>
                            <dt class="text-xs uppercase tracking-wider text-white/55">Unidad responsable</dt>
                            <dd class="mt-2 leading-relaxed text-white/80">{{ $revistaInstitucional->unidad_responsable }}</dd>
                        </div>
                    </dl>
                    @if ($revistaInstitucional->_resolucion_url)
                        <a href="{{ $revistaInstitucional->_resolucion_url }}" target="_blank" rel="noopener" class="mt-8 inline-flex text-sm font-semibold underline decoration-white/40 underline-offset-4 hover:decoration-white">
                            Consultar resolución oficial <x-ui-icon name="external-link" class="ml-2 h-4 w-4" />
                        </a>
                    @endif
                </aside>
            </div>
        @else
            <x-empty-state class="mt-10 rounded-[1.75rem] bg-white" title="Derecho y Cultura" description="Revista científica de Derecho y Antropología Jurídica de la UNASAM." />
        @endif

        @if ($revistaInstitucional)
            <x-revista-credenciales :revista="$revistaInstitucional" :claro="true" />
        @endif
    </div>
</section>
