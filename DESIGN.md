---
name: Derecho UNASAM — Sitio Público
description: Sistema visual editorial-institucional para la Facultad de Derecho y Ciencias Políticas de la UNASAM.
colors:
  navy-900: "#17335c"
  navy-800: "#1d3e6e"
  navy-700: "#234a85"
  navy-600: "#2d529f"
  navy-200: "#c2d5e9"
  navy-50: "#f1f5fa"
  navy-950: "#0f2240"
  granate-800: "#621527"
  granate-900: "#4d1020"
  granate-700: "#752536"
  granate-100: "#f8e6e8"
  granate-50: "#fcf4f5"
  gold-500: "#ae751f"
  gold-400: "#c9a449"
  gold-300: "#dcc179"
  gold-600: "#8a5c18"
  paper: "#faf8f4"
  paper-deep: "#f2ece1"
  surface-white: "#ffffff"
  ink-body: "#57534e"
  ink-muted: "#78716c"
  border-hairline: "#e7e5e4"
  border-strong: "#d6d3d1"
typography:
  display:
    fontFamily: "Bricolage Grotesque, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(2.75rem, 6vw, 5.5rem)"
    fontWeight: 700
    lineHeight: 1.05
    letterSpacing: "-0.04em"
  headline:
    fontFamily: "Bricolage Grotesque, ui-sans-serif, system-ui, sans-serif"
    fontSize: "clamp(1.875rem, 3vw, 2.25rem)"
    fontWeight: 600
    lineHeight: 1.15
    letterSpacing: "-0.01em"
  title:
    fontFamily: "Geist, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 600
    lineHeight: 1.4
    letterSpacing: "-0.02em"
  body:
    fontFamily: "Geist, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.0625rem"
    fontWeight: 400
    lineHeight: 1.6
    letterSpacing: "normal"
  label:
    fontFamily: "Geist, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.2
    letterSpacing: "0.14em"
rounded:
  none: "0px"
  sm: "2px"
  md: "3px"
  lg: "4px"
  full: "9999px"
spacing:
  section-mobile: "5rem"
  section: "6rem"
  section-hero: "7rem"
  gutter: "1.5rem"
components:
  button-primary:
    backgroundColor: "{colors.navy-900}"
    textColor: "{colors.surface-white}"
    rounded: "{rounded.none}"
    padding: "12px 24px"
  button-primary-hover:
    backgroundColor: "{colors.navy-800}"
    textColor: "{colors.surface-white}"
  button-ghost:
    backgroundColor: "transparent"
    textColor: "{colors.navy-900}"
    rounded: "{rounded.none}"
    padding: "12px 24px"
  card:
    backgroundColor: "{colors.surface-white}"
    textColor: "{colors.ink-body}"
    rounded: "{rounded.none}"
    padding: "28px"
  eyebrow:
    textColor: "{colors.navy-700}"
    typography: "{typography.label}"
---

# Design System: Derecho UNASAM — Sitio Público

## 1. Overview

**Creative North Star: "El Tratado Moderno"**

El sistema se comporta como un tratado jurídico contemporáneo: la autoridad la carga la palabra, no el ornamento. Titulares en una grotesca de display (Bricolage Grotesque), grandes y muy apretados; el soporte —cuerpo, navegación, datos— en una grotesca neutra y contemporánea (Geist). Entre ambos, aire, filetes de oro y bandas de color que ordenan la lectura sin gritar. Es la "tradición vigente" del PRODUCT.md hecha superficie: peso institucional con ejecución actual. **La autoridad la ponen el color y la estructura; la tipografía pone la actualidad.**

La densidad es baja y deliberada, pero la página **no es blanca**. La jerarquía se construye con tipografía, espacio y **turno de superficie**: papel, papel hondo, tinta. El dorado aparece como filete —reglas de acento, el guion del antetítulo, la línea superior del botón primario, la greca—; el navy es la estructura de la facultad y el granate la de la revista. El carácter de los componentes es **refinado, no invisible**: la tarjeta se levanta 2 px al pasar por encima y proyecta una sombra corta, para que se lea como objeto y no como párrafo enmarcado.

Este documento describe la tercera versión del sistema. La primera era estrictamente plana —radio 0, cero sombras, fondo blanco de principio a fin— y el resultado, en manos del cliente, fue que la página "no se entendía" y "era todo blanco". La segunda le devolvió el color, las bandas y el relieve corto. La tercera cambia la voz: la serif se leía como tradición y lo que se pedía era una página moderna, así que los titulares pasan a una grotesca de display. Se conservan la geometría casi recta —el cliente la aprobó explícitamente—, la disciplina del dorado y las dos casas de color.

Rechaza explícitamente lo que PRODUCT.md marca como anti-referencias: el **portal gubernamental** recargado y burocrático, el **SaaS genérico** de gradientes y tarjetas con emojis, y lo **recargado/barroco** de dorado excesivo. Si parece una plantilla, falló; si parece una publicación seria, acertó.

**Key Characteristics:**
- Display para la voz, grotesca neutra para el soporte — el contraste es de tamaño y peso, no de familia.
- Geometría casi recta (radio 2-3 px) y elevación corta: la tarjeta se despega del papel, no flota.
- Tres colores del escudo y del logo: navy (facultad), granate (revista), oro (filete).
- Turno de superficies: ninguna página es blanca de arriba abajo.
- Jerarquía por tipografía y espacio, no por tarjetas repetidas.
- Accesible por diseño: contraste alto, foco de teclado visible, reduced-motion.

## 2. Colors

Paleta institucional UNASAM: navy estructural para la facultad, granate para la revista, oro como filete, sobre papel cálido con texto en gris tibio (stone). Los tres colores están **medidos sobre el logo de la revista** (`public/img/revista/logo-derecho-y-cultura.jpg`): navy #00214E en la columna jónica y el wordmark, granate #621527 en la «C» y la greca, oro #AE751F en la balanza y el filete que separa el nombre del subtítulo.

