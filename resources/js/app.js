// Alpine.js viene incluido con Livewire (cargado por @livewireScripts en el layout),
// que también provee la navegación SPA con wire:navigate. Por eso NO importamos
// Alpine por separado: tendríamos dos instancias y Livewire lanzaría un error.

const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// ---- Scroll reveal ----
function initReveal() {
    // El script de la cabecera armó las animaciones antes del primer pintado y
    // dejó un temporizador de seguridad que las desarma si esto no llega a
    // ejecutarse. Marcar aquí es la señal de «ya estoy, no desarmes».
    document.documentElement.dataset.revealListo = '1';
    document.documentElement.classList.add('reveal-armado');

    const els = document.querySelectorAll('.reveal:not(.is-visible)');
    if (!els.length) return;

    if (!('IntersectionObserver' in window) || reduceMotion) {
        els.forEach((el) => el.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        // Se dispara en cuanto asoma un pelo del elemento y algo antes del
        // borde inferior: si se espera al 8 % de un bloque alto, la animación
        // arranca cuando el lector ya lo está mirando y se pierde el efecto.
        { threshold: 0, rootMargin: '0px 0px -12% 0px' }
    );

    els.forEach((el) => {
        // «animationDelay», no «transitionDelay»: la entrada es una animación.
        // Con transición el retardo no hacía nada y los data-reveal-delay del
        // hero —pensados para que el titular entrara antes que los botones—
        // llevaban tiempo sin efecto.
        const delay = el.dataset.revealDelay;
        if (delay) el.style.animationDelay = `${delay}s`;
        observer.observe(el);
    });
}

// ---- Contadores animados ----
function initCounters() {
    const els = document.querySelectorAll('[data-count]');
    if (!els.length) return;

    const animate = (el) => {
        if (el.dataset.counted) return;
        el.dataset.counted = '1';

        const target = parseFloat(el.dataset.count);
        const suffix = el.dataset.countSuffix || '';

        if (reduceMotion) {
            el.textContent = target + suffix;
            return;
        }

        const duration = 1400;
        let startTime = null;
        const easeOut = (t) => 1 - Math.pow(1 - t, 3);

        const tick = (now) => {
            if (startTime === null) startTime = now;
            const progress = Math.min((now - startTime) / duration, 1);
            const value = Math.round(target * easeOut(progress));
            el.textContent = value + suffix;
            if (progress < 1) requestAnimationFrame(tick);
            else el.textContent = target + suffix;
        };
        requestAnimationFrame(tick);
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animate(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.5 }
    );

    els.forEach((el) => observer.observe(el));
}

// ---- Barras del chart: animar crecimiento al entrar en viewport ----
function initBars() {
    const bars = document.querySelectorAll('.bar-grow');
    if (!bars.length || reduceMotion) {
        bars.forEach((b) => b.classList.add('is-visible'));
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.3 }
    );

    bars.forEach((el) => observer.observe(el));
}

// ---- Parallax sutil en la imagen del hero ----
function initParallax() {
    const el = document.querySelector('[data-parallax]');
    if (!el || reduceMotion) return;

    let ticking = false;
    const onScroll = () => {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => {
            const y = window.scrollY;
            if (y < 800) {
                el.style.transform = `translateY(${y * 0.12}px)`;
            }
            ticking = false;
        });
    };

    window.addEventListener('scroll', onScroll, { passive: true });
}

// ---- Alto real de la cabecera ----
// La barra de secciones de la revista se pega justo debajo del menú del sitio.
// Ese menú encoge al hacer scroll (de py-3 a py-1.5), así que un «top» fijo
// dejaría un hueco mientras está alto o taparía la barra cuando ya encogió.
// Aquí se publica su alto real en --alto-barra y la hoja de estilos lo usa.
function initAltoBarra() {
    const cabecera = document.querySelector('header.sticky');
    if (!cabecera) return;

    const publicar = () => {
        const alto = Math.round(cabecera.getBoundingClientRect().height);
        if (alto > 0) document.documentElement.style.setProperty('--alto-barra', `${alto}px`);
    };

    publicar();

    // ResizeObserver y no un listener de scroll: el alto cambia por una
    // transición de CSS, y el observador avisa cuando de verdad ha cambiado en
    // vez de en cada píxel de desplazamiento.
    if ('ResizeObserver' in window) {
        new ResizeObserver(publicar).observe(cabecera);
    } else {
        window.addEventListener('resize', publicar, { passive: true });
    }
}

