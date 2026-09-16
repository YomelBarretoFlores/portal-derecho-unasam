{{-- Presentación del programa.

     La columna de la derecha era una lista de tres rectángulos iguales bajo una
     cita: el ojo no tenía dónde agarrarse y los tres enlaces pesaban lo mismo
     que el párrafo. Ahora la cita es una pieza de tinta con su comilla grande y
     los enlaces son tarjetas numeradas con marco de icono. --}}
<section class="relative z-10 mt-14 bg-paper-deep py-20 md:py-24">
    <x-divisor-ondulado posicion="superior" color="text-paper-deep" />
    <x-divisor-ondulado posicion="inferior" color="text-paper-deep" />

    <div class="aurora -top-20 right-[4%] h-[34rem] w-[34rem] aurora-oro" aria-hidden="true"></div>
    <div class="aurora bottom-[-6rem] left-[-4rem] h-[28rem] w-[28rem] aurora-granate" aria-hidden="true"></div>

    <div class="mx-auto max-w-7xl px-6">
    <div class="grid gap-14 lg:grid-cols-[1fr_440px] lg:gap-20">

        {{-- Texto --}}
        <div class="reveal reveal-izq">
            <p class="chip">{{ $home['home_about_eyebrow'] }}</p>
            <h2 class="mt-4 max-w-xl text-3xl md:text-[2.75rem]">
                {{ $home['home_about_titulo'] }}
            </h2>
            <span class="mt-5 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>

            <div class="mt-7 space-y-4 text-[17px] leading-relaxed text-stone-600">
                @foreach (preg_split('/\R{2,}/', trim((string) $home['home_about_cuerpo'])) as $parrafo)
                    <p>{{ $parrafo }}</p>
                @endforeach
            </div>

            <div class="mt-9 flex flex-wrap gap-x-8 gap-y-3">
                @foreach ([['Presentación', route('presentacion')], ['Historia', route('historia')], ['Campo Laboral', route('campo-laboral')]] as [$texto, $url])
                    <a href="{{ $url }}" wire:navigate.hover
                       class="link-arrow group inline-flex items-center gap-1.5 text-sm font-semibold"
                       style="color: var(--acento-suave)">
                        {{ $texto }}
                        <svg class="flecha-avanza h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Columna lateral --}}
        <div class="stagger-children space-y-4">

            <figure class="reveal banda-tinta relative overflow-hidden p-8">
                {{-- La comilla es tipografía, no un icono: sale de la misma
                     familia de display que los titulares, así que la pieza
                     pertenece visiblemente al sistema. --}}
                {{-- La comilla vive DENTRO del recuadro: a «-top-10» la recortaba el
                     borde superior y parecía un error de pintado, no un adorno. --}}
                <span class="pointer-events-none absolute right-5 top-2 select-none font-display text-[7rem] font-extrabold leading-[0.8] text-white/[0.10]" aria-hidden="true">&rdquo;</span>
                <div class="accent-line"></div>
                <blockquote class="relative mt-5 text-xl italic leading-relaxed text-white/90">
                    {{ $home['home_about_cita'] }}
                </blockquote>
            </figure>

            @foreach ([
                ['Misión y Visión', 'Nuestro propósito y horizonte', route('mision')],
                ['Plan de Estudios 2023', 'Malla curricular vigente', route('plan-2023')],
                ['Objetivos Educacionales', 'Lo que buscamos lograr', route('objetivos')],
            ] as $i => [$titulo, $desc, $url])
                <a href="{{ $url }}" wire:navigate.hover
                   class="reveal tarjeta group flex items-center gap-4 p-5">
                    <span class="num-editorial shrink-0 text-sm" aria-hidden="true">{{ str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-base font-semibold text-navy-900">{{ $titulo }}</span>
                        <span class="block text-sm text-stone-500">{{ $desc }}</span>
                    </span>
                    <svg class="flecha-avanza h-5 w-5 shrink-0 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            @endforeach
        </div>
    </div>
    </div>
</section>
