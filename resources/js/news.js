/**
 * Actualidad AK en la web:
 * - "Me gusta": se marca al instante y se confirma con el servidor (si
 *   falla, vuelve atrás);
 * - compartir: menú del celular (Web Share) o copiar el enlace;
 * - comentarios: se envían para revisión del estudio; el nombre se recuerda
 *   en este navegador para la próxima vez.
 */
import { send } from './requests';

const NAME_KEY = 'ak-comment-name';

function readName() {
    try {
        return localStorage.getItem(NAME_KEY) ?? '';
    } catch {
        return '';
    }
}

function newsArticle(config) {
    return {
        liked: config.liked,
        likes: config.likes,
        likeBusy: false,
        pop: false,
        copied: false,
        // Comentario
        name: readName(),
        body: '',
        errors: {},
        pending: false,
        notice: null,
        failed: null,

        /** Da o quita el Me gusta. */
        async toggleLike() {
            if (this.likeBusy || config.preview) return;
            this.likeBusy = true;
            const before = { liked: this.liked, likes: this.likes };
            this.liked = !this.liked;
            this.likes += this.liked ? 1 : -1;
            if (this.liked) {
                this.pop = true;
                setTimeout(() => (this.pop = false), 450);
            }
            const result = await send(config.likeUrl, {});
            if (typeof result.liked === 'boolean') {
                this.liked = result.liked;
                this.likes = result.count;
            } else {
                Object.assign(this, before);
            }
            this.likeBusy = false;
        },

        /** Comparte con el menú del celular o copia el enlace. */
        async share() {
            if (navigator.share) {
                try {
                    await navigator.share({ title: config.title, text: config.summary, url: config.url });
                } catch {
                    /* La persona cerró el menú. */
                }
                return;
            }
            this.copyLink();
        },
        async copyLink() {
            try {
                await navigator.clipboard.writeText(config.url);
                this.copied = true;
                setTimeout(() => (this.copied = false), 2200);
            } catch {
                window.prompt('Copia el enlace:', config.url);
            }
        },

        /** Envía el comentario para revisión. */
        async submitComment(form) {
            if (config.preview) return;
            const data = { name: this.name.trim(), body: this.body.trim(), website: String(new FormData(form).get('website') ?? '') };
            const errors = {};
            if (data.name.length < 2) errors.name = 'Escribe tu nombre';
            if (data.body.length < 3) errors.body = 'Escribe tu comentario';
            this.errors = errors;
            this.failed = null;
            if (Object.keys(errors).length) return;

            this.pending = true;
            const result = await send(config.commentUrl, data);
            this.pending = false;
            if (result.status === 'saved') {
                try {
                    localStorage.setItem(NAME_KEY, data.name);
                } catch {
                    /* Sin almacenamiento: no pasa nada. */
                }
                this.body = '';
                this.notice = result.message;
            } else if (result.status === 'invalid') {
                this.errors = result.fields ?? {};
                this.failed = Object.keys(this.errors).length ? null : result.message;
            } else {
                this.failed = 'No hay conexión. Revisa tu internet e inténtalo de nuevo.';
            }
        },
    };
}

/** Registra el componente en Alpine (antes de Alpine.start()). */
export function registerNews(Alpine) {
    Alpine.data('newsArticle', newsArticle);
}
