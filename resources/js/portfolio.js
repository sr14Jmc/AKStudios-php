/**
 * Visor de la galería pública de un trabajo del portafolio
 * (/portafolio/<slug>): abre la foto grande a pantalla completa (solo
 * entonces se descarga), se mueve con flechas, Esc o deslizando, y deja
 * lista la siguiente para que cambie sin esperas.
 */

function photoViewer(config) {
    return {
        photos: config.photos,
        title: config.title,
        index: null,
        loading: false,
        touchX: null,

        get current() {
            return this.index === null ? null : this.photos[this.index];
        },
        show(i) {
            this.loading = true;
            this.index = i;
            document.body.style.overflow = 'hidden';
            this.preload(i + 1);
            this.$nextTick(() => this.$refs.close?.focus());
        },
        close() {
            this.index = null;
            document.body.style.overflow = '';
        },
        go(dir) {
            if (this.index === null) return;
            this.loading = true;
            this.index = (this.index + dir + this.photos.length) % this.photos.length;
            this.preload(this.index + dir);
        },
        /** Descarga por adelantado la foto vecina. */
        preload(i) {
            const p = this.photos[(i + this.photos.length) % this.photos.length];
            if (p) new Image().src = p.full;
        },
        key(e) {
            if (this.index === null) return;
            if (e.key === 'Escape') this.close();
            if (e.key === 'ArrowLeft') this.go(-1);
            if (e.key === 'ArrowRight') this.go(1);
        },
        touchStart(e) {
            this.touchX = e.touches[0]?.clientX ?? null;
        },
        touchEnd(e) {
            const end = e.changedTouches[0]?.clientX;
            if (this.touchX !== null && end !== undefined && Math.abs(end - this.touchX) > 50) this.go(end < this.touchX ? 1 : -1);
            this.touchX = null;
        },
    };
}

/** Registra el componente en Alpine (antes de Alpine.start()). */
export function registerPortfolio(Alpine) {
    Alpine.data('photoViewer', photoViewer);
}
