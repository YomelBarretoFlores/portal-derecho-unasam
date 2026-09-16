{{-- Estadísticas: bloque de tinta institucional con cifras y serie histórica. --}}
@php $max = max(1, (int) $matriculados->max('total')); $matriculadoActual = $matriculados->last(); @endphp
<section class="banda-tinta relative overflow-hidden py-20 md:py-28">
    <div class="absolute inset-y-0 left-1/2 hidden w-px bg-white/10 lg:block" aria-hidden="true"></div>
    <div class="absolute -right-16 -top-24 font-display text-[18rem] font-bold leading-none text-white/[0.025]" aria-hidden="true">§</div>
    <div class="relative mx-auto grid max-w-7xl items-center gap-14 px-6 lg:grid-cols-2 lg:gap-20">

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

            <div class="mt-9 grid max-w-lg grid-cols-2 divide-x divide-white/15 border-y border-white/10 py-6">
                <x-stat class="pr-5 sm:pr-10" :value="$matriculadoActual?->total ?? 0" :label="'Matriculados ('.($matriculadoActual?->anio ?? 'sin datos').')'" />
                <x-stat class="pl-5 sm:pl-10" :value="$tituladosActual?->total ?? 0" :label="'Titulados ('.($tituladosActual?->anio ?? 'sin datos').')'" />
            </div>
            <a href="{{ route('estadisticas', 'matriculados') }}" wire:navigate.hover class="mt-7 inline-flex items-center gap-2 text-sm font-semibold text-gold-300 underline decoration-gold-300/35 underline-offset-4 hover:decoration-gold-300">Consultar todas las estadísticas <x-ui-icon name="arrow-right" /></a>
        </div>

        {{-- Bar chart matriculados --}}
        <div class="reveal" data-reveal-delay="0.12">
            <p class="mb-6 text-sm text-white/55">Estudiantes matriculados por año</p>
            <div class="overflow-x-auto pb-2">
            <div class="flex min-w-[30rem] items-end justify-between gap-3" style="height:240px">
                @foreach ($matriculados as $i => $punto)
                    <div class="group flex h-full flex-1 flex-col items-center justify-end gap-2">
                        <span class="font-display text-sm font-bold text-white tabular-nums" data-count="{{ $punto->total }}">{{ $punto->total }}</span>
                        <div class="bar-grow w-full border-t-2 border-gold-200 transition-opacity duration-300 group-hover:opacity-100 lg:opacity-85"
                             style="height: {{ round($punto->total / $max * 100) }}%; animation-delay: {{ $i * 0.08 }}s; background: linear-gradient(180deg, var(--color-gold-200), var(--color-gold-500))"></div>
                        <span class="text-xs text-white/60 tabular-nums">{{ $punto->anio }}</span>
                    </div>
                @endforeach
            </div>
            </div>
        </div>
    </div>
</section>
