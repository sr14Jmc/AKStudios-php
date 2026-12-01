/**
 * Editor de texto con formato del panel (Actualidad AK), con Trix.
 * Se carga solo en el formulario de publicaciones (no pesa en la web).
 *
 * - Cada Enter empieza un párrafo (<p>) y el título del editor se guarda
 *   como subtítulo (<h2>): el título del artículo es el <h1> de la página.
 * - No se aceptan archivos dentro del texto: las fotos van en la portada y
 *   en la galería de la publicación (así se optimizan).
 * - La barra de botones está escrita en la vista, en español.
 * El servidor vuelve a limpiar todo (App\Support\RichText).
 */
import Trix from 'trix';

Trix.config.blockAttributes.default.tagName = 'p';
Trix.config.blockAttributes.default.breakOnReturn = true;
Trix.config.blockAttributes.heading1.tagName = 'h2';

document.addEventListener('trix-file-accept', (event) => event.preventDefault());

/** Cuenta palabras y minutos de lectura mientras se escribe. */
document.addEventListener('trix-change', (event) => {
    const counter = document.querySelector(`[data-word-count="${event.target.id}"]`);
    if (!counter) return;
    const words = (event.target.editor.getDocument().toString().match(/[\p{L}\p{N}]+/gu) || []).length;
    const minutes = Math.max(1, Math.round(words / 200));
    counter.textContent = words ? `${words} palabras · ${minutes} min de lectura` : '';
});
