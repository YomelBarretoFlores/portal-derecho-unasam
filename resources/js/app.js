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

// ---- Puntero de luz que sigue al ratón sobre las piezas marcadas ----
// Solo alimenta dos variables CSS; quien decide si se ven y cómo es la hoja de
// estilos. Sin JavaScript, o en táctil, la pieza se queda con su foco centrado
// y no pierde nada.
function initFoco() {
    if (reduceMotion || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) return;

    document.querySelectorAll('[data-foco]').forEach((el) => {
        if (el.dataset.focoListo) return;
        el.dataset.focoListo = '1';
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
