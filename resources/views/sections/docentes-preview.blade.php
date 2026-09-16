{{-- Plana docente en portada.

     Ocupa el lugar del índice «¿quién eres?» que había aquí (Postulantes /
     Estudiantes / Docentes), que desde el reagrupamiento del menú repetía los
     mismos enlaces que la navegación: tres columnas para decir lo que la barra
     superior ya decía.

     A cambio entra contenido real y verificable. PRODUCT.md sitúa como audiencia
     prioritaria a juristas e investigadores que evalúan al programa, y para esa
     lectura la plana docente —con grado y especialidad— es la prueba más directa
     de sustancia académica. Los retratos ya estaban publicados y solo se llegaba
     a ellos entrando a una página interior. --}}
@if ($docentesPortada->isNotEmpty())
    <section class="relative z-10 my-14 bg-paper-deep py-20 md:py-24">
        <x-divisor-ondulado posicion="superior" color="text-paper-deep" />
        <x-divisor-ondulado posicion="inferior" color="text-paper-deep" />
        <div class="mx-auto max-w-7xl px-6">
            <div class="reveal flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="chip">Plana docente</p>
                    <h2 class="mt-4 text-3xl md:text-[2.75rem]">Quiénes enseñan Derecho en la UNASAM</h2>
                    <span class="mt-4 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>
                </div>
                <a href="{{ route('docentes') }}" wire:navigate.hover class="group inline-flex items-center gap-3 text-sm font-semibold" style="color: var(--acento-suave)">
                    Ver los {{ $docentesTotal }} docentes
                    <span class="boton-circular" aria-hidden="true">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </span>
                </a>
            </div>

            <div class="stagger-children mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($docentesPortada as $docente)
                    <div class="reveal reveal-zoom">
                        <x-docente-card :docente="$docente" />
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
