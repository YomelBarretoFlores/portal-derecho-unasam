{{-- ════════════════════════════════════════════════════════════════════════
     TESTIMONIOS — MAQUETA, CONTENIDO DE EJEMPLO
     ------------------------------------------------------------------------
     La rejilla de citas que llevan Glooma y Eduon, adaptada a egresados.

     LAS CITAS Y LOS NOMBRES SON DE RELLENO Y LOS ESCRIBÍ YO. No hay ni un
     testimonio real en la base de datos, y poner nombres verosímiles de
     egresados que nadie ha dicho nada sería inventar declaraciones atribuidas
     a personas. Por eso los nombres son marcadores explícitos («Nombre de la
     egresada») y la sección lleva una etiqueta visible: así se puede juzgar la
     forma sin riesgo de que esto acabe publicado por descuido.

     Para hacerlo de verdad hace falta un recurso «Testimonios» en el panel
     —nombre, promoción, cargo actual, cita, foto y estado editorial—, igual
     que Docentes o Comunicados. Y hacen falta testimonios reales recogidos por
     la facultad con permiso de quien los firma.
     ════════════════════════════════════════════════════════════════════════ --}}
@php
    $testimonios = [
        ['La formación en litigación oral me dejó lista para el primer día de audiencia. Se practica desde los primeros ciclos, no al final.', 'Nombre de la egresada', 'Promoción 2019 · Litigio penal', 'baldosa-navy'],
        ['Lo que más se agradece con el tiempo es la base en derecho constitucional. Es la que sostiene todo lo demás.', 'Nombre del egresado', 'Promoción 2016 · Función pública', 'baldosa-oro'],
        ['Llegué a la maestría con la investigación jurídica ya aprendida. Eso marcó la diferencia.', 'Nombre de la egresada', 'Promoción 2021 · Academia', 'baldosa-granate'],
        ['Estudiar en Huaraz y ejercer en Áncash tiene sentido: conoces el territorio y a su gente antes de defenderlos.', 'Nombre del egresado', 'Promoción 2014 · Ejercicio libre', 'baldosa-blanca'],
    ];
@endphp

<section class="relative z-10 my-14 bg-paper-deep py-20 md:py-24">
    <x-divisor-ondulado posicion="superior" color="text-paper-deep" />
    <x-divisor-ondulado posicion="inferior" color="text-paper-deep" />

    <div class="mx-auto max-w-7xl px-6">
        <div class="reveal max-w-2xl">
            <p class="chip">Egresados</p>
            <h2 class="mt-4 text-3xl md:text-[2.75rem]">Lo que dicen quienes ya ejercen</h2>
            <span class="mt-4 block w-20" aria-hidden="true"><span class="subrayado-vivo"></span></span>
            <p class="mt-5 inline-flex items-center gap-2 rounded-full border border-dashed border-stone-400 px-4 py-1.5 text-xs font-semibold uppercase tracking-[0.12em] text-stone-600">
                Maqueta · contenido de ejemplo
            </p>
        </div>

        <div class="stagger-children mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-4">
            @foreach ($testimonios as [$cita, $nombre, $detalle, $tinte])
                <figure class="reveal reveal-zoom baldosa testimonio p-7 {{ $tinte }}">
                    <span class="cifra-fondo absolute right-5 top-2 text-[5rem] leading-[0.7]" aria-hidden="true">&rdquo;</span>
                    <blockquote class="relative grow text-[15px] leading-7 text-stone-700">{{ $cita }}</blockquote>
                    <figcaption class="relative mt-6 border-t border-navy-900/10 pt-4">
                        <span class="block text-sm font-semibold text-navy-900">{{ $nombre }}</span>
                        <span class="block text-xs text-stone-600">{{ $detalle }}</span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