function initAnimations() {
    initFormularioPasos();
    initAltoBarra();
    initReveal();
    initCounters();
    initBars();
    initParallax();
    initFoco();
}

// wire:navigate reemplaza los atributos de <html> con los que manda el servidor,
// que siempre incluyen «sin-js». Sin esto, a partir de la primera navegación el
// portal se comportaría como si no hubiera JavaScript: el botón de menú móvil
// desaparecía y salía en su lugar la tira de enlaces de respaldo.
function marcarConJs() {
    document.documentElement.classList.remove('sin-js');
}

// ---- Formulario por pasos ----
// Mejora progresiva pura: el formulario ya está entero en el documento y es un
// POST normal. Esto solo esconde los pasos que no tocan, valida el que está a
// la vista antes de dejar pasar al siguiente y escribe el repaso final. Si este
// guion no llega a correr, no se esconde nada y queda el formulario largo de
// siempre, que funciona igual.
// Los formularios ya enganchados. Se lleva en un WeakSet y NO en un atributo
// del DOM a propósito: wire:navigate guarda una copia del HTML al salir de la
// página y la restaura al volver atrás, con los atributos que hubiera puesto el
// guion pero sin ninguno de sus escuchadores. Con una marca en el DOM, el
// formulario restaurado se daba por enganchado y se quedaba clavado en su paso,
// con los botones muertos. Un WeakSet guarda el elemento, y el restaurado es
// otro elemento, así que se vuelve a enganchar.
const formulariosPorPasos = new WeakSet();

