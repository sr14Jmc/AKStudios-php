/**
 * JavaScript de la web y del panel:
 * - Alpine.js para lo interactivo (menú del celular, pestañas, cotizador…);
 * - apariciones al hacer scroll (.reveal → .is-visible);
 * - diafragma animado del logo.
 */
import collapse from '@alpinejs/collapse';
import Alpine from 'alpinejs';
import { initApertureLogos } from './aperture';
import { registerGallery } from './gallery';
import { registerNews } from './news';
import { registerPortfolio } from './portfolio';
import { registerPanelComponents } from './panel';
import { registerRequestForms } from './requests';
import { registerShare } from './share';

window.Alpine = Alpine;
Alpine.plugin(collapse);
registerRequestForms(Alpine);
registerPanelComponents(Alpine);
registerGallery(Alpine);
registerPortfolio(Alpine);
registerNews(Alpine);
registerShare(Alpine);

/** Marca como visibles los bloques .reveal cuando entran en pantalla (una sola vez). */
function initReveal() {
    const items = document.querySelectorAll('.reveal');
    if (!('IntersectionObserver' in window)) {
        items.forEach((el) => el.classList.add('is-visible'));
        return;
    }
    const observer = new IntersectionObserver(
        (entries) => {
            for (const entry of entries) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            }
        },
        { rootMargin: '0px 0px -10% 0px' },
    );
    items.forEach((el) => observer.observe(el));
}

document.addEventListener('DOMContentLoaded', () => {
    initReveal();
    initApertureLogos();
});

Alpine.start();
