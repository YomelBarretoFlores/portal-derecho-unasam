@extends('layouts.app')

@section('title', 'Personal Docente — Derecho UNASAM')

@section('content')
    <x-page-hero title="Personal Docente" subtitle="Plana docente publicada por el Programa de Derecho y Ciencias Políticas." />
    <section class="mx-auto max-w-7xl px-6 py-16">
        {{-- Faculty authorities first, as the UNASAM faculty page does. Only
             on the unfiltered first page, so filtering is not cluttered. --}}
        @if ($autoridades->isNotEmpty() && ! $categoria && $docentes->currentPage() === 1)
            <section aria-labelledby="autoridades" class="mb-14">
                <h2 id="autoridades" class="text-3xl text-navy-950">Autoridades de la Facultad</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($autoridades as $autoridad)
                        <x-docente-card :docente="$autoridad" nivel="3" />
                    @endforeach
                </div>
            </section>
            <h2 class="mb-6 text-3xl text-navy-950">Plana docente</h2>
        @endif

        {{-- Category filter: links, so it works without JavaScript and keeps
             the page shareable. --}}
        @if ($conteos['todos'] > 0)
            <nav aria-label="Filtrar por categoría" class="mb-8 flex flex-wrap gap-2">
                @foreach (['' => 'Todos'] + \App\Models\Docente::CATEGORIAS as $clave => $etiqueta)
                    @php $activo = ($categoria ?? '') === $clave; $total = $conteos[$clave ?: 'todos'] ?? 0; @endphp
                    @if ($clave === '' || $total > 0)
                        <a href="{{ route('docentes', $clave ? ['categoria' => $clave] : []) }}" wire:navigate.hover
                           @if ($activo) aria-current="page" @endif
                           @class([
                               'inline-flex h-10 items-center rounded-lg border px-4 text-sm font-medium transition-colors',
                               'border-navy-950 bg-navy-950 text-white' => $activo,
                               'border-stone-300 bg-white text-navy-950 hover:border-navy-950' => ! $activo,
                           ])>{{ $etiqueta }} ({{ $total }})</a>
                    @endif
                @endforeach
            </nav>
        @endif

        @if ($docentes->isEmpty())
            <x-empty-state title="Nómina docente en revisión" description="Los perfiles se publican individualmente después de validar sus datos académicos y su documentación de respaldo." />
        @else
            <div @class([
                'grid gap-6',
                'max-w-sm' => $docentes->count() === 1,
                'max-w-4xl sm:grid-cols-2' => $docentes->count() === 2,
                'sm:grid-cols-2 lg:grid-cols-3' => $docentes->count() >= 3,
            ])>@foreach ($docentes as $docente)<x-docente-card :docente="$docente" :nivel="$autoridades->isNotEmpty() && ! $categoria && $docentes->currentPage() === 1 ? 3 : 2" />@endforeach</div>
            <div class="mt-10">{{ $docentes->links() }}</div>
        @endif
    </section>
@endsection