### Primary
- **Navy Institucional** (#17335c, `navy-900`): color estructural principal. Títulos serif, secciones oscuras (hero, estadísticas, footer, topbar a #0f2240), botón primario. Es la identidad de la facultad.
- **Navy Enlace** (#234a85, `navy-700`): texto de acento de alto contraste sobre papel — eyebrows, enlaces, etiquetas de categoría. Sustituye al dorado donde se necesita texto pequeño legible (8.28:1 sobre papel).

### Secondary
- **Granate Revista** (#621527, `granate-800`): la identidad de «Derecho y Cultura». Cabecera de sus páginas, barra de secciones, filetes, enlaces y botón primario **dentro de la revista**. Fuera de ella solo aparece en el bloque que la anuncia desde la portada. Blanco sobre él: 12.68:1.
- **Granate Enlace** (#752536, `granate-700`): texto de acento sobre papel dentro de la revista — antetítulos, enlaces, etiquetas (9.54:1 sobre papel).
- **Dorado Filete** (#ae751f, `gold-500`): el oro del logo. Reglas de acento, guion del antetítulo, línea superior del botón primario, greca. **Nunca como texto pequeño** (3.69:1 sobre papel: no cumple AA, y `AccesibilidadTest` prohíbe la clase `text-gold-500`).
- **Dorado Tinta** (#8a5c18, `gold-600`): variante oscura para cifras editoriales grandes (`.num-editorial`) y donde el dorado necesita acercarse a texto (5.46:1 sobre papel).
- **Dorado Claro** (#dcc179, `gold-300`): solo sobre fondos de tinta — barras del gráfico y eyebrows de cifra en el hero (7.18:1 sobre navy-900; 7.21:1 sobre granate-800).

### Neutral
- **Papel** (#faf8f4): **el lienzo**. Es el fondo del `body`; el sitio ya no arranca en blanco.
- **Papel Hondo** (#f2ece1, `paper-deep`): la segunda superficie, para bandas y paneles que antes iban en `bg-paper` cuando el lienzo era blanco. Es lo que hace que una sección se distinga de la siguiente.
- **Blanco** (#ffffff): reservado a lo que **es una pieza** —tarjetas, formularios, desplegables—, para que se despegue del papel en vez de fundirse con él.
- **Tinta Cuerpo** (#57534e, stone-600): texto de párrafo. Bajo, cálido, alto contraste sobre papel/blanco.
- **Tinta Apoyo** (#78716c, stone-500): subtítulos y texto secundario.
- **Hairline** (#e7e5e4, stone-200 / #d6d3d1, stone-300): bordes y reglas de 1px que estructuran la página.

### Named Rules
**La Regla del Filete Dorado.** El dorado vive en filetes y detalles: reglas de 2 px, subrayados, el guion del antetítulo, la línea superior del botón primario, la greca. Está prohibido como fondo, relleno de botón o masa. Su escasez es lo que lo hace institucional, no barroco.

**La Regla de las Dos Casas.** El navy es la facultad; el granate es la revista. Ninguna página mezcla los dos acentos. Quién manda lo decide **una sola línea**: la clase `tema-revista` en el `<body>` del layout, que reescribe `--acento`, `--acento-suave`, `--acento-fuerte` y `--acento-tenue`. Los componentes leen esas variables y cambian de color solos. Escribir un `text-navy-700` a mano dentro de la revista rompe la regla sin que nada avise: úsese `var(--acento-suave)` o una clase que ya lo haga.

**La Regla del Turno de Superficie.** Dos secciones consecutivas no comparten fondo. El orden natural es papel → papel hondo → tinta (`.banda-tinta` en la facultad, `.banda-revista` en la revista) → papel. Una página entera del mismo color es el defecto que esta versión vino a corregir.

**La Greca.** El motivo escalonado del hombro de la «C» del logo es la mitad «Cultura» del nombre, frente a la columna jónica que representa al Derecho. Se usa **solo en banda fina** (`.greca`, 14 px) cerrando la cabecera de la revista. Nunca como fondo de un texto ni fuera de la revista: es lo que distingue de un vistazo una página de la publicación de una página de la facultad.

**La Regla del 55 % sobre Navy.** El texto blanco con opacidad sobre los navy de marca no baja del 55 %. Medido sobre `navy-900` (#17335c): 40 % → 3.36:1, 45 % → 3.83:1, 50 % → 4.37:1 (incumplen AA); 55 % → 4.94:1, 60 % → 5.56:1 (cumplen). Sobre `navy-950`, 45 % → 4.26:1 también incumple. Por debajo del 55 % solo caben elementos decorativos, que van con `aria-hidden` y a los que WCAG pide 3:1 por ser contenido no textual. `AccesibilidadTest` lo vigila por archivo y línea.

**La Regla Navy-No-Negro.** Las secciones oscuras y los títulos usan navy `#17335c`, nunca negro puro. El navy ES la identidad de la facultad; perderlo por "elegancia" es perder la marca.

## 3. Typography

**Display Font:** Bricolage Grotesque (con ui-sans-serif, system-ui, sans-serif)
**Body Font:** Geist (con ui-sans-serif, system-ui, sans-serif)

**Character:** El contraste ya no es serif↔sans, sino **peso y aire**. Bricolage es una grotesca de display con irregularidades deliberadas en las terminales —la cola larga de la «Q», la «a» de una sola pieza—: a 4-6 rem tiene voz propia y no se confunde con la grotesca de sistema de cualquier otro portal. Geist es lo contrario a propósito: neutra, cerrada, con cifras tabulares de serie, que es lo que hace falta en las tablas de la malla, las fichas de docente y el gráfico de matriculados.

Esta pareja sustituye a Fraunces + Plus Jakarta Sans, que duraron una revisión: la serif hacía leer la página como tradición cuando lo que se pedía era que se leyera como actual.

**Los titulares van apretados.** `h1`/`h2` llevan `letter-spacing: -0.032em` y el hero `-0.04em`. Bricolage viene ya de espaciado corto y a cuerpo de titular necesita todavía menos aire para leerse como un bloque y no como una fila de palabras sueltas. Es el ajuste que separa un titular moderno de un texto grande.

**Aviso: se sirven instancias estáticas.** Bricolage tiene ejes variables (`opsz`, `wdth`), pero Bunny Fonts entrega pesos fijos. Escribir `font-variation-settings` aquí no hace nada: no falla, simplemente se ignora, que es peor porque parece que funciona.

### Hierarchy
- **Display** (Bricolage Grotesque, 800, `clamp(2.75rem, 6vw, 5.5rem)`, lh 1.05, ls -0.015em): titular del hero. Protagonista, dramático pero con aire.
- **Headline** (Bricolage Grotesque, 700, `clamp(1.875rem, 3vw, 2.25rem)`, lh 1.15): títulos de sección (h2) e internos. Serif, peso editorial.
- **Title** (Geist, 600, 1.125rem, ls -0.02em): subtítulos (h3/h4). En sans, a propósito, para marcar jerarquía frente a los títulos serif.
- **Body** (Geist, 400, 1.0625rem, lh 1.6): párrafos en tinta stone-600. Largo de línea acotado a 65–75ch.
- **Label / Eyebrow** (Geist, 600, 0.75rem, mayúsculas, tracking 0.14em, color `var(--acento-suave)`): antetítulos y etiquetas. `.eyebrow` antepone un guion de oro de 2 px con `::before`, para que ninguna sección empiece en seco.

### Named Rules
**La Regla de las Dos Familias.** Títulos h1/h2 SIEMPRE en la familia de display (`font-display`); subtítulos h3/h4 y todo el cuerpo/UI en Geist. La utilidad `font-serif` sigue existiendo por compatibilidad y apunta al mismo display a propósito: si el token desapareciera, Tailwind resolvería esos usos contra Times y el titular cambiaría de letra sin que nada avisara.

**La Regla del Eyebrow Navy.** El antetítulo va en navy-700, no en dorado: el dorado claro (#a4894a/`gold-500`) no alcanza 4.5:1 en texto pequeño. Legibilidad antes que decoración.

## 4. Elevation

Sistema **de relieve corto**. El orden lo siguen transmitiendo las reglas finas de 1px y el turno de superficies (papel, papel hondo, tinta), pero la profundidad ya no es cero: `--shadow-card` da a cada pieza una sombra de 1-2 px y `--shadow-card-xl` la levanta al pasar por encima, con 2 px de `translateY`. El listón es que la sombra **se note al pasar el dedo por encima y no antes**: nada de halos difusos de 40 px ni de tarjetas flotando en reposo.

### Shadow Vocabulary
- **Hairline reposo** (`box-shadow: 0 1px 0 rgba(26,26,26,0.06)`): línea inferior sutil; única "sombra" admitida, equivalente a un borde.
- **Hairline énfasis** (`0 1px 0 rgba(26,26,26,0.10)` / `0.12`): variantes apenas más marcadas para nav fijo o paneles; siguen siendo líneas, no volumen.

### Named Rules
**La Regla Plana.** Las superficies son planas en reposo y en hover. Una tarjeta no se "levanta": su borde se oscurece a navy-900. Prohibido `translateY` en hover, sombras difusas o glassmorphism decorativo.

## 5. Components

Carácter general: **refinado y discreto**. Geometría recta, micro-transiciones de color (0.2–0.25s, `cubic-bezier(0.16, 1, 0.3, 1)`), realce por borde y color, nunca por movimiento.

### Buttons
- **Shape:** esquinas casi rectas (radio 3 px).
- **Primary:** fondo navy-900 (#17335c), texto blanco, padding 12px 24px. Hover → navy-800 (#1d3e6e); el texto blanco siempre mantiene ≥10:1.
- **Ghost:** transparente, texto navy-900, borde 1px stone-300; hover refuerza el borde a navy-900. Sin cambio de fondo ni movimiento.
- **Sobre fondos oscuros:** `light` (fondo blanco, texto navy) y `ghost-light` (borde blanco/30, hover bg blanco/10).
- **Hover / Focus:** transición solo de color; foco de teclado con outline 2px (navy-600 sobre claro, blanco sobre navy). El anillo blanco cubre enlaces **y botones** sobre navy: navy-600 sobre navy-950 rinde 2.13:1, por debajo del 3:1 que WCAG exige a un indicador de foco.

### Cards / Containers
- **Corner Style:** casi rectas (radio 3 px).
- **Background:** blanco sobre secciones de papel.
- **Shadow Strategy:** ninguna (ver Elevation). Borde 1px stone-200 en reposo.
- **Hover:** el borde pasa a navy-900 (`.card-hover`); sin elevación.
- **Internal Padding:** 24–28px.

### Inputs / Fields
- **Style:** borde 1px stone-300, fondo blanco, esquinas rectas.
- **Focus:** borde navy-700 + anillo `ring-2 ring-navy-700/10`.

### Navigation
- **Arquitectura:** agrupada por audiencia —**La Facultad · El Programa · Actualidad · Transparencia**, más **Revista** suelta—, no por organigrama ni por tipo de documento. Vive en `App\Support\Navegacion`, fuente única que alimenta el menú, el pie y las migas de pan: sin ella cada superficie acababa nombrando los mismos contenidos de forma distinta. El pie se **genera** desde ahí, no se escribe a mano.
- **La Facultad y El Programa son cosas distintas.** El portal oficial de la UNASAM publica dos sitios, con misión, visión, objetivos, organigrama y documentos propios de cada uno. Nuestro contenido es hoy casi todo del Programa; «La Facultad» solo lleva lo que de verdad es suyo. Un grupo corto y cierto vale más que uno lleno y equivocado.
- **Punto de corte `xl` (1280 px), no `lg`.** Medido: la barra completa ocupa 1179 px y a 1024 se salía 203 px. Entre 1024 y 1279 manda el plegable.
- **Buscador:** enlace con lupa, no panel plegable. Funciona sin JavaScript y no añade estado a una barra que ya gestiona cuatro desplegables.
- **Style:** barra fija sobre fondo blanco/papel; al hacer scroll gana fondo translúcido (`bg-white/80 backdrop-blur`) + hairline inferior (sin sombra).
- **Dropdowns:** panel curvo, borde 1px, accesible por teclado (focus/Escape). A partir de **siete** entradas se parte en dos columnas.
- **Mobile:** menú desplegable que cierra al navegar; toggle con `aria-expanded`. El grupo de la página actual llega **ya abierto**.

#### Estado activo y hover

El estado es una **pastilla**, no un subrayado. Primero fue un filete dorado bajo el enlace; el cliente lo rechazó —«que no sea una simple línea, sino que se coloree o contornee todo»— señalando la barra de secciones de la revista. Cinco clases, todas en `app.css`: `.enlace-nav`, `.grupo-nav`, `.opcion-menu`, y en móvil `.grupo-movil` / `.enlace-movil` / `.opcion-movil`. El modificador es `.esta-activo`.

| Estado | Fondo | Texto | Peso |
|---|---|---|---|
| Reposo | — | navy-800 | 500 |
| Hover / foco / grupo abierto | `var(--acento-tenue)` | `var(--acento)` | 500 |
| **Activo** | `var(--acento)` | blanco | 600 |
| Grupo que contiene al activo (solo móvil) | `var(--acento-tenue)` | `var(--acento)` | 600 |

**La Regla de la Pastilla Única.** En la barra solo puede haber **una** pieza rellena de acento, y es la sección en curso. Por eso el enlace «Portal UNASAM» pasó de `btn-primary` a `btn-ghost`: dos pastillas llenas se leen como hermanas y rellenarse deja de significar «estás aquí». Cualquier CTA que se añada a la cabecera va en fantasma.

**El grupo no se rellena en móvil.** Relleno el grupo y relleno la entrada de dentro quedaban dos bloques sólidos apilados y el segundo no añadía nada: que el grupo contiene a la página activa ya se ve porque llega abierto. El grupo se tiñe; la página se rellena.

**El acento manda, no el navy.** El color sale de `var(--acento)`, así que dentro de la revista la pastilla es **granate** —y encaja con la propia barra de la revista, que queda justo debajo— y en el resto del sitio es **navy**. Es la Regla de las Dos Casas aplicada a la navegación.

**El dorado desaparece de la navegación.** Al pasar a pastilla llena ya no hay filete ni barra lateral. El dorado sigue vivo en la cabecera de la revista y en el resto del sitio; aquí estorbaba.

#### El panel: escarcha, no cristal líquido

El panel del desplegable lleva `.panel-menu`: blanco al **90 %** con `backdrop-filter: blur(22px) saturate(180%)` y un filo claro en el borde superior. Se queda deliberadamente a medio camino del *liquid glass* de iOS.

La razón está medida, no es una opinión. El panel se abre sobre lo que toque —la fotografía del patio, la banda navy, la banda granate—, y el contraste del texto sobre el fondo más oscuro depende de cuánto blanco quede:

| Opacidad | Contraste sobre el hero | AA (4,5:1) |
|---|---|---|
| 55 % (cristal líquido real) | 2,61:1 | ✗ |
| 65 % | 3,45:1 | ✗ |
| 75 % | 4,44:1 | ✗ por poco |
| 85 % | 5,59:1 | ✓ |
| **90 %** | **6,26:1** | ✓ |
| 100 % (opaco) | 7,67:1 | ✓ |

**La Regla del Cristal Honesto.** La translucidez es la justa para que se note la refracción, nunca la que deja la legibilidad a merced del scroll. Es la misma razón por la que la banda del hero es opaca. El suelo es **85 %**, y `LaRutaActivaSeMarcaTest` lo vigila.

Tres salidas de emergencia, o la escarcha se vuelve gris sucio: sin `backdrop-filter`, con `prefers-reduced-transparency` y en alto contraste forzado, el panel es blanco opaco.

**Ojo con la Capa que Gana.** Nada de este estado puede escribirse como utilidad en la plantilla: en Tailwind v4 `utilities` se emite después de `components`, así que un `hover:bg-stone-100` suelto ganaría por orden de cascada —no por especificidad— y devolvería el activo al gris. Por la misma razón se quitó `w-full` del disparador de grupo en móvil: fijaba el ancho y anulaba el margen negativo, dejando la pastilla del grupo más corta que la de su propia entrada.

### La revista

Se sigue el patrón de **OJS**, que es el que usa la propia UNASAM en [Llalliq](https://revistas.unasam.edu.pe/index.php/llalliq/): cabecera de la publicación, tira de secciones debajo y **columna del autor** a la derecha.

- **Menú de secciones:** `Actual · Archivos · Avisos · Envíos ▾ · Acerca de ▾`. **Cinco entradas visibles para quince destinos.** Tenía ocho, y cuatro de ellas —Políticas editoriales, Normas para autores, Formatos y plantillas, Envíos— contestaban la misma pregunta. Cada grupo responde ahora a una: *qué se publica ahora* (sueltas) · *cómo publico* (Envíos) · *quién es esta revista* (Acerca de).
- **No lleva una entrada «Presentación»:** a la portada de la publicación se vuelve por la cabecera, que hace de *masthead*. Ese es el convenio de OJS y es lo que evita un menú con dos puertas al mismo sitio.

**La Regla de la Sección que Baja de Nivel.** Reagrupar es la operación en la que se pierde una página sin que nadie lo note: baja de nivel, nadie la echa de menos, y sigue publicada y respondiendo 200 sin que se pueda llegar a ella. `LaBarraDeLaRevistaNoPierdeSeccionesTest` enumera las rutas de la revista **desde el enrutador**, no desde una lista escrita a mano, y exige que todas estén en la barra. También fija en cinco las entradas visibles, porque sacar una de su grupo «para que se vea más» es cómo se vuelve a las ocho.
- **Cabecera (`x-revista-hero`):** filete de oro arriba separándola del menú del sitio, logo del panel, monograma «DC» al fondo, greca cerrando por abajo y hasta **tres credenciales** (ISSN, arbitraje, citación, periodicidad — por ese orden, que es el que busca un evaluador de indexación).
- **Tira de secciones (`.barra-secciones`):** va **debajo** de la cabecera —primero se dice en qué publicación se está y luego por dónde moverse— y es pegajosa: al bajar se engancha bajo el menú del sitio, las dos juntas y sin hueco.
- **Columna del autor (`x-revista-lateral`):** resumen de la revista, convocatoria, formatos y plantillas, y el botón de enviar. Es la barra lateral de Llalliq traducida. Todo sale del panel y **cada bloque aparece solo si hay contenido**: sin avisos publicados no se inventa una convocatoria.

**La Regla del Contenido Corto.** Ninguna página de texto de la revista llega a 800 caracteres —indexación 132, privacidad 173, preservación 157, sobre 570, normas 754—. El patrón de referencia para contenido, el índice lateral pegajoso, sería **más largo que el propio texto**: está medido y descartado. Lo que se aplica es lo contrario: cuando el texto baja de 300 caracteres se mete en un **bloque de color** con la greca. Un párrafo suelto en una hoja de 1400 px parece un descuido; el mismo párrafo en granate parece una declaración. Y lo que es rico —el equipo, los formatos, las credenciales— pasa al lado en la **columna del autor** (`x-revista-lateral`). A las páginas legales no se les ofrece una descarga al lado.

**La Regla del Dato que Luce.** Donde hay datos de verdad, se cuentan. El comité científico son **20 miembros, 14 instituciones y 6 países**, y estaba escrito como una lista de nombres con una regla de 1px por persona. Ahora encabeza una banda de cifras con `x-stat`. Es lo primero que mira un evaluador de indexación, y no hay que inventar nada: sale del panel. La concordancia de los rótulos va a mano, porque `Str::plural` pluraliza en inglés.

**Formularios.** El sistema no tenía **ninguna** regla de formulario: los ~30 controles del micrositio se escribían a mano, cuadrados y sin foco propio. Existen `.campo`, `.campo-archivo` y `.campo-etiqueta`. El foco se marca con el acento y un halo, nunca con el contorno del navegador. Y al aplicarlas hay que **quitar del marcado** las utilidades de borde y relleno: la Regla de la Capa que Gana también rige aquí.

**Avisos.** `.aviso` + `.aviso-error` / `.aviso-exito`. El rojo del error es **ladrillo, no vino**: dentro de la revista el acento *es* granate, así que un error en granate oscuro se leería como una caja de acento normal. Es la única excepción a «todo sale del acento», y es deliberada: un error tiene que verse rojo aunque la casa sea granate.

**La Regla del Índice, no del Menú.** Las políticas editoriales son dieciséis y crecerán —los índices piden una nueva cada pocos años; la de inteligencia artificial no existía hace tres—. No van al menú: cuelgan de **Políticas editoriales**, que deja de ser una página de texto y pasa a ser su directorio, agrupado por la pregunta del lector (*Proceso editorial · Ética e integridad · Acceso y derechos · Compromisos del autor*) y con una línea de resumen en cada una. Es lo que hace Llalliq, y existe por la misma razón: dieciséis entradas no caben en un desplegable, ni en dos columnas. Un menú con más de cinco o seis destinos por grupo deja de ser un menú y pasa a ser una lista que nadie lee.

**La Regla de la Política Vacía.** Una política publicada sin texto cuenta como sección **incumplida** ante un evaluador de indexación: entra, no encuentra nada y lo apunta. Por eso `RevistaPolitica` exige `contenido` para publicarse, el índice solo lista las publicadas y una política en borrador devuelve 404. El comando `revista:preparar-politicas` deja las dieciséis **en borrador** con su título, grupo y resumen, para que el comité editorial redacte y publique; no inventa el texto, porque una política de ética es un compromiso que firma la facultad.

**La Regla del Alto Publicado.** La tira se pega con `top: var(--alto-barra)`, y ese valor lo publica el JavaScript midiendo la cabecera real con un `ResizeObserver`. La cabecera encoge al hacer scroll, así que un valor fijo dejaría un hueco o la taparía.

**La Regla de la Ficha Doble.** La portada de la revista sirve su ficha desde la caché pública, que entrega un `stdClass`; las páginas interiores pasan el modelo. Para **pintar** da igual; para **consultar** hace falta el modelo, porque un `stdClass` no tiene `id` ni relaciones. Quien escriba un componente de revista que haga consultas debe resolver la ficha por el servicio, no fiarse de lo que le pasan.

### Hero fotográfico
La portada abre con la fotografía institucional a sangre completa (el patio de la facultad, con el escudo en mosaico y la Cordillera Blanca al fondo), no encajonada a media pantalla. Sobre ella, **dos velos navy**: uno parejo (`navy-950/55`) que garantiza el contraste en cualquier zona de la imagen, y otro direccional (`from-navy-950 via-navy-950/75 to-navy-950/25`) que oscurece el lado del titular sin apagar la imagen entera. Al pie, una banda **opaca** —nunca translúcida— con las últimas publicaciones: su texto baja a 11px y su contraste no puede depender de qué haya detrás.

### Cabecera de la revista
`Derecho y Cultura` es una publicación con identidad propia dentro del sitio: **todas** sus secciones llevan cabecera navy-950 (variante `publication` de `x-page-hero`), frente al papel claro del resto del portal. Es el mismo recurso que emplean Harvard Law Review y Derecho PUCP con su cabecera de color.

### Línea de avance (`.linea-pasos`)
El flujo editorial de la revista no es una lista de seis cosas: es un recorrido. Se dibuja como **pasos numerados sobre un carril** —horizontal desde 768 px, apilado por debajo, y apilado siempre que se use dentro de una columna estrecha (`.linea-pasos-apilada`, porque la media query mira la ventana y no el contenedor)—. Carril por recorrer en **stone-300** neutro, nunca en el tinte del acento: `granate-50` sobre papel no se ve, y una línea de avance invisible no avanza nada. Lo recorrido va macizo en el acento; **dónde está ahora** lleva además un anillo `outline` —no `box-shadow`— para que no tenga que casar con el fondo y sobreviva al contraste forzado, y se dice también con palabras.

Se usa para **avanzar**, no para enumerar: el índice del formulario de envío (`navegable`, cada paso es un botón que devuelve a lo ya visto) y la consulta del autor, cuyos pasos salen de `RevistaEnvio::FASES_PUBLICAS`. En «Envíos» el camino editorial posterior se queda en baldosas justamente para no poner dos líneas numeradas en la misma página.

**El formulario por pasos es mejora progresiva, no una arquitectura.** Los 22 controles viajan enteros en la primera respuesta y se envían con un POST normal; el guion solo esconde los pasos que no tocan y valida con el propio navegador (`checkValidity`) antes de dejar pasar. Sin JavaScript no se esconde nada y queda el formulario largo de siempre, con su botón de enviar escrito en el marcado. En el móvil el índice se queda en números y el nombre del paso se dice una vez, encima.

### Signature: Eyebrow + Accent-line + Cifra editorial
- **Eyebrow** (`.eyebrow`): mayúsculas tracked 0.14em en navy-700. Úsese con cadencia, no sobre cada sección.
- **Accent-line** (`.accent-line`): regla dorada de 1px × 12 — firma del sistema sobre cabeceras de página y columnas de footer.
- **Cifra editorial** (`.num-editorial`): numeración 01/02 en la familia de display, dorado-tinta (gold-600), solo cuando hay una secuencia real. Sobre tinta usa `.num-editorial-claro` (gold-300, 7.18:1), porque el dorado tinta se apaga hasta ser ilegible. Se emplea en la tira de novedades del hero y en la tabla de contenidos del número de la revista.


## 6. Movimiento

El movimiento existe para **explicar el orden de lectura**, no para adornar. Cada sección entra cuando el lector llega a ella, en el orden en que debe leerse, y se queda quieta. Nada se mueve solo, nada se repite en bucle salvo el marquee y la mascota de la portada.

**El inventario completo:**

| Gesto | Dónde | Qué comunica |
|---|---|---|
| `.reveal` (+ `-izq`, `-zoom`) | Cada bloque de la portada | Orden de lectura. El retardo lo pone `data-reveal-delay` o el `.stagger-children`. |
| `.subrayado-vivo` | Bajo cada titular de sección | Cierra el titular. Se dibuja de izquierda a derecha, una sola vez. |
| `.tarjeta::before` | Borde superior de la tarjeta | La pieza es clicable. Sale también en `:focus-within`, no solo al pasar el ratón. |
| `.flecha-avanza` | Flechas de enlace | Dirección: esto lleva a otro sitio. |
| `.foco-luz` | Accesos directos | Seguimiento del puntero. Decorativo y prescindible por definición. |
| `data-parallax` | Fotografía del hero | Profundidad. La foto va más lenta que la página. |
| `.bar-grow` | Gráfico de matriculados | Las cifras crecen; la barra lo cuenta. |
| `[data-count]` | Cifras del hero y de estadísticas | Lo mismo, en número. |

### Named Rules

**La Regla del Seguro.** El scroll-reveal esconde contenido, así que **tiene que poder desarmarse solo**. La clase `reveal-armado` la pone el script en línea de la cabecera antes del primer pintado (si la pusiera app.js habría parpadeo: se vería todo y luego desaparecería) y un temporizador de 1,6 s la retira si app.js nunca marcó `data-reveal-listo`. Sin ese seguro, un bloqueador de scripts o un error de red dejan la portada **en blanco**, y nadie se entera porque en desarrollo app.js siempre carga. `AnimacionesNoDejanLaPaginaEnBlancoTest` vigila las dos piezas y que ninguna regla de CSS esconda `.reveal` fuera de `reveal-armado`.

**La Regla del Retardo en Cascada.** Las entradas se retrasan con `animation-delay`, nunca con `transition-delay`. Son animaciones, no transiciones: con `transition-delay` el retardo se escribe, no falla y no hace nada. Estuvo así lo suficiente como para que los `data-reveal-delay` del hero no sirvieran para nada.

**La Regla de la Pantalla Quieta.** `prefers-reduced-motion: reduce` apaga todo lo de la tabla de arriba con `!important`, incluidos los gestos nuevos. Lo que quede sin apagar se nota justo en quien pidió no notarlo.


### Costuras entre secciones

Las plantillas de referencia casi nunca cortan dos secciones con una línea recta. Aquí hay tres costuras, y cada una resuelve un caso distinto:

| Costura | Dónde | Cómo |
|---|---|---|
| **Esquinas curvas** | Final de la cabecera | `rounded-b-[2.25rem]` sobre la sección. La sección siguiente arranca recta y la curva hace de transición. |
| **Onda** | Entrada y salida de las bandas tintadas | `<x-divisor-ondulado>`. El SVG se pinta FUERA de la sección (`bottom-full` / `top-full`) y se rellena con el color de **esa** sección, no con el de la vecina. |
| **Bloque despegado** | Revista y cifras | El color no llega al borde de la ventana: es un rectángulo de esquinas curvas con papel alrededor. |

**La onda es deliberadamente tendida:** 96 px de alto sobre 1440 de ancho, dos inflexiones. La onda marcada de las plantillas infantiles no encaja en una facultad de Derecho; esta se lee como que el borde no es recto, no como una decoración. La sección que la use debe ser `relative` y **no** llevar `overflow-hidden`, o el divisor queda recortado justo donde tiene que asomar.

### Animación ligada al scroll

`animation-timeline` cambia el reloj de la animación por la posición de la barra de desplazamiento: el gesto ya no dura 600 ms, dura lo que el lector tarde en bajar. Es lo que hace que una página de Framer se sienta pegada al scroll en vez de disparar animaciones sueltas.

| Clase | Qué hace | Timeline |
|---|---|---|
| `.barra-progreso` | Barra de lectura de 3 px | `scroll(root block)` |
| `.zoom-scroll` | La foto del hero crece un 12 % al bajar | `view()` |
| `.hero-se-aparta` | El texto del hero sube y se apaga al salir | `view()`, rango `exit` |
| `.deriva-scroll` | Cenefas que se desplazan en horizontal | `view()` |
| `.deriva-scroll-lenta` | Marcas de agua que flotan en vertical | `view()` |

**La Regla del Adorno Prescindible.** Todo lo ligado al scroll va detrás de `@supports (animation-timeline: view())` **y** de `prefers-reduced-motion: no-preference`, y **ninguno de esos elementos contiene información**. Donde el navegador no lo entiende no hay respaldo ni hace falta: la pieza se queda en su posición final. Por eso la barra de progreso lleva `transform: scaleX(0)` en la clase y no en la animación — sin soporte es invisible, que es exactamente lo correcto, y no una barra de oro completa mintiendo sobre el progreso.

Esto **no sustituye** al scroll-reveal con IntersectionObserver del apartado anterior: aquel decide cuándo aparece contenido real y necesita su seguro. Este solo mueve adornos.

## 7. La piel del sitio

Hubo dos pieles conviviendo durante una revisión: la recta —radios de 2-3 px, botones rectangulares— y la suave, acotada a la portada con una clase `piel-suave` en el `<body>`. La idea era poder abrir las dos en dos pestañas y comparar. El cliente comparó, se quedó con la suave, y el ámbito desapareció: las variables están en el `@theme` y las reglas valen en todas las páginas.

**Qué se tomó de las plantillas de referencia** (Glooma, Eduon, Harbor) y qué no. Se tomó la **forma**: esquinas de 12 a 36 px, píldoras, baldosas de color pastel, botones circulares con flecha, bloques de color separados del borde de la ventana, fotografías redondeadas, costuras onduladas. No se tomó la **gama**: esas plantillas son de una guardería, una plataforma de cursos y una universidad estadounidense. Los tintes pastel (`.baldosa-navy`, `-granate`, `-oro`, `-papel`, `-blanca`) salen de diluir la propia paleta.

### Named Rules

**La Regla de la Tarjeta Curva.** Con radio de 28 px, una barra de acento de lado a lado asoma por fuera de la curva, así que `.tarjeta::before` está desactivada. La señal de «esto es clicable» es el borde teñido más el levantamiento de 2 px. No se arregla con `overflow: hidden`: eso deja un resto curvo de color que parece un error de pintado.

**La Regla del Desplegable.** Un menú desplegable **no** es una `.tarjeta`. Comparte radio y sombra, pero no debe levantarse ni teñirse de acento al pasar el ratón: eso lo hace parecer un destino, cuando es un contenedor de destinos.

**La Regla del Gris que no Llega.** `text-stone-500` da **4,54:1** sobre el papel de la página —pasa AA por los pelos— y **4,11:1** sobre cualquier superficie tintada (`.baldosa-papel`, `bg-paper-deep`, `bg-granate-50`), donde ya no llega al 4,5 que exige AA para texto normal. Como la mayoría de los rótulos secundarios viven precisamente dentro de baldosas y fichas, el gris por defecto de esos rótulos es **`text-stone-600`** (6,58:1 sobre baldosa de papel). `stone-500` queda para texto sobre blanco o papel liso, y nada por debajo de `stone-500` en ningún caso.

Se encontró midiendo, no mirando: eran las migas de pan de todas las páginas, la ficha institucional de la revista, el rótulo de la barra de la revista en móvil y la descripción de todos los estados vacíos. Ninguno se ve «mal»; simplemente no llegan. Medir es la única forma de verlo.

**La Regla de la Capa que Gana.** En Tailwind v4 la capa `utilities` se emite **después** de `components`, así que una utilidad escrita en el marcado gana a una regla de componente por muy específica que sea esta. Consecuencia práctica: **un estado `:hover` definido en `@layer components` no puede sobrescribir una propiedad que la propia vista fija con una utilidad.** Si lo intenta, cambia solo la mitad de lo que pretendía.

Ya pasó una vez: `.group:hover .marco-icono` ponía fondo de acento y glifo blanco, pero las vistas escriben `bg-white/70` en el marcado. El fondo no cambiaba y el glifo sí, así que **el icono desaparecía al pasar el ratón** — blanco sobre blanco, contraste 1:1. No falla nada, se pinta perfectamente y solo se ve mirando. Por eso ese aviso pasó al tamaño, que es lo único que el marcado no fija. `ElIconoNoDesapareceAlPasarElRatonTest` lo vigila.

**La Regla del Degradado Solidario.** Un degradado que difumina el borde de una banda tiene que apuntar al color de **esa banda**, no al del lienzo. Cuando el `body` pasó de blanco a papel y la cabecera interior a papel hondo, el degradado de la fotografía siguió apuntando al papel y dejó una costura vertical a media página en las veinte páginas interiores del sitio.

## 8. Maquetas pendientes de conectar

Tres secciones de la portada existen **solo para decidir si se quedan**. Ninguna debe llegar a producción como está, y las tres lo declaran en la cabecera de su archivo.

| Sección | Qué tiene de real | Qué le falta |
|---|---|---|
| `sections/cierre` | Los enlaces apuntan a páginas que existen. | Titular, párrafo, rótulos de botón y fotografía como campos `home_cierre_*` en Ajustes del sitio, más su entrada en `HomeController::textosInicio()`. |
| `sections/preguntas` | **Las seis respuestas son ciertas**: salen de lo que el portal ya publica (duración, grado, sede, planes vigentes, ficha de la revista, contacto). | Un recurso «Preguntas frecuentes» en el panel —pregunta, respuesta, orden, estado editorial—, como Objetivos o Competencias. |
| `sections/testimonios` | Nada. | Un recurso «Testimonios» y, antes que eso, testimonios reales recogidos por la facultad con permiso de quien los firma. |

**La Regla del Relleno Declarado.** Un texto de relleno que no se distingue del definitivo acaba publicado. Por eso los testimonios llevan nombres que son marcadores explícitos («Nombre de la egresada») en vez de nombres verosímiles —atribuir declaraciones inventadas a personas con nombre y apellido no es un marcador de posición, es una invención— y las dos secciones muestran una etiqueta visible de «Maqueta». La etiqueta es una línea; se quita el día que el contenido sea real.

## 9. Móvil

Auditado a **320 px y 390 px** en las 22 rutas públicas. Ninguna desborda en horizontal: `document.scrollWidth` es igual al ancho de la ventana en las 44 combinaciones.

**Cómo se audita.** El sitio manda `X-Frame-Options: DENY` y `frame-ancestors 'none'`, así que no se puede meter en un iframe para medirlo, y eso está bien: no se debilita la seguridad para poder probar. El procedimiento es capturar el HTML de cada ruta con `curl`, inyectarle un `<base href>` que apunte al servidor real —para que estilos, fuentes e imágenes se sigan sirviendo desde ahí— y servir esas capturas desde un puerto aparte sin cabeceras de enmarcado. Dentro de un iframe de 320 o 390 px las *media queries* evalúan de verdad a ese ancho.

Es medición, no impresión: un desbordamiento de 7 px no se ve en una captura y sí aparece en `scrollWidth`.

### Named Rules

**La Regla del Desbordamiento Silencioso.** `body` lleva `overflow-x: hidden`, así que un elemento que se sale **no produce barra horizontal**: se recorta y no se nota. Eso no lo convierte en inocuo —sigue tiñendo, sigue empujando— y hace que el fallo solo se descubra midiendo. Por eso la auditoría compara `scrollWidth` contra `innerWidth` y no se conforma con «no puedo arrastrar la página».

**La Regla de la Marca que Cede.** La marca de la cabecera no puede llevar `shrink-0` por debajo de `sm`. A 320 px el escudo, el nombre completo y el botón de menú no caben, y si la marca se niega a encogerse, el que se sale es el botón —siete píxeles, en **todas** las páginas del sitio—.

**La Regla del Adorno Acotado.** Una aurora es decorativa y puede medir 30 rem, pero a 320 px eso es más ancho que la pantalla. Llevan `max-width: 85vw` y su sección recorta, salvo que esa sección tenga divisor ondulado: la onda necesita asomar y `overflow-x` no se puede recortar sin recortar también el eje vertical.

**Objetivos táctiles.** Los enlaces sueltos con flecha medían 20 px de alto —la altura de su texto—. Bajo `pointer: coarse` crecen a 44 px con relleno compensado por margen negativo, así que el diseño no se mueve. Las flechas de la tira de novedades pasaron de 34 a 44 px: eran el control más pequeño del sitio y el único modo de pasar de novedad en móvil.


## 10. Do's and Don'ts

### Do:
- **Do** usar navy #17335c como color estructural y dorado solo en trazos de 1px, subrayados y cifras (la "Regla del Trazo Dorado").
- **Do** poner títulos h1/h2 en Bricolage Grotesque y cuerpo/UI en Geist; el salto de peso y tamaño entre las dos es la jerarquía.
- **Do** dejar que el acento lo decida `tema-revista`: escribe `var(--acento)` y la pieza vale para la facultad y para la revista.
- **Do** estructurar con hairlines de 1px y espacio en blanco; superficies planas, borde a navy en hover.
- **Do** verificar contraste ≥4.5:1 (texto) — eyebrow en navy-700, no en dorado claro; cuerpo en stone-600, nunca gris claro "por elegancia".
- **Do** mantener foco de teclado visible y alternativa `prefers-reduced-motion` en toda animación (meta WCAG 2.1 AA).

### Don't:
- **Don't** verse como **portal gubernamental genérico**: menús infinitos, tablas feas, recargado. Curar, no burocratizar.
- **Don't** verse como **SaaS/startup genérico**: gradientes morados, tarjetas con emojis, plantilla tech. (Anti-referencia de PRODUCT.md.)
- **Don't** caer en lo **recargado/barroco**: dorado como masa o fondo, ornamento pesado. El dorado es trazo fino o no es.
- **Don't** usar glassmorphism decorativo, halos difusos ni esquinas de píldora. La elevación permitida es la de los tokens `--shadow-card*` (1-8 px) y el `translateY(-2px)` de `.card-hover`; cualquier otra se escribe a mano y rompe el sistema. Los radios son los del tema (2-4 px): escribir `rounded-2xl` da 6 px, no la caja blanda que sugiere el nombre. `rounded-full` sigue siendo la única excepción.
- **Don't** usar bordes laterales de color (`border-left`/`right` >1px) como acento, ni texto con gradiente (`background-clip: text`).
- **Don't** poner eyebrow ni numeración 01/02 sobre cada sección por reflejo; solo donde hay una secuencia o jerarquía real.
