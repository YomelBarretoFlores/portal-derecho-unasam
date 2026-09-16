{{-- Accesos directos administrables desde el panel.

     Suben justo debajo del hero. El cliente dijo que el portal «no es
     intuitivo»: lo primero que debe encontrar quien llega es adónde ir, no un
     texto de presentación. Estaban al final de la portada, después de seis
     secciones, donde solo los veía quien ya había recorrido todo.

     Antes esta sección abría con un índice «¿quién eres?» escrito a mano en la
     plantilla —Postulantes / Estudiantes / Docentes, con sus enlaces—, que desde
     que el menú se reagrupó por audiencia repetía exactamente lo mismo que la
     barra superior. Se retira el índice; los accesos se quedan, porque esos sí
     los administra el equipo desde el panel. --}}
@if ($accesos->isNotEmpty())
    @php $totalAccesos = $accesos->count(); @endphp
    {{-- Nada de solape aquí: la cabecera termina en la tira de «lo último», y
         subir esta sección por encima le comía la última línea de titular. La
         costura la resuelven las esquinas curvas del hero. --}}
    <section class="relative z-10 overflow-hidden bg-paper py-16 md:py-20">
        <div class="aurora -top-24 left-[2%] h-[30rem] w-[30rem] aurora-navy" aria-hidden="true"></div>
        <div class="aurora -bottom-20 right-[0%] h-[26rem] w-[26rem] aurora-oro" aria-hidden="true"></div>
        <div class="mx-auto max-w-7xl px-6">
            <div class="reveal flex flex-wrap items-end justify-between gap-5">
                <div>
                    <p class="chip">{{ $home['home_accesos_eyebrow'] }}</p>
                    <h2 class="mt-4 text-3xl md:text-4xl">{{ $home['home_accesos_titulo'] }}</h2>
                    <span class="mt-4 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>
                </div>
                <p class="max-w-md text-sm leading-6 text-stone-500">
                    Enlaces administrados desde el portal para consultas académicas frecuentes.
                </p>
            </div>

            {{-- El marcador es para la prueba: la rejilla cambia de columnas
                 según cuántos accesos haya y hace falta poder señalarla sin
                 depender de que ninguna otra sección use las mismas clases. --}}
            <div data-rejilla-accesos @class([
                'stagger-children mt-10 grid gap-5',
                'md:grid-cols-2' => $totalAccesos === 2,
                'md:grid-cols-2 lg:grid-cols-3' => $totalAccesos === 3,
                'sm:grid-cols-2 lg:grid-cols-4' => $totalAccesos >= 4,
            ])>
                @php $tintes = ['navy', 'oro', 'granate', 'papel']; @endphp
                @foreach ($accesos as $i => $a)
                    <div class="reveal reveal-zoom">
                        <x-acceso-card :titulo="$a->titulo" :descripcion="$a->descripcion" :href="$a->url"
                                       :orden="$i + 1" :tinte="$tintes[$i % count($tintes)]" />
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
