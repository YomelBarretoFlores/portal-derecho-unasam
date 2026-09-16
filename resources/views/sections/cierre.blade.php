{{-- ════════════════════════════════════════════════════════════════════════
     BANDA DE CIERRE — MAQUETA, NO DEFINITIVA
     ------------------------------------------------------------------------
     Es la pieza con la que acaban las tres plantillas de referencia: Glooma
     («Your child's bright future starts here»), Harbor («We're here to help
     you») y Eduon («Take the Next Step»). Una fotografía a lo ancho, una frase
     y un botón. Sin ella la portada termina en la lista del blog y se corta.

     EL TEXTO DE AQUÍ ES PROVISIONAL Y LO ESCRIBÍ YO. No sale del panel y no
     debe llegar a producción tal cual: es para ver cómo se vería. Si la forma
     convence, el paso siguiente es añadir los campos a Ajustes del sitio
     (antetítulo, titular, párrafo, dos botones y la fotografía) y leerlos como
     el resto de «home_*», con su entrada en HomeController::textosInicio().

     Los enlaces sí son reales: apuntan a páginas que existen.
     ════════════════════════════════════════════════════════════════════════ --}}
<section id="cierre" class="px-4 pb-16 pt-6 md:px-6">
    <div class="bloque-color relative isolate mx-auto max-w-7xl">

        <picture>
            <source type="image/webp"
                    srcset="{{ asset('img/campus-derecho-800.webp') }} 1200w, {{ asset('img/campus-derecho.webp') }} 2400w"
                    sizes="100vw">
            {{-- Encuadre distinto al de la cabecera —abajo en vez de arriba—
                 para que no se lea como la misma fotografía repetida. --}}
            <img src="{{ asset('img/campus-derecho.jpg') }}" alt="" aria-hidden="true"
                 loading="lazy" decoding="async"
                 class="absolute inset-0 -z-10 h-full w-full object-cover"
                 style="object-position: 50% 78%">
        </picture>

        {{-- Velo parejo: aquí el texto va centrado y ocupa todo el ancho, así
             que un degradado lateral dejaría media línea sin fondo.

             76 %, no 82: por encima de ahí la fotografía deja de verse y la
             banda se lee como un rectángulo gris. Medido contra la zona más
             clara del encuadre, el párrafo —blanco al 85 %— se queda por
             encima del 4,5:1 que pide la AA. --}}
        <div class="absolute inset-0 -z-10 bg-navy-950/76" aria-hidden="true"></div>
        <div class="absolute inset-0 -z-10" aria-hidden="true"
             style="background: radial-gradient(90% 120% at 50% 110%, rgba(174,117,31,0.28), transparent 60%)"></div>

        <div class="reveal relative mx-auto max-w-3xl px-6 py-20 text-center md:py-28">
            <p class="chip chip-claro mx-auto">Admisión</p>

            <h2 class="mt-6 text-white text-3xl md:text-5xl">
                ¿Quieres estudiar Derecho en la UNASAM?
            </h2>

            <span class="mx-auto mt-6 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>

            <p class="mx-auto mt-6 max-w-xl text-lg leading-relaxed text-white/85">
                Consulta la malla curricular vigente, el perfil de ingreso y lo que
                se espera de quien termina la carrera.
            </p>

            <div class="mt-9 flex flex-col justify-center gap-3 sm:flex-row">
                <x-button :href="route('plan-2023')" variant="light" class="group w-full sm:w-auto">
                    Plan de Estudios 2023
                    <svg class="flecha-avanza h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </x-button>
                <x-button :href="route('perfil-ingreso')" variant="ghost-light" class="group w-full sm:w-auto">
                    Perfil de ingreso
                    <svg class="flecha-avanza h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </x-button>
            </div>
        </div>
    </div>
</section>
