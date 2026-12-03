/**
 * Botones para compartir (promociones y otras páginas): componente Alpine
 * `shareMenu`. Las redes con enlace propio (WhatsApp, Facebook, X, Telegram,
 * correo) van como enlaces normales en el HTML; aquí solo:
 * - native(): botón «Más…»: abre el menú del celular (Instagram, TikTok,
 *   Messenger…). El botón solo aparece si el navegador lo tiene;
 * - copy(): copia el enlace y avisa "¡Enlace copiado!".
 * Lo usa resources/views/components/web/share.blade.php.
 */

function shareMenu(config) {
    return {
        open: false,
        copied: false,
        canNative: typeof navigator !== 'undefined' && typeof navigator.share === 'function',

        /** Menú para compartir del celular (o del sistema). */
        async native() {
            try {
                await navigator.share({ title: config.title, text: config.text, url: config.url });
            } catch {
                /* La persona cerró el menú. */
            }
        },

        async copy() {
            try {
                await navigator.clipboard.writeText(config.url);
                this.copied = true;
                setTimeout(() => (this.copied = false), 2200);
            } catch {
                window.prompt('Copia el enlace:', config.url);
            }
        },
    };
}

export function registerShare(Alpine) {
    Alpine.data('shareMenu', shareMenu);
}
