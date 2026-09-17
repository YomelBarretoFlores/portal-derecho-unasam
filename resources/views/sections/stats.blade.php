{{-- Estadísticas: bloque de tinta institucional con cifras y serie histórica. --}}
@php $max = max(1, (int) $matriculados->max('total')); $matriculadoActual = $matriculados->last(); @endphp
<section class="px-4 py-10 md:px-6">
    <div class="bloque-color banda-tinta mx-auto max-w-7xl px-6 py-16 md:px-12 md:py-20">
        <div class="deriva-scroll-lenta absolute -right-16 -top-24 font-display text-[18rem] font-bold leading-none text-white/[0.03]" aria-hidden="true">§</div>
        <div class="relative grid items-center gap-14 lg:grid-cols-2 lg:gap-16">

        {{-- Narrativa --}}
        <div class="reveal reveal-izq">
            <p class="chip chip-claro">{{ $home['home_stats_eyebrow'] }}</p>
            <h2 class="mt-4 text-3xl text-white md:text-[2.75rem]">
                {{ $home['home_stats_titulo'] }}
            </h2>
            <span class="mt-5 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>
            <p class="mt-6 text-lg leading-relaxed text-white/80">
                {{ $home['home_stats_narrativa'] }}
            </p>

            <div class="mt-9 grid max-w-lg grid-cols-2 gap-3">
                <x-stat class="rounded-[1.5rem] border border-white/15 bg-white/10 px-5 py-4 backdrop-blur-sm" :value="$matriculadoActual?->total ?? 0" :label="'Matriculados ('.($matriculadoActual?->anio ?? 'sin datos').')'" />
                <x-stat class="rounded-[1.5rem] border border-white/15 bg-white/10 px-5 py-4 backdrop-blur-sm" :value="$tituladosActual?->total ?? 0" :label="'Titulados ('.($tituladosActual?->anio ?? 'sin datos').')'" />
            </div>
            <a href="{{ route('estadisticas', 'matriculados') }}" wire:navigate.hover class="group mt-8 inline-flex items-center gap-3 text-sm font-semibold text-white">
                Consultar todas las estadísticas
                <span class="boton-circular boton-circular-claro" aria-hidden="true">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </span>
            </a>
        </div>

        {{-- Bar chart matriculados.

             «min-w-0» no es decorativo: sin él, una celda de rejilla no baja del
             ancho mínimo de su contenido, y aquí dentro hay una tira de barras
             de 30rem. La tarjeta se plantaba en 530 px en cualquier móvil y la
             banda, que recorta, se comía el trozo sobrante: a 320 px se perdían
             250 px de gráfico y no había forma de llegar a ellos. Con esto la
             tarjeta se ajusta al ancho de la pantalla y quien desplaza de lado
             es la tira de barras, que para eso lleva su «overflow-x-auto». --}}
        <div class="reveal min-w-0 rounded-[1.75rem] border border-white/15 bg-white/[0.07] p-6 backdrop-blur-sm md:p-8" data-reveal-delay="0.12">
            <p class="mb-6 text-sm text-white/60">Estudiantes matriculados por año</p>
            <div class="overflow-x-auto pb-2">
            <div class="flex min-w-[30rem] items-end justify-between gap-3" style="height:240px">
                @foreach ($matriculados as $i => $punto)
                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <span class="font-display text-sm font-bold text-white tabular-nums" data-count="{{ $punto->total }}">{{ $punto->total }}</span>
                        <div class="bar-grow w-full rounded-t-xl transition-opacity duration-300 group-hover:opacity-100 lg:opacity-85"
                             style="height: {{ round($punto->total / $max * 100) }}%; animation-delay: {{ $i * 0.08 }}s; background: linear-gradient(180deg, var(--color-gold-200), var(--color-gold-500))"></div>
                        <span class="text-xs text-white/60 tabular-nums">{{ $punto->anio }}</span>
                    </div>
                @endforeach
            </div>
            </div>
        </div>
    </div>
    </div>
</section>
