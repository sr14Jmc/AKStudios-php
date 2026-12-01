/**
 * Galería del cliente (/galeria/<token>):
 * - selección abierta: toca el corazón para elegir; el contador lo confirma
 *   el servidor (SPEC cap. 16.4); barra inferior con el avance y "Enviar mi
 *   selección" (con confirmación: luego queda bloqueada);
 * - enviada o en edición: muestra lo elegido, sin poder cambiarlo;
 * - lista: fotos finales para descargar y el enlace de entrega completa.
 * El visor a pantalla completa se mueve con flechas, Esc o deslizando.
 *
 * Traslado de GalleryClient.tsx.
 */

function clientGallery(config) {
    return {
        open: config.open,
        photos: config.photos,
        picked: new Set(config.photos.filter((p) => p.picked).map((p) => p.id)),
        count: config.photos.filter((p) => p.picked).length,
        limit: config.limit,
        busy: new Set(),
        message: '',
        onlyPicked: false,
        viewer: null,
        confirming: false,
        touchX: null,
        timer: null,

        get shown() {
            return this.onlyPicked ? this.photos.filter((p) => this.picked.has(p.id)) : this.photos;
        },
        isPicked(p) {
            return this.picked.has(p.id);
        },
        src(p) {
            return `${config.photoUrl}/${p.id}`;
        },
        say(text) {
            this.message = text;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => (this.message = ''), 6000);
        },

        /** Marca o desmarca; la pantalla muestra lo que confirmó el servidor. */
        async toggle(p) {
            if (!this.open || this.busy.has(p.id)) return;
            const want = !this.picked.has(p.id);
            this.busy = new Set(this.busy).add(p.id);
            try {
                const res = await fetch(config.pickUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                    },
                    body: JSON.stringify({ photoId: p.id, picked: want }),
                });
                const body = await res.json().catch(() => ({}));
                if (res.status === 401) {
                    window.location.reload();
                    return;
                }
                if (!res.ok) {
                    this.say(body.message || 'No se pudo guardar. Inténtalo de nuevo.');
                    return;
                }
                const next = new Set(this.picked);
                if (body.picked) next.add(p.id);
                else next.delete(p.id);
                this.picked = next;
                this.count = body.count;
                this.message = '';
            } catch {
                this.say('Sin conexión. Revisa tu internet e inténtalo de nuevo.');
            } finally {
                const next = new Set(this.busy);
                next.delete(p.id);
                this.busy = next;
            }
        },

        // ── Visor ──
        show(p) {
            this.viewer = this.photos.indexOf(p);
            document.body.style.overflow = 'hidden';
            this.$nextTick(() => this.$refs.close?.focus());
        },
        close() {
            this.viewer = null;
            document.body.style.overflow = '';
        },
        go(dir) {
            if (this.viewer === null) return;
            this.viewer = (this.viewer + dir + this.photos.length) % this.photos.length;
        },
        get current() {
            return this.viewer === null ? null : this.photos[this.viewer];
        },
        key(e) {
            if (this.viewer === null) return;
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
/**
 * Lista escrita por el cliente (galería con enlace externo), con la misma
 * regla que App\Domain\Galleries::parseSelection: comas o espacios separan,
 * "30-35" o "30 a 35" es un rango, "0012" y "N°12" son "12", lo que no tiene
 * números se ignora. Solo para contar en vivo: el servidor confirma al enviar.
 */
export function parseSelection(text) {
    const normalized = String(text || '').replace(/(\d)\s*(?:-|–|—|\bal?\b|\bhasta\b)\s*(\d)/giu, '$1-$2');
    const items = new Set();
    for (let token of normalized.split(/[\s,;/]+/u)) {
        token = token.replace(/^[.:'"()[\]{}]+|[.:'"()[\]{}]+$/gu, '');
        if (!/\d/.test(token)) continue;
        let m = token.match(/^(?:n[°º.o]?|nro\.?|#)?(\d+)$/iu);
        if (m) {
            items.add(String(parseInt(m[1], 10)));
        } else if ((m = token.match(/^(\d+)-(\d+)$/)) && +m[2] >= +m[1] && +m[2] - +m[1] <= 500) {
            for (let i = +m[1]; i <= +m[2]; i++) items.add(String(i));
        } else {
            items.add(token.slice(0, 80));
        }
        if (items.size >= 3000) break;
    }
    return [...items];
}

/** Formulario de la lista escrita: cuenta en vivo y confirma antes de enviar. */
function writtenSelection(config) {
    return {
        text: config.text || '',
        limit: config.limit,
        confirming: false,
        get items() {
            return parseSelection(this.text);
        },
        get count() {
            return this.items.length;
        },
        get over() {
            return this.limit > 0 && this.count > this.limit;
        },
    };
}

export function registerGallery(Alpine) {
    Alpine.data('clientGallery', clientGallery);
    Alpine.data('writtenSelection', writtenSelection);
}
