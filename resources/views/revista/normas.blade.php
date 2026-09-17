@extends('layouts.app')
@section('title','Normas para autores — '.$revista->nombre_corto)
@section('description','Requisitos oficiales de presentación, evaluación y publicación de manuscritos.')
@section('content')
<x-revista-hero title="Normas para autores" subtitle="Requisitos para la presentación y evaluación de manuscritos." />
<section class="mx-auto max-w-7xl px-6 py-16 md:py-20">
    <div class="grid gap-10 lg:grid-cols-[1fr_20rem]">
        <div>
            @php
                /**
                 * Ficha rápida de normas.
                 *
                 * Estaba escrita a mano en esta plantilla, con ocho datos fijos.
                 * Tres de ellos —arbitraje, norma de citación y periodicidad—
                 * son campos del panel desde siempre, así que la página que lee
                 * un autor antes de enviar podía contradecir a la cabecera y a
                 * las credenciales sin que nadie se enterara. Ahora esos tres se
                 * leen de su campo y no se pueden teclear aquí.
                 *
                 * El resto lo administra el equipo editorial en «Ficha rápida de
                 * normas». Si lo deja vacío, no se inventa nada: la ficha se
                 * queda con los tres datos derivados.
                 */
                $ficha = collect($revista->normas_ficha ?? [])
                    ->map(fn ($valor, $dato): array => [$dato, $valor])
                    ->concat([
                        ['Evaluación', $revista->sistema_arbitraje],
                        ['Citación', $revista->norma_citacion],
                        ['Periodicidad', $revista->periodicidad],
                    ])
                    ->filter(fn (array $par): bool => filled($par[0]) && filled($par[1]))
                    ->values();
            @endphp

            @if ($ficha->isNotEmpty())
                <div class="stagger-children grid gap-4 sm:grid-cols-2">
                    @foreach ($ficha as [$label, $value])
                        <div class="reveal baldosa baldosa-papel p-5"><p class="eyebrow">{{ $label }}</p><p class="mt-2 font-semibold text-navy-900">{{ $value }}</p></div>
                    @endforeach
                </div>
            @endif
            <div class="prose-editorial reveal mt-12">
                <h2>Extensión por tipo de contribución</h2>
                <ul><li>Artículo original: 5,000 a 6,000 palabras.</li><li>Artículo de revisión: 4,000 a 5,000 palabras y al menos 30 referencias.</li><li>Reseña: 1,000 a 1,500 palabras.</li></ul>
                <h2>Documentos requeridos</h2>
                <ol><li>Carta de presentación.</li><li>Manuscrito en Word usando la plantilla editorial.</li><li>Declaración de originalidad y cesión.</li><li>Constancia de corrección de estilo.</li></ol>
                @if($revista->normas_publicacion){{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($revista->normas_publicacion) }}@endif
            </div>
        </div>
        <aside class="reveal tarjeta h-fit p-7 lg:sticky lg:top-[calc(var(--alto-barra,4rem)_+_5rem)]"><p class="eyebrow">Documento completo</p><p class="mt-4 text-sm leading-relaxed">Consulta el texto oficial aprobado. Ante cualquier diferencia con otro archivo, prevalece este PDF.</p>@if($documento?->download_url)<a class="btn btn-primary mt-6 w-full" href="{{ $documento->download_url }}" target="_blank" rel="noopener">Abrir PDF</a><a class="btn btn-ghost mt-3 w-full" href="{{ $documento->download_url }}" download>Descargar PDF</a>@endif<a class="enlace-acento mt-5 block text-center text-sm" href="{{ route('revista.formatos') }}">Formatos y plantillas</a></aside>
    </div>
    {{-- Visor del PDF, solo en pantallas grandes.

         Los navegadores de móvil no dibujan un PDF dentro de un iframe: Chrome
         en Android y Safari en iPhone dejan el recuadro vacío, y lo que ve el
         visitante es medio metro de gris con un icono de archivo roto. Parece
         que la página falló, cuando en realidad el navegador nunca iba a poder
         mostrarlo.

         Ahí sobra, además: «Abrir PDF» y «Descargar PDF» están justo encima y
         entregan el mismo documento al lector de PDF del teléfono, que sí sabe
         mostrarlo. Nada del contenido se pierde por ocultar el visor. --}}
    @if($documento?->download_url)
        <div class="mt-14 hidden overflow-hidden rounded-[1.25rem] border border-stone-200 shadow-card lg:block">
            <iframe title="Normas de publicación completas" src="{{ $documento->download_url }}#view=FitH" class="h-[70vh] min-h-[34rem] w-full"></iframe>
        </div>
    @endif
</section>

@include('revista.partials.continuar')
@endsection
