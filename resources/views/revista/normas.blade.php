@extends('layouts.app')
@section('title','Normas para autores — '.$revista->nombre_corto)
@section('description','Requisitos oficiales de presentación, evaluación y publicación de manuscritos.')
@section('content')
<x-revista-hero title="Normas para autores" subtitle="Requisitos para la presentación y evaluación de manuscritos." />
<section class="bg-white">
    <div class="mx-auto grid max-w-7xl gap-10 px-6 py-12 md:py-14 lg:grid-cols-[minmax(0,1fr)_20rem] lg:gap-14">
        <div class="min-w-0">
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
                <dl class="max-w-3xl divide-y divide-stone-200 border-y border-stone-200">
                    @foreach ($ficha as [$label, $value])
                        <div class="grid gap-1 py-3 sm:grid-cols-[12rem_1fr] sm:gap-4">
                            <dt class="text-sm font-semibold text-navy-950">{{ $label }}</dt>
                            <dd class="text-stone-700">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif
            <div class="prose-editorial mt-10 max-w-3xl">
                <h2>Extensión por tipo de contribución</h2>
                <ul><li>Artículo original: 5,000 a 6,000 palabras.</li><li>Artículo de revisión: 4,000 a 5,000 palabras y al menos 30 referencias.</li><li>Reseña: 1,000 a 1,500 palabras.</li></ul>
                <h2>Documentos requeridos</h2>
                <ol><li>Carta de presentación.</li><li>Manuscrito en Word usando la plantilla editorial.</li><li>Declaración de originalidad y cesión.</li><li>Constancia de corrección de estilo.</li></ol>
                @if($revista->normas_publicacion){{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($revista->normas_publicacion) }}@endif
            </div>
        </div>
        <div class="space-y-6">
            <aside aria-label="Documento completo">
                <x-revista-bloque titulo="Documento completo">
                    <p>Consulta el texto oficial aprobado. Ante cualquier diferencia con otro archivo, prevalece este PDF.</p>
                    @if($documento?->download_url)
                        <div class="mt-4 flex flex-wrap gap-2">
                            <a class="boton-revista" href="{{ $documento->download_url }}" target="_blank" rel="noopener">Abrir PDF</a>
                            <a class="boton-revista" href="{{ $documento->download_url }}" download>Descargar PDF</a>
                        </div>
                    @endif
                    <a class="enlace-acento mt-4 inline-block" href="{{ route('revista.formatos') }}">Formatos y plantillas</a>
                </x-revista-bloque>
            </aside>

            <aside aria-label="Información de la revista">
                <x-revista-lateral :revista="$revista" :presentacion="false" />
            </aside>
        </div>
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
      <div class="mx-auto max-w-7xl px-6 pb-14">
        <div class="hidden overflow-hidden rounded-lg border border-stone-200 lg:block">
            <iframe title="Normas de publicación completas" src="{{ $documento->download_url }}#view=FitH" class="h-[70vh] min-h-[34rem] w-full"></iframe>
        </div>
      </div>
    @endif
</section>

@endsection
