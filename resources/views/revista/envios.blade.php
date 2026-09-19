@extends('layouts.app')
@section('title','Envíos — '.$revista->nombre_corto)
@section('content')
{{-- El subtítulo tiene que decir la verdad en los dos escenarios: prometía
     «sin crear una cuenta», que es justo lo contrario de lo que ocurre cuando
     las cuentas están activadas.

     Se calcula arriba y se pasa en una sola línea: partido en varias dentro
     del atributo del componente, el compilador de Blade se pierde y se lleva
     por delante el bloque de código de más abajo.

     (Y ojo con escribir el nombre de una directiva dentro de un comentario:
     Blade compila las directivas ANTES de retirar los comentarios, así que la
     abre igualmente y rompe todo lo que venga detrás.) --}}
@php
    $conCuentas ??= false;

    /*
     * Tres estados, no dos. Con la recepción cerrada, la cabecera invitaba a
     * presentar un manuscrito y el cuerpo, dos palmos más abajo, decía
     * «Recepción en línea cerrada»: la misma página contradiciéndose.
     */
    $subtituloEnvios = match (true) {
        ! $submissionsEnabled => 'Consulta aquí los requisitos y el recorrido editorial de la revista.',
        $conCuentas => 'Presenta tu manuscrito con tu cuenta de autor y sigue su recorrido editorial.',
        default => 'Presentación pública de manuscritos sin crear una cuenta.',
    };
