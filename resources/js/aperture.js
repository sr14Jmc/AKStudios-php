/**
 * Isotipo con el diafragma animado: el obturador se cierra, se abre de par en
 * par y vuelve a su posición, como una cámara al disparar (mismo efecto que
 * la versión React). El HTML lo arma `components/web/aperture-logo.blade.php`;
 * aquí solo se mueve el SVG que tapa el obturador de la imagen.
 *
 * - data-loop: dispara cada pocos segundos (portada). Sin él, al aparecer.
 * - Al pasar el mouse o tocarlo, dispara otra vez.
 * - Con "reducir movimiento" queda quieto.
 */

/** Centro del obturador en el archivo original (1254 × 959 px). */
const CX = 975;
const CY = 576;
/** Abertura en reposo (como en el logo) y abierta del todo. */
const REST = 60;
const WIDE = 112;

/** Fases de un disparo, en segundos. */
const CLOSE = 0.75;
const HOLD = 0.25;
const OPEN = 0.9;
const SETTLE = 1.3;
const SHOT = CLOSE + HOLD + OPEN + SETTLE;
/** Espera entre disparos con data-loop. */
const PAUSE = 6;

const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);
const easeOut = (t) => 1 - (1 - t) ** 3;

/** Abertura a `s` segundos del inicio de un disparo. */
function apertureAt(s) {
    if (s <= 0 || s >= SHOT) return REST;
    if (s < CLOSE) return REST * (1 - easeInOut(s / CLOSE));
    if (s < CLOSE + HOLD) return 0;
    if (s < CLOSE + HOLD + OPEN) return WIDE * easeOut((s - CLOSE - HOLD) / OPEN);
    return WIDE + (REST - WIDE) * easeInOut((s - CLOSE - HOLD - OPEN) / SETTLE);
}

/** Activa la animación de un logo. */
function animate(el) {
    const hole = el.querySelector('[data-hole]');
    const dot = el.querySelector('[data-dot]');
    const blades = el.querySelector('[data-blades]');
    const lines = blades.querySelectorAll('line');
    const loop = el.hasAttribute('data-loop');
    let frame = 0;
    let visible = false;
    let start = null;
    let nextShot = performance.now() + 1200;

    const draw = (h) => {
        hole.setAttribute('r', h.toFixed(2));
        dot.setAttribute('r', Math.min(40, h * 0.53).toFixed(2));
        blades.setAttribute('transform', `rotate(${((REST - h) * 0.45).toFixed(2)} ${CX} ${CY})`);
        lines.forEach((line) => {
            line.setAttribute('x1', (CX + h).toFixed(2));
            line.setAttribute('x2', (CX + h).toFixed(2));
        });
    };

    const tick = (now) => {
        if (start === null && now >= nextShot) start = now;
        if (start !== null) {
            const s = (now - start) / 1000;
            draw(apertureAt(s));
            if (s >= SHOT) {
                start = null;
                nextShot = loop ? now + PAUSE * 1000 : Number.POSITIVE_INFINITY;
            }
        }
        if (visible) frame = requestAnimationFrame(tick);
    };

    // Solo anima mientras se ve en pantalla.
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        cancelAnimationFrame(frame);
        if (visible) frame = requestAnimationFrame(tick);
    }).observe(el);

    const trigger = () => {
        if (start === null) start = performance.now();
    };
    el.addEventListener('pointerenter', trigger);
    el.addEventListener('click', trigger);
}

/** Busca todos los logos animados de la página. */
export function initApertureLogos() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    document.querySelectorAll('[data-aperture]').forEach(animate);
}
