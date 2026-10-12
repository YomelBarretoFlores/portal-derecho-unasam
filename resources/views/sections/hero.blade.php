{{-- Hero: fotografía a sangre + tira de lo último publicado.

     Sustituye al panel dividido anterior (navy a la izquierda, foto encajonada a
     la derecha). La única fotografía institucional que existe —el patio de la
     facultad, con el escudo en mosaico y la Cordillera Blanca al fondo— es
     panorámica y se desperdiciaba recortada a media pantalla.

     La tira inferior NO rota sola. En escritorio caben las tres entradas a la
     vez, así que un carrusel solo escondería contenido que ya está visible; por
     debajo de lg se muestra una y se pasa con las flechas. Sin temporizadores:
     DESIGN.md prohíbe el movimiento gratuito, y un temporizador que sobrevive a
     wire:navigate es además una fuga. --}}
<section class="relative isolate overflow-hidden rounded-b-[2.25rem] bg-navy-950">

    {{-- El contenedor sobra 6 rem por arriba porque el parallax lo desplaza hacia
         abajo hasta 96 px: sin ese margen, al bajar dejaría una franja vacía en
         la cabecera. La sección recorta, así que el sobrante no se ve. --}}
    <div class="absolute inset-x-0 -top-24 -z-10 h-[calc(100%_+_6rem)]" data-parallax>
        @if (filled($home['home_hero_foto_url'] ?? ''))
            {{-- Fotografía puesta desde el panel. Se sirve tal cual: de una
                 imagen que no controlamos no podemos generar las versiones
                 optimizadas, así que el aviso de tamaño está en el propio
                 campo del formulario. --}}
            <img src="{{ $home['home_hero_foto_url'] }}"
                 alt="Fotografía de la Facultad de Derecho y Ciencias Políticas de la UNASAM"
                 fetchpriority="high" decoding="async"
                 class="h-full w-full object-cover" style="object-position: 50% 42%">
        @else
        {{-- Dos anchos: el móvil no tiene por qué descargar una panorámica de
             2400 px para pintarla en 400. El respaldo JPEG existe para
             navegadores sin WebP, que a estas alturas son casi ninguno, así que
             va comprimido más corto. --}}
        <picture>
            <source type="image/webp"
                    srcset="{{ asset('img/campus-derecho-800.webp') }} 1200w, {{ asset('img/campus-derecho.webp') }} 2400w"
                    sizes="100vw">
            {{-- El encuadre está corrido a la izquierda a propósito, y solo
                 vale para ESTA fotografía: lleva el escudo de la UNASAM
                 pegado encima, en el centro exacto del archivo, y centrada
                 caía justo detrás del titular. Con el 18 % el escudo se va al
                 60 % del ancho, fuera de la columna de texto, y al titular le
                 queda debajo la fachada, que es la parte tranquila de la
                 imagen. La fotografía que suba la facultad desde el panel
                 sigue centrada: ese recorte no se puede adivinar. --}}
            <img src="{{ asset('img/campus-derecho.jpg') }}"
                 alt="Patio de la Facultad de Derecho y Ciencias Políticas de la UNASAM: los tres niveles del claustro alrededor de la fuente, con la Cordillera Blanca al fondo"
                 fetchpriority="high" decoding="async"
                 class="zoom-scroll h-full w-full object-cover" style="object-position: 18% 42%">
        </picture>
        @endif
    </div>

    <div class="absolute inset-0 -z-10" aria-hidden="true">
        {{-- El velo oscurece SOLO donde hay texto.

             Antes eran dos capas superpuestas —un velo plano del 55 % más un
             degradado— que sumaban un 66 % incluso en el lado derecho, donde no
             hay nada que proteger. La fotografía quedaba apagada de punta a
             punta: se veía apenas un tercio de ella.

             Ahora es un solo degradado que aguanta el 82 % hasta donde termina
             la columna de texto y cae en picado después. Medido contra el píxel
             más claro que hay detrás del texto, el subtítulo —que es el color
             más débil, blanco al 80 %— queda en 6,5:1 y el titular en 9,1:1,
             por encima del 4,5:1 que exige la AA. Ese píxel no lo pone la
             fotografía sino el halo de oro de más abajo, así que reencuadrar
             la imagen no mueve la medida. A la derecha, donde está la mascota, la fotografía se
             ve al 75-90 %.

             En pantallas pequeñas el texto ocupa el ancho entero, así que ahí
             el velo tiene que ser parejo: un degradado lateral dejaría el final
             de cada línea sin fondo que la sostenga. --}}
        <div class="absolute inset-0 bg-navy-950/80 lg:hidden"></div>
        <div class="absolute inset-0 hidden lg:block" style="background: linear-gradient(to right,
                 rgba(15,34,64,0.92) 0%,
                 rgba(15,34,64,0.82) 55%,
                 rgba(15,34,64,0.25) 80%,
                 rgba(15,34,64,0.05) 100%)"></div>

        {{-- Halo de oro tras el titular. El hero era navy plano de punta a
             punta; esto le da un foco de luz sin tocar el velo, que es lo que
             sostiene el contraste del texto y no se puede aflojar. --}}
        <div class="pointer-events-none absolute -left-40 -top-40 h-[34rem] w-[34rem] rounded-full opacity-70"
             style="background: radial-gradient(circle, rgba(174,117,31,0.30), transparent 62%)"></div>
    </div>

    {{-- El colchón de abajo depende de la mascota, que es para lo que estaba.
         Con ella hace falta «pb-40»: en móvil se apoya en el borde inferior
         derecho y sin ese hueco el contenido se le mete debajo. Sin mascota
         ese hueco no lo ocupa nadie, y con el hero reducido a titular,
         subtítulo y una llamada dejaba una franja vacía antes de la tira de
         noticias. --}}
    @php $conMascota = filled($home['home_hero_mascota_url'] ?? ''); @endphp
    <div @class([
        'relative mx-auto max-w-7xl px-6 pt-16 sm:pt-20 lg:pt-28',
        'pb-40 sm:pb-44 lg:pb-20' => $conMascota,
        'pb-20 sm:pb-24 lg:pb-20' => ! $conMascota,
    ])>

        @if (filled($home['home_hero_mascota_url'] ?? ''))
            {{-- Mascota de la facultad, de pie sobre el patio.

                 En el móvil también, pero pequeña y pegada al borde inferior
                 derecho, donde no pisa nada: el titular y el subtítulo quedan
                 por encima y las cifras se apartan con el pb-40 de abajo. Antes
                 estaba oculta por debajo de lg, y era la única pantalla donde la
                 facultad no veía su propia mascota —justo la pantalla desde la
                 que entra la mayoría.

                 Va detrás del texto en el orden de apilado y con pointer-events
                 desactivados: es un elemento de ambiente, y no debe interceptar
                 un clic dirigido a los botones si alguna vez se solapan.
            
                 Sin «alt» administrado se trata como decorativa: un lector de
                 pantalla no gana nada anunciando una ilustración, y obligarle a
                 escucharla antes del titular sería peor que omitirla. --}}
            <div class="mascota-cae pointer-events-none absolute bottom-0 right-2 z-0 select-none sm:right-4 xl:right-10"
                 style="height: clamp(8.5rem, 34vw, 30rem)">
                <img src="{{ $home['home_hero_mascota_url'] }}"
                     @if (filled($home['home_hero_mascota_alt'] ?? ''))
                         alt="{{ $home['home_hero_mascota_alt'] }}"
                     @else
                         alt="" aria-hidden="true"
                     @endif
                     decoding="async"
                     class="h-full w-auto object-contain object-bottom drop-shadow-2xl">
            </div>
        @endif

        {{-- «hero-se-aparta» solo actúa donde hay scroll-timeline: el bloque
             sube y se apaga mientras la cabecera sale de pantalla, de modo que
             la sección siguiente la releva en vez de empujarla. --}}
        <div class="hero-se-aparta relative z-10 max-w-2xl">
            {{-- Antetítulo con filete de oro, no píldora. Una cápsula con
                 borde flotando sobre una fotografía es de las cosas que hacen
                 que una portada parezca generada; el guion dice lo mismo y es
                 el gesto que el sistema ya usa en todas las secciones. --}}
            <p class="reveal">
                <span class="eyebrow eyebrow-claro">UNASAM · Huaraz, Áncash</span>
            </p>

            <h1 class="reveal hero-title mt-6 text-display text-white" data-reveal-delay="0.08">
                {{ $home['home_hero_titulo'] }}
            </h1>

            {{-- El filete de oro se dibuja de izquierda a derecha cuando el
                 titular entra. Es la única animación del hero que no es una
                 entrada: subraya, en el sentido literal. --}}
            <span class="reveal mt-7 block w-24" data-reveal-delay="0.14" aria-hidden="true">
                <span class="subrayado-vivo"></span>
            </span>

            <p class="reveal mt-6 max-w-lg text-lg leading-relaxed text-white/80" data-reveal-delay="0.16">
                {{ $home['home_hero_subtitulo'] }}
            </p>

            {{-- En móvil los dos botones ocupan todo el ancho y quedan
                 iguales. Apilados y midiendo cada uno lo que mide su texto se
                 veían desparejos, y el más corto parecía menos importante que
                 el otro sin serlo. Desde sm vuelven a ir en fila, cada uno a su
                 ancho natural. --}}
            <div class="reveal mt-9 flex flex-col gap-3 sm:flex-row sm:flex-wrap" data-reveal-delay="0.24">
                <x-button :href="route('presentacion')" variant="light" class="group w-full sm:w-auto">
                    {{ $home['home_hero_cta1'] }}
                    <svg class="flecha-avanza h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </x-button>
                {{-- El segundo botón solo sale si el panel le pone texto.
                     Está vacío a propósito: apuntaba al plan de estudios, y la
                     sección de accesos que empieza 400 px más abajo abre con
                     una tarjeta que lleva a lo mismo. Dos puertas al mismo
                     sitio visibles casi a la vez. Los referentes del sector
                     ponen UNA llamada por encima del pliegue. --}}
                @if (filled($home['home_hero_cta2'] ?? ''))
                    <x-button :href="route('plan-2023')" variant="ghost-light" class="group w-full sm:w-auto">
                        {{ $home['home_hero_cta2'] }}
                        <svg class="flecha-avanza h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </x-button>
                @endif
            </div>

            {{-- Las cifras del hero, hoy vacías y por una razón de fondo.

                 Llevaban «40+ años» y «8 áreas» tecleados a mano, y más abajo
                 en esta misma portada está la sección de cifras: matriculados,
                 titulados y una serie histórica, con su año y administrados
                 desde el panel. El hero repetía la idea con el dato peor, en
                 el espacio más caro del sitio. En un portal cuyo primer
                 principio es «autoridad por sustancia, no por adorno», un
                 número redondo escrito a mano es justo lo contrario.

                 No se borra el bloque: los campos siguen en el panel y basta
                 con rellenarlos para que vuelva, igual que la mascota. Cada
                 cifra se cae sola si no tiene ni valor ni etiqueta.

                 Cuando están, el filete de oro es lo que las sostiene. Antes
                 vivían en dos baldosas esmeriladas —«bg-white/10» con
                 «backdrop-blur»— que escribí yo saltándome la regla del
                 sistema: DESIGN.md prohíbe el «glassmorphism decorativo» con
                 esas palabras, y es además el gesto que más delata una portada
                 generada. --}}
            @php
                $cifras = collect([
                    [$home['home_hero_stat1_label'] ?? '', $home['home_hero_stat1_valor'] ?? '', $home['home_hero_stat1_sufijo'] ?? ''],
                    [$home['home_hero_stat2_label'] ?? '', $home['home_hero_stat2_valor'] ?? '', $home['home_hero_stat2_sufijo'] ?? ''],
                ])->reject(fn ($cifra) => blank($cifra[0]) && blank($cifra[1]));
            @endphp
            @if ($cifras->isNotEmpty())
                <div class="reveal mt-11 flex max-w-md flex-wrap gap-x-14 gap-y-7" data-reveal-delay="0.34">
                    @foreach ($cifras as [$etiqueta, $valor, $sufijo])
                        <div>
                            <span class="block h-0.5 w-10 bg-gold-300" aria-hidden="true"></span>
                            <div class="stat-outline mt-3.5 font-display text-4xl font-extrabold tracking-[-0.04em] sm:text-5xl"
                                 data-count="{{ $valor }}" data-count-suffix="{{ $sufijo }}">{{ $valor }}{{ $sufijo }}</div>
                            <div class="mt-1.5 text-[11px] font-semibold uppercase tracking-[0.1em] text-gold-300">{{ $etiqueta }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <x-hero-destacados :destacados="$destacados" />
</section>