@endphp
<x-revista-hero title="Envíos" :subtitle="$subtituloEnvios" />
<section class="mx-auto max-w-7xl px-6 py-16 md:py-20">
    @if($revista->introduccion_envios)<div class="prose-editorial max-w-3xl">{{ \Filament\Forms\Components\RichEditor\RichContentRenderer::make($revista->introduccion_envios) }}</div>@endif
    {{-- Qué acepta la revista. Sale del panel («Política editorial › Tipos de
         contribución») y no salía en ninguna parte: el autor solo lo descubría
         al desplegar el selector del formulario, cuando ya había empezado a
         rellenar. Latindex pide además que esta lista esté publicada. --}}
    @php $tiposAceptados = collect($revista->tipos_contribucion ?? [])->map(fn (string $t): string => \App\Models\Revista::TIPOS_CONTRIBUCION[$t] ?? $t)->filter(); @endphp
    @if ($tiposAceptados->isNotEmpty())
        <div class="reveal mt-10 max-w-3xl">
            <p class="eyebrow">Qué se puede enviar</p>
            <ul class="stagger-children mt-4 flex flex-wrap gap-2">
                @foreach ($tiposAceptados as $tipo)
                    <li class="reveal pill border border-granate-200 bg-white text-granate-800">{{ $tipo }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- El camino del manuscrito DESPUÉS de enviarlo. Va en baldosas y no como
         línea de avance a propósito: la línea numerada es, en esta página, el
         índice de los pasos del formulario, y dos líneas numeradas juntas se
         confunden entre sí («¿voy por el 1 de 6 o el 1 de 4?»). La misma tira,
         en «Consultar mi envío», sí se dibuja como línea, porque allí marca la
         fase real del manuscrito y no compite con nada. --}}
    <ol class="stagger-children mt-12 grid gap-3 sm:grid-cols-3 lg:grid-cols-6" aria-label="Flujo editorial">
        @foreach(array_keys(\App\Models\RevistaEnvio::FASES_PUBLICAS) as $step)<li class="reveal baldosa baldosa-papel relative p-5"><span class="num-editorial text-2xl">{{ str_pad((string)$loop->iteration,2,'0',STR_PAD_LEFT) }}</span><p class="mt-2 font-semibold text-navy-900">{{ $step }}</p>@unless($loop->last)<x-ui-icon name="arrow-right" class="absolute -right-3 top-1/2 z-10 hidden h-5 w-5 -translate-y-1/2 bg-white lg:block" style="color: var(--acento)" />@endunless</li>@endforeach
    </ol>
    {{-- El portal no manda avisos automáticos: las respuestas las escribe el
         equipo editorial desde su propio correo. Decirlo evita que un autor se
         quede esperando un mensaje que quizá tarde, y le señala el único canal
         que siempre responde, que es la consulta con el código. --}}
    {{-- Este párrafo tiene que decir lo que el portal hace de verdad. Prometer
         avisos que no se mandan deja a un autor esperando un correo que no
         llega; negarlos cuando sí se mandan le hace revisar a mano algo de lo
         que ya se le avisa. Por eso depende de los dos interruptores. --}}
    @php($avisaPorCorreo ??= false)
    <p class="mt-5 max-w-3xl text-sm leading-relaxed text-stone-600">
        @if($avisaPorCorreo && $conCuentas)
            Te escribiremos al correo institucional cuando haya novedades, y en «Mis envíos» tienes en todo momento
            la fase de cada manuscrito, las observaciones que hayas recibido y la fecha de cada decisión.
        @elseif($avisaPorCorreo)
            Te escribiremos al correo institucional cuando haya novedades, y puedes consultar tu envío con el
            código de seguimiento siempre que quieras saber en qué fase está.
        @elseif($conCuentas)
            El equipo editorial responde por correo institucional. En «Mis envíos» tienes en todo momento la fase
            de cada manuscrito, las observaciones que hayas recibido y la fecha de cada decisión.
        @else
            El equipo editorial responde por correo institucional. El portal no envía avisos automáticos,
            así que puedes consultar tu envío con el código de seguimiento siempre que quieras saber en qué fase está.
        @endif
    </p>
    <div class="mt-12 flex flex-wrap gap-3"><a class="btn btn-primary" href="{{ route('revista.normas') }}">Normas para autores</a><a class="btn btn-ghost" href="{{ route('revista.formatos') }}">Formatos y plantillas</a><a class="btn btn-ghost" href="{{ route('revista.envios.consulta') }}">Consultar mi envío</a></div>
    @if(session('envio_codigo_reciente'))
        <div class="tarjeta mt-10 overflow-hidden" role="status" x-data="{ copiado: false, sinPortapapeles: false }">
            <div class="border-b border-stone-200 bg-paper-deep px-7 py-5">
                <p class="eyebrow">Envío recibido correctamente</p>
                <h2 class="mt-2 text-2xl">Guarda tu código de seguimiento</h2>
            </div>
            <div class="px-7 py-7">
                {{-- «break-all» y un cuerpo menor en móvil: son 16 caracteres en monoespaciada
                             con letra espaciada, y a 320 px no caben ni partiéndolos por el
                             único guion que tienen. Se salían de la tarjeta. --}}
                        <p class="break-all font-mono text-2xl font-bold tracking-wider text-navy-900 sm:text-3xl md:text-4xl" id="codigo-seguimiento">{{ session('envio_codigo_reciente') }}</p>
                <div class="mt-5 flex flex-wrap gap-3 print:hidden">
                    {{-- Sin el catch, un portapapeles bloqueado dejaba el botón mudo. --}}
                    <button type="button" class="btn btn-primary"
                            x-on:click="navigator.clipboard?.writeText('{{ session('envio_codigo_reciente') }}')
                                .then(() => { copiado = true; sinPortapapeles = false; setTimeout(() => copiado = false, 2500) })
                                .catch(() => { sinPortapapeles = true }) ?? (sinPortapapeles = true)">
                        <span x-show="! copiado && ! sinPortapapeles">Copiar código</span>
                        <span x-show="copiado" x-cloak>Copiado</span>
                        <span x-show="sinPortapapeles" x-cloak>Cópialo a mano</span>
                    </button>
                    <button type="button" class="btn btn-ghost" x-on:click="window.print()">Imprimir</button>
                    <a class="btn btn-ghost" href="{{ route('revista.envios.consulta') }}">Consultar estado</a>
                </div>
                <p class="mt-6 border-t border-stone-200 pt-5 leading-relaxed">
                    <strong>Sin este código no podrás enviar tu versión corregida</strong> ni consultar el estado de tu manuscrito. Anótalo o imprímelo antes de cerrar esta página.
                </p>
                <p class="mt-3 text-sm leading-relaxed text-stone-600">El equipo editorial revisará tu envío y se comunicará contigo por tu correo institucional.</p>
                {{-- El aviso no se va solo: se queda hasta que el autor dice que
                     ya lo tiene. Antes bastaba con recargar para perderlo, y
                     perderlo deja al autor sin forma de consultar su envío. --}}
                <form method="post" action="{{ route('revista.envios.codigo-guardado') }}" class="mt-5 print:hidden">@csrf
                    <button type="submit" class="enlace-acento text-sm">Ya lo guardé, ocultar este aviso</button>
                </form>
            </div>
        </div>
    @endif
    @if(session('correction_success'))<div class="aviso aviso-exito mt-10" role="status">La versión corregida fue recibida correctamente.</div>@endif
    @if(!$submissionsEnabled)
        <div class="editorial-empty mt-12"><p class="eyebrow">Recepción de manuscritos</p><h2 class="mt-3 text-3xl">Recepción en línea cerrada</h2><p class="mt-4 max-w-3xl leading-relaxed">Actualmente no se reciben manuscritos mediante el portal. Consulta las normas para autores y los formatos oficiales antes de preparar una propuesta editorial.</p></div>
    @elseif($conCuentas && ! $autor)
        {{-- Con cuentas, enviar exige identificarse. La página sigue siendo
             pública —las normas y las fases se leen sin sesión, que es lo que
             mira un evaluador de indexación—; lo que pide cuenta es el envío. --}}
        <div class="editorial-empty mt-12">
            <p class="eyebrow">Recepción de manuscritos</p>
            <h2 class="mt-3 text-3xl">Para enviar tu manuscrito, identifícate</h2>
            <p class="mt-4 max-w-3xl leading-relaxed">
                Con una cuenta no vuelves a escribir tus datos en cada envío, y puedes seguir en qué fase está
                cada manuscrito: las fechas, las observaciones que recibas y quién tomó cada decisión.
            </p>
            <div class="mt-7 flex flex-wrap gap-3">
                <a class="btn btn-primary" href="{{ route('revista.autor.registro') }}" wire:navigate.hover>Crear una cuenta</a>
                <a class="btn btn-ghost" href="{{ route('revista.autor.acceso') }}" wire:navigate.hover>Ya tengo cuenta</a>
            </div>
        </div>
    @else
        <div class="mt-14 grid gap-12 lg:grid-cols-[minmax(0,1fr)_24rem]">
            {{-- Formulario por pasos.

                 Son 25 controles —17 cuando hay sesión, porque los datos del
                 autor salen de su cuenta—. En una sola página el autor ve una
                 columna de campos que no acaba, no sabe cuánto le queda y
                 abandona a mitad. Repartidos en pasos ve siempre un trozo corto
                 y sabe dónde está. Son cuatro sin sesión y tres con ella: el
                 número lo decide el marcado y el guion lo cuenta, no lo supone.

                 Lo importante: TODO el formulario sigue en el documento a la
                 vez, y es un POST normal con su token. Los pasos solo esconden y
                 enseñan; no hay campos que se creen ni se destruyan, así que
                 lo que llega al servidor es exactamente lo de antes. Y si el
                 JavaScript no arranca —clase «sin-js», el mismo respaldo que
                 usa el menú— no se esconde nada: queda el formulario largo de
                 siempre, entero y funcionando. Por eso el botón de enviar está
                 escrito en el marcado y no lo pinta el guion. --}}
            <form method="post" action="{{ route('revista.envios.store') }}" enctype="multipart/form-data" class="formulario-pasos" data-pasos
                  data-campos-con-error="{{ implode(',', array_keys($errors->getBag('default')->getMessages())) }}">@csrf
                <input name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">

                {{-- El resumen de errores vive FUERA de los pasos, siempre
                     visible: si viviera dentro de uno, el autor podría estar en
                     otro y no llegar a leer por qué no se envió. --}}
                @if($errors->getBag('default')->any())
                    <div class="aviso aviso-error" role="alert" tabindex="-1" x-data x-init="$el.focus()">
                        <p class="font-semibold">Revisa los datos:</p>
                        <ul class="mt-2 list-disc pl-5 text-sm">@foreach($errors->getBag('default')->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                {{-- En el móvil los nombres de los cuatro pasos no caben en una
                     fila, y apilados ocupan media pantalla encima de cada paso.
                     Allí el índice se queda en números y el nombre del paso en
                     curso se dice una sola vez, aquí. Lo escribe el guion. --}}
                <p class="pasos-cabecera" data-cabecera-pasos hidden></p>
                <x-linea-pasos
                    class="linea-pasos-formulario"
                    :navegable="true"
                    :pasos="$autor ? ['Manuscrito', 'Archivos', 'Revisión y envío'] : ['Datos del autor', 'Manuscrito', 'Archivos', 'Revisión y envío']"
                    aria-label="Pasos del envío"
                    data-indicador-pasos />

                @if($autor)
                    {{-- Con sesión, los datos del autor NO son campos.

                         Ni editables ni de solo lectura: un campo de solo
                         lectura se sigue pudiendo enviar desde las herramientas
                         del navegador, y el manuscrito quedaría declarado a
                         nombre de otra persona. Se leen de la cuenta en el
                         servidor. Aquí solo se enseñan, para que quien envía vea
                         exactamente lo que va a quedar escrito en su expediente. --}}
                    <div class="tarjeta p-7 md:p-8">
                        <p class="eyebrow">Envías como</p>
                        <h2 class="mt-3 text-2xl">{{ $autor->nombre_completo }}</h2>
                        <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                            <div class="dato"><dt>Correo institucional</dt><dd class="mt-1">{{ $autor->email }}</dd></div>
                            <div class="dato"><dt>Afiliación</dt><dd class="mt-1">{{ $autor->afiliacion }}</dd></div>
                            <div class="dato"><dt>Ciudad y país</dt><dd class="mt-1">{{ $autor->ciudad }}, {{ $autor->pais }}</dd></div>
                            <div class="dato"><dt>ORCID</dt><dd class="mt-1">{{ $autor->orcid ?: 'No indicado' }}</dd></div>
                        </dl>
                        <p class="mt-5 text-sm leading-relaxed text-stone-600">
                            Estos datos quedarán copiados en este envío tal como están ahora.
                            ¿Hay algo que corregir? Hazlo en
                            <a class="enlace-acento" href="{{ route('revista.autor.perfil') }}" wire:navigate.hover>tu perfil</a>
                            antes de continuar.
                        </p>
                    </div>
                @else
                    <div data-paso>
                        <fieldset class="tarjeta grid gap-5 p-7 md:grid-cols-2 md:p-8"><legend class="mb-5 float-none text-2xl font-semibold text-navy-900">Datos del autor</legend>
                            @foreach([['nombres','Nombres','text'],['apellidos','Apellidos','text'],['documento_identidad','DNI o pasaporte','text'],['afiliacion','Afiliación institucional','text'],['ciudad','Ciudad','text'],['pais','País','pais'],['email_institucional','Correo institucional','email'],['whatsapp','WhatsApp con código de país','tel'],['orcid','ORCID (opcional)','text']] as [$name,$label,$type])@if($type==='pais')<x-campo-pais :etiqueta="$label" />@else<label class="block"><span class="campo-etiqueta">{{ $label }}</span><input type="{{ $type }}" name="{{ $name }}" value="{{ old($name) }}" @required($name!=='orcid') class="campo mt-2"></label>@endif@endforeach
                        </fieldset>
                    </div>
                @endif

                <div data-paso>
                    <fieldset class="tarjeta grid gap-5 p-7 md:grid-cols-2 md:p-8"><legend class="mb-5 float-none text-2xl font-semibold text-navy-900">Manuscrito</legend>
                        <label><span class="campo-etiqueta">Tipo de contribución</span><select name="tipo_contribucion" required class="campo mt-2"><option value="">Selecciona</option>@foreach(\App\Models\RevistaEnvio::TIPOS as $value=>$label)<option value="{{ $value }}" @selected(old('tipo_contribucion')===$value)>{{ $label }}</option>@endforeach</select></label>
                        <label><span class="campo-etiqueta">Línea de investigación</span><select name="revista_linea_investigacion_id" required class="campo mt-2"><option value="">Selecciona</option>@foreach($lineas as $linea)<option value="{{ $linea->id }}" @selected(old('revista_linea_investigacion_id')==$linea->id)>{{ $linea->nombre }}</option>@endforeach</select></label>
                        <label class="md:col-span-2"><span class="campo-etiqueta">Título (máximo 15 palabras)</span><input name="titulo" value="{{ old('titulo') }}" required maxlength="255" class="campo mt-2"></label>
                        <label class="md:col-span-2"><span class="campo-etiqueta">Resumen (máximo 200 palabras)</span><textarea name="resumen" required rows="7" class="campo mt-2">{{ old('resumen') }}</textarea></label>
                        @for($i=0;$i<3;$i++)<label><span class="campo-etiqueta">Coautor {{ $i+1 }} (opcional)</span><input name="coautores[]" value="{{ old('coautores.'.$i) }}" class="campo mt-2"></label>@endfor
                    </fieldset>
                </div>

                <div data-paso>
                    <fieldset class="tarjeta grid gap-5 p-7 md:grid-cols-2 md:p-8"><legend class="mb-5 float-none text-2xl font-semibold text-navy-900">Archivos requeridos</legend>
                        @foreach([['manuscrito','Manuscrito DOCX','.docx'],['carta','Carta DOCX o PDF','.docx,.pdf'],['declaracion','Declaración DOCX o PDF','.docx,.pdf'],['constancia_estilo','Constancia de estilo PDF','.pdf']] as [$name,$label,$accept])<label><span class="campo-etiqueta">{{ $label }}</span><input type="file" name="{{ $name }}" accept="{{ $accept }}" required class="campo-archivo mt-2"></label>@endforeach
                    </fieldset>
                </div>

                <div data-paso>
                    <fieldset class="tarjeta p-7 md:p-8"><legend class="mb-5 float-none text-2xl font-semibold text-navy-900">Revisión y envío</legend>
                        {{-- El repaso lo escribe el guion leyendo los campos ya
                             rellenados: sin JavaScript no hay nada que repasar
                             porque el autor tiene el formulario entero delante. --}}
                        <div data-repaso hidden></div>
                        <label class="mt-6 flex gap-3"><input type="checkbox" name="consentimiento" value="1" required class="mt-1"><span class="text-sm leading-relaxed">Declaro que he leído las normas y autorizo el tratamiento de mis datos para gestionar este envío editorial.</span></label>
                    </fieldset>
                </div>

                {{-- «Enviar manuscrito» está escrito aquí, no lo pinta el guion:
                     sin JavaScript tiene que quedar el botón al final del
                     formulario largo. Los dos de moverse entre pasos sí nacen
                     ocultos, porque sin guion no hay pasos entre los que ir. --}}
                <div class="pasos-botonera" data-botonera-pasos>
                    <button type="button" class="btn btn-ghost" data-paso-atras hidden>Atrás</button>
                    <button type="button" class="btn btn-primary" data-paso-siguiente hidden>Continuar</button>
                    <button class="btn btn-primary" type="submit" data-paso-enviar>Enviar manuscrito</button>
                </div>
            </form>

            @if($conCuentas)
                {{-- Con cuentas, la corrección se manda desde el expediente del
                     propio manuscrito: allí ya se sabe quién eres y cuál es. El
                     formulario de código y correo sobraba —era pedir que te
                     identificaras dos veces— y además invitaba a teclear un
                     código que ya no hace falta guardar. --}}
                <aside id="correccion" class="tarjeta h-fit p-7">
                    <h2 class="text-2xl">Enviar una corrección</h2>
                    <p class="mt-3 leading-relaxed text-stone-600">
                        Si el equipo editorial ha observado tu manuscrito, encontrarás el botón para subir tu versión
                        corregida en su expediente. No necesitas ningún código.
                    </p>
                    <a class="btn btn-ghost mt-6 w-full" href="{{ route('revista.autor.mis-envios') }}" wire:navigate.hover>Ir a mis envíos</a>
                </aside>
            @else
            <aside id="correccion" class="tarjeta h-fit p-7"><h2 class="text-2xl">Enviar corrección</h2><p class="mt-3 text-sm leading-relaxed">Usa el código recibido y el mismo correo institucional.</p><form method="post" action="{{ route('revista.envios.correction') }}" enctype="multipart/form-data" class="mt-6 space-y-4">@csrf<input name="website_correction" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true"><label class="block">Código<input name="codigo_seguimiento" required class="campo mt-2"></label><label class="block">Correo institucional<input type="email" name="email_institucional_correccion" required class="campo mt-2"></label><label class="block">DOCX corregido<input type="file" name="manuscrito_corregido" accept=".docx" required class="campo-archivo mt-2"></label><label class="block">Nota opcional<textarea name="nota_autor" rows="3" class="campo mt-2"></textarea></label>@if($errors->getBag('correccion')->any())<div class="aviso aviso-error" role="alert" tabindex="-1" x-data x-init="$el.focus()"><p class="text-sm font-semibold">Revisa la corrección:</p><ul class="mt-2 list-disc pl-5 text-sm">@foreach($errors->getBag('correccion')->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif<button class="btn btn-ghost w-full" type="submit">Enviar corrección</button></form></aside>
            @endif
        </div>
    @endif
</section>
@endsection