function initFormularioPasos() {
    document.querySelectorAll('form[data-pasos]').forEach((form) => {
        if (formulariosPorPasos.has(form)) return;

        const pasos = [...form.querySelectorAll('[data-paso]')];
        const indicador = form.querySelector('[data-indicador-pasos]');
        const botonera = form.querySelector('[data-botonera-pasos]');
        const atras = form.querySelector('[data-paso-atras]');
        const siguiente = form.querySelector('[data-paso-siguiente]');
        const enviar = form.querySelector('[data-paso-enviar]');
        const repaso = form.querySelector('[data-repaso]');
        const cabecera = form.querySelector('[data-cabecera-pasos]');
        if (pasos.length < 2 || !botonera || !atras || !siguiente) return;

        formulariosPorPasos.add(form);
        const marcas = indicador ? [...indicador.querySelectorAll('.paso')] : [];
        const botones = indicador ? [...indicador.querySelectorAll('[data-ir-al-paso]')] : [];

        let actual = 0;
        // Hasta dónde ha llegado el autor: se puede volver atrás a lo ya visto,
        // pero no saltar hacia delante sin pasar por la validación.
        let maximo = 0;

        const controles = (paso) => [...paso.querySelectorAll('input, select, textarea')];

        const pintar = () => {
            pasos.forEach((paso, i) => paso.classList.toggle('es-paso-actual', i === actual));
            marcas.forEach((marca, i) => {
                marca.classList.toggle('esta-hecho', i < actual);
                marca.classList.toggle('es-actual', i === actual);
                if (i === actual) marca.setAttribute('aria-current', 'step');
                else marca.removeAttribute('aria-current');
            });
            botones.forEach((boton, i) => { boton.disabled = i > maximo; });
            if (cabecera) {
                const nombre = marcas[actual]?.querySelector('.paso-nombre')?.textContent?.trim() ?? '';
                // Solo lo ve quien tiene el índice en números, que es el móvil;
                // en pantalla ancha la hoja de estilos lo esconde. «aria-hidden»
                // porque el índice ya lo dice, y repetirlo sería leerlo dos veces.
                cabecera.textContent = `Paso ${actual + 1} de ${pasos.length} · ${nombre}`;
                cabecera.setAttribute('aria-hidden', 'true');
                cabecera.hidden = false;
            }
            const ultimo = actual === pasos.length - 1;
            // El repaso se rehace aquí y no en irA(): así también sale bien
            // cuando se entra directamente al último paso, que es lo que pasa
            // si el servidor devuelve un error del consentimiento.
            if (ultimo && repaso) escribirRepaso();
            atras.hidden = actual === 0;
            siguiente.hidden = ultimo;
            // «Enviar» solo en el último paso: antes, enviaría el formulario a
            // medio rellenar y el autor no habría visto el repaso.
            if (enviar) enviar.hidden = !ultimo;
        };

        // El navegador ya sabe validar: required, type="email", accept... No se
        // reimplementa nada, solo se le pregunta por los pasos indicados.
        // Devuelve el índice del primer paso que falla, o -1 si están todos bien.
        const primerPasoInvalido = (desde, hasta) => {
            for (let i = desde; i <= hasta; i++) {
                if (controles(pasos[i]).some((campo) => !campo.checkValidity())) return i;
            }
            return -1;
        };

        // El globo del navegador solo se ve si el campo está a la vista, así que
        // esto se llama SIEMPRE después de haber llegado al paso que falla.
        const avisarDelFallo = (indice) => {
            const malo = controles(pasos[indice]).find((campo) => !campo.checkValidity());
            if (malo) malo.reportValidity();
        };

        const irA = (destino, validando = true) => {
            // Al saltar hacia delante por el índice se validan TODOS los pasos
            // que se dejan atrás, no solo el que se está viendo. Si no, bastaba
            // con volver al paso uno, borrar un campo y saltar al final: el
            // envío se quedaba mudo, porque un campo obligatorio escondido no
            // es enfocable y el navegador se niega a enviar sin poder señalarlo.
            if (destino > actual && validando) {
                const falla = primerPasoInvalido(actual, destino - 1);
                if (falla > -1) {
                    if (falla !== actual) irA(falla, false);
                    avisarDelFallo(falla);
                    return;
                }
            }
            actual = Math.max(0, Math.min(destino, pasos.length - 1));
            maximo = Math.max(maximo, actual);
            pintar();
            // Al cambiar de paso el foco se queda donde estaba, que tras pulsar
            // «Continuar» es un botón que ya no dice lo mismo. Se lleva al
            // primer campo del paso nuevo, que es lo que toca rellenar.
            const primero = controles(pasos[actual])[0];
            if (primero) primero.focus({ preventScroll: true });
            // scrollIntoView() dejaría el principio del formulario debajo de la
            // cabecera fija y de la barra de la revista, que juntas se comen
            // unos 125 px: el índice de pasos quedaba tapado justo al cambiar de
            // paso. Y «auto» no es instantáneo, sino «lo que diga el CSS», que
            // aquí es scroll-behavior:smooth; para quien pide menos movimiento
            // hay que decir «instant» con todas las letras.
            const cabeceraFija = document.querySelector('header.sticky');
            const barraSeccion = document.querySelector('.barra-secciones');
            const margen = (cabeceraFija?.offsetHeight ?? 0) + (barraSeccion?.offsetHeight ?? 0) + 16;
            window.scrollTo({
                top: Math.max(0, form.getBoundingClientRect().top + window.scrollY - margen),
                behavior: reduceMotion ? 'instant' : 'smooth',
            });
        };

        // El repaso se arma leyendo las etiquetas ya escritas en el marcado: no
        // hay una segunda lista de campos que mantener al día.
        const escribirRepaso = () => {
            const filas = [];
            pasos.slice(0, -1).forEach((paso) => {
                controles(paso).forEach((campo) => {
                    const etiqueta = campo.closest('label')?.querySelector('.campo-etiqueta')?.textContent?.trim();
                    if (!etiqueta) return;
                    const valor = campo.type === 'file'
                        ? (campo.files[0]?.name ?? '')
                        : (campo.tagName === 'SELECT' ? (campo.selectedOptions[0]?.value ? campo.selectedOptions[0].textContent.trim() : '') : campo.value.trim());
                    if (!valor) return;
                    // Un resumen de 200 palabras convertiría el repaso en otra
                    // pantalla de lectura; se enseña lo justo para reconocerlo.
                    const corto = valor.length > 160 ? valor.slice(0, 160).trimEnd() + '…' : valor;
                    const escapar = (t) => t.replace(/[&<>]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;' })[c]);
                    filas.push('<div class="dato"><dt>' + escapar(etiqueta) + '</dt><dd>' + escapar(corto) + '</dd></div>');
                });
            });
            repaso.innerHTML = filas.length
                ? '<p class="text-sm leading-relaxed text-stone-600">Comprueba que todo esté correcto antes de enviar. Puedes volver a cualquier paso desde los números de arriba.</p><dl class="repaso-lista">' + filas.join('') + '</dl>'
                : '';
            repaso.hidden = !filas.length;
        };

        // Último cinturón: si algo se envía con un campo inválido escondido, se
        // va al paso donde está y se le enseña al autor en vez de no hacer nada.
        form.addEventListener('submit', (evento) => {
            if (form.checkValidity()) {
                // Subir cuatro archivos tarda, y en ese rato es normal volver a
                // pulsar. Sin esto salían dos envíos con dos códigos distintos y
                // el comité tenía que averiguar cuál valía.
                if (enviar) {
                    enviar.disabled = true;
                    // Si la subida se cae por red, el botón tiene que volver:
                    // dejarlo muerto obligaría a recargar y a rellenarlo todo.
                    setTimeout(() => { enviar.disabled = false; }, 15000);
                }
                return;
            }
            evento.preventDefault();
            const falla = primerPasoInvalido(0, pasos.length - 1);
            if (falla > -1) {
                if (falla !== actual) irA(falla, false);
                avisarDelFallo(falla);
            }
        });

        siguiente.addEventListener('click', () => irA(actual + 1));
        atras.addEventListener('click', () => irA(actual - 1, false));
        botones.forEach((boton, i) => boton.addEventListener('click', () => irA(i, i > actual)));

        // Enter en un campo suelto envía el formulario. En un formulario por
        // pasos eso lo mandaría a medio rellenar desde el paso uno, así que
        // antes del último paso Enter avanza en vez de enviar.
        form.addEventListener('keydown', (evento) => {
            if (evento.key !== 'Enter') return;
            // Solo en un campo de texto o en un desplegable. En un botón, Enter
            // es la forma de pulsarlo con el teclado: si se secuestra ahí,
            // «Atrás» avanzaba, y los números del índice tampoco respondían.
            const etiqueta = evento.target.tagName;
            if (etiqueta !== 'INPUT' && etiqueta !== 'SELECT') return;
            if (actual === pasos.length - 1) return;
            evento.preventDefault();
            irA(actual + 1);
        });

        // Si el servidor devolvió errores, el autor aterriza en el paso donde
        // está el primer campo que falla, no en el uno.
        const conError = (form.dataset.camposConError || '').split(',').filter(Boolean);
        let arranque = 0;
        if (conError.length) {
            const indice = pasos.findIndex((paso) => controles(paso).some(
                (campo) => {
                    // Un campo en array se llama «coautores[]» y Laravel devuelve
                    // su error como «coautores.0»: comparar de igual a igual no
                    // casa nunca y el autor aterrizaba en el paso uno.
                    const nombre = campo.name.replace(/\[\]$/, '');
                    return conError.some((clave) => clave === nombre || clave.startsWith(nombre + '.'));
                }
            ));
            if (indice > -1) arranque = indice;
        }

        form.classList.add('pasos-armados');
        maximo = arranque;
        actual = arranque;
        pintar();
    });
}

// ---- Puntero de luz que sigue al ratón sobre las piezas marcadas ----
// Solo alimenta dos variables CSS; quien decide si se ven y cómo es la hoja de
// estilos. Sin JavaScript, o en táctil, la pieza se queda con su foco centrado
// y no pierde nada.
function initFoco() {
    if (reduceMotion || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    document.querySelectorAll('[data-foco]').forEach((el) => {
        /*
         * WeakSet, NO un atributo del DOM. El mismo fallo que se corrigió en el
         * asistente por pasos, que había quedado sin corregir una función más
         * abajo: wire:navigate restaura el HTML tal cual —marcador incluido—
         * pero sin los escuchadores, así que al volver atrás el elemento se
         * daba por armado y quedaba muerto para siempre.
         */
        if (elementosConFoco.has(el)) return;
        elementosConFoco.add(el);
        el.addEventListener('pointermove', (evento) => {
            const caja = el.getBoundingClientRect();
            el.style.setProperty('--foco-x', `${((evento.clientX - caja.left) / caja.width) * 100}%`);
            el.style.setProperty('--foco-y', `${((evento.clientY - caja.top) / caja.height) * 100}%`);
        });
    });
}

document.addEventListener('livewire:navigated', () => {
    marcarConJs();
    initAnimations();
});

document.addEventListener('DOMContentLoaded', () => {
    if (!window.Livewire) initAnimations();
});
