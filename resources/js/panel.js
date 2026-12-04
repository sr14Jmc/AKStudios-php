/**
 * Componentes Alpine del panel:
 * - convertForm: vista previa del total al convertir una cotización en reserva;
 * - staffQuoteBuilder: armador de cotizaciones con 1 a 4 alternativas,
 *   búsqueda de clientes y total en vivo;
 * - directReservation: registrar una contratación directa con saldo en vivo.
 *
 * Los totales que se muestran aquí son una vista previa con la misma regla
 * que Domain\Pricing; el servidor recalcula todo con el catálogo y es la
 * autoridad. Traslado de ConvertQuoteForm.tsx, QuoteBuilder.tsx y
 * OptionEditor.tsx de la versión React.
 */
import { money } from './requests';

/** Texto en soles → céntimos (null si no se entiende). Igual que Money::parseInput. */
export function parseSoles(text) {
    const clean = String(text ?? '').trim().replace(/^S\/\s*/i, '').replace(/,/g, '');
    const m = clean.match(/^(\d+)(?:\.(\d{1,2}))?$/);
    if (!m) return null;
    return Number(m[1]) * 100 + Number((m[2] ?? '').padEnd(2, '0'));
}

/**
 * Desglose con la regla de Domain\Pricing; null si el descuento supera el
 * precio base (el servidor lo rechaza igual).
 */
function calculate(base, extras, discount, surcharge, depositPercent) {
    const extrasTotal = extras.reduce((sum, e) => sum + e.unitPriceCents * e.quantity, 0);
    const subtotal = base + extrasTotal;
    if (discount > subtotal) return null;
    const total = subtotal - discount + surcharge;
    const deposit = Math.floor((total * depositPercent * 2 + 100) / 200);
    return { extrasTotal, discount, total, deposit, depositPercent, balance: total - deposit };
}

/** "Convertir en reserva": `options` con id, extras, precio, descuento y adelanto. */
function convertForm(config) {
    const first = config.options.find((o) => o.id === config.optionId) ?? config.options[0];
    return {
        options: config.options,
        optionId: first.id,
        base: '',
        discount: '',
        surcharge: '',
        deposit: String(first.depositPercent),
        kept: first.extras.map((e) => e.id),
        override: Boolean(config.override),
        money,

        get option() {
            return this.options.find((o) => o.id === this.optionId) ?? this.options[0];
        },
        get isCustom() {
            return this.option.packagePriceCents === null;
        },
        /** Al cambiar de alternativa se reinician sus extras y su adelanto. */
        choose(id) {
            this.optionId = id;
            this.kept = this.option.extras.map((e) => e.id);
            this.deposit = String(this.option.depositPercent);
        },
        get preview() {
            const base = this.isCustom ? (parseSoles(this.base) ?? 0) : this.option.packagePriceCents;
            const extras = this.option.extras.filter((e) => this.kept.includes(e.id));
            const percent = Math.min(100, Math.max(0, Number(this.deposit) || 0));
            return calculate(base, extras, this.option.discountCents + (parseSoles(this.discount) ?? 0), parseSoles(this.surcharge) ?? 0, percent);
        },
    };
}

const LABELS = ['Opción 1', 'Opción 2', 'Opción 3', 'Opción 4'];
let counter = 0;

/** Alternativa vacía (o copia de los datos que vuelven tras un error). */
function draft(index, data = {}) {
    counter += 1;
    return {
        key: `d${counter}`,
        label: data.label ?? LABELS[index] ?? `Opción ${index + 1}`,
        packageId: data.packageId ?? '',
        customName: data.customName ?? '',
        customPrice: data.customPrice ?? '',
        customDeliverables: data.customDeliverables ?? '',
        extras: Object.fromEntries(Object.entries(data.extras ?? {}).map(([id, q]) => [id, Number(q) || 0])),
        discount: data.discount ?? '',
        note: data.note ?? '',
        showExtras: Object.values(data.extras ?? {}).some((q) => Number(q) > 0),
    };
}

/**
 * Armador de cotizaciones del panel. `config`: paquetes y extras (precios en
 * céntimos), cliente preseleccionado, datos que vuelven tras un error,
 * errores por campo y dirección de búsqueda de clientes.
 */
function staffQuoteBuilder(config) {
    const old = config.old ?? {};
    const oldOptions = Object.values(old.options ?? {});
    return {
        max: config.max,
        custom: config.custom,
        packages: config.packages,
        extras: config.extras,
        errors: config.errors ?? {},
        drafts: oldOptions.length ? oldOptions.map((o, i) => draft(i, o)) : [draft(0)],
        mode: old.clientMode ?? 'buscar',
        client: config.client,
        query: '',
        hits: [],
        searched: false,
        money,

        init() {
            watchClientSearch(this, config.searchUrl);
        },

        /** Error del servidor de un campo de la alternativa i (p. ej. "options.1.packageId"). */
        optionError(i, field) {
            return this.errors[`options.${i}.${field}`]?.[0] ?? '';
        },
        add() {
            if (this.drafts.length < this.max) this.drafts.push(draft(this.drafts.length));
        },
        remove(i) {
            if (this.drafts.length > 1) this.drafts.splice(i, 1);
        },
        duplicate(i) {
            if (this.drafts.length >= this.max) return;
            const copy = draft(this.drafts.length, { ...this.drafts[i], extras: { ...this.drafts[i].extras } });
            copy.label = LABELS[this.drafts.length] ?? copy.label;
            this.drafts.splice(i + 1, 0, copy);
        },
        qty(d, extraId) {
            return d.extras[extraId] ?? 0;
        },
        /** Cantidad de un extra entre 0 y 99 (los que no admiten cantidad, 0 o 1). */
        setQty(d, extraId, value) {
            const max = this.extras[extraId]?.allowsQuantity ? 99 : 1;
            d.extras = { ...d.extras, [extraId]: Math.max(0, Math.min(max, value)) };
        },
        chosenCount(d) {
            return Object.values(d.extras).filter((q) => q > 0).length;
        },
        pkg(d) {
            return this.packages[d.packageId] ?? null;
        },
        packageName(d) {
            if (d.packageId === this.custom) return d.customName || 'A medida';
            return this.pkg(d)?.name ?? 'Sin paquete';
        },
        /** Total estimado de una alternativa (null si falta el precio o el descuento es mayor). */
        totals(d) {
            const isCustom = d.packageId === this.custom;
            const base = isCustom ? parseSoles(d.customPrice) : (this.pkg(d)?.priceCents ?? null);
            if (base === null) return null;
            const extras = Object.entries(d.extras)
                .filter(([id, q]) => q > 0 && this.extras[id])
                .map(([id, q]) => ({ unitPriceCents: this.extras[id].unitPriceCents, quantity: q }));
            return calculate(base, extras, parseSoles(d.discount || '0') ?? 0, 0, isCustom ? 50 : (this.pkg(d)?.depositPercent ?? 50));
        },
        discountTooBig(d) {
            const hasBase = d.packageId === this.custom ? parseSoles(d.customPrice) !== null : Boolean(this.pkg(d));
            return hasBase && this.totals(d) === null;
        },
    };
}

/** Encabezados para pedidos JSON del panel (con el token CSRF). */
function jsonHeaders() {
    return { Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '' };
}

/**
 * Sube una foto a la biblioteca. Devuelve { ok: true, asset } o
 * { ok: false, error } con el mensaje del servidor.
 */
export async function uploadMedia(url, file, alt) {
    const form = new FormData();
    form.set('file', file);
    form.set('alt', alt);
    try {
        const res = await fetch(url, { method: 'POST', headers: jsonHeaders(), body: form });
        const body = await res.json().catch(() => ({}));
        if (res.ok) return { ok: true, asset: body };
        if (res.status === 413) return { ok: false, error: 'La foto es demasiado pesada para el servidor.' };
        return { ok: false, error: body.message || 'No se pudo subir la foto.' };
    } catch {
        return { ok: false, error: 'Sin conexión. Inténtalo de nuevo.' };
    }
}

/** Campo de foto de los formularios: subir, elegir de la biblioteca o quitar. */
function imageField(config) {
    return {
        value: config.value,
        message: '',
        pending: false,
        library: null,
        async upload(file) {
            this.message = '';
            this.pending = true;
            const result = await uploadMedia(config.uploadUrl, file, config.label);
            this.pending = false;
            if (result.ok) this.value = result.asset.url;
            else this.message = result.error;
            this.$refs.file.value = '';
        },
        async openLibrary() {
            this.pending = true;
            try {
                const res = await fetch(config.listUrl, { headers: jsonHeaders() });
                this.library = res.ok ? await res.json() : [];
            } catch {
                this.message = 'No se pudo abrir la biblioteca.';
            }
            this.pending = false;
        },
    };
}

/** Biblioteca de fotos: sube varias a la vez, una por una, mostrando el avance. */
function mediaUploader(config) {
    return {
        progress: '',
        errors: [],
        busy: false,
        async upload(files) {
            const list = [...files];
            this.errors = [];
            this.busy = true;
            let done = 0;
            for (const [i, file] of list.entries()) {
                this.progress = `Subiendo ${i + 1} de ${list.length}: ${file.name}`;
                const alt = file.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ');
                const result = await uploadMedia(config.uploadUrl, file, alt);
                if (result.ok) done++;
                else this.errors.push(`${file.name}: ${result.error}`);
            }
            this.progress = '';
            this.busy = false;
            // Si alguna subió, se recarga para verla en la lista.
            if (done > 0 && this.errors.length === 0) window.location.reload();
            else if (done > 0) this.progress = `${done} subidas. Recarga para verlas.`;
        },
    };
}

let rowKey = 0;

/**
 * Textos de la web: todo el contenido en un objeto que se edita con
 * x-model y se envía como JSON. `_k` es una clave interna para las filas que
 * se agregan, quitan o mueven (se descarta al guardar).
 */
function pagesEditor(config) {
    const data = JSON.parse(JSON.stringify(config.data));
    for (const list of [data.process, data.faqs]) list.forEach((row) => (row._k = ++rowKey));
    return {
        data,
        errors: config.errors ?? {},
        sections: config.sections,
        /** Primer error del servidor de un campo ("hero.title", "faqs.2.q"…). */
        err(path) {
            return this.errors[path]?.[0] ?? '';
        },
        /** [nombre, ayuda, tipo de encabezado] de una sección del inicio. */
        info(id) {
            return this.sections[id] ?? [id, '', 'none'];
        },
        /** Mueve una fila una posición arriba (-1) o abajo (+1). */
        move(list, i, dir) {
            const j = i + dir;
            if (j < 0 || j >= list.length) return;
            [list[i], list[j]] = [list[j], list[i]];
        },
        add(list, blank) {
            list.push({ ...blank, _k: ++rowKey });
        },
    };
}

/**
 * Subida de fotos a una galería: varias a la vez (arrastrar o elegir), una
 * por una, con barra de avance. Al terminar recarga para verlas.
 */
/** Lado mayor con el que se suben las fotos de prueba (el servidor las deja en 1800 px). */
const UPLOAD_SIDE = 1800;

/**
 * Achica una foto pesada en el navegador antes de subirla (JPEG de 1800 px,
 * ~0,5 MB en vez de 10-25 MB): la subida es mucho más rápida y no choca con
 * el límite del hosting. Conserva el nombre del archivo (el cliente elige
 * por nombre). Si algo falla o no conviene, devuelve la original.
 */
async function shrinkForUpload(file) {
    try {
        if (file.size < 1.5 * 1024 * 1024 || typeof createImageBitmap !== 'function') return file;
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, UPLOAD_SIDE / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        bitmap.close?.();
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.92));
        return blob && blob.size < file.size ? new File([blob], file.name, { type: 'image/jpeg' }) : file;
    } catch {
        return file;
    }
}

function galleryUploader(config) {
    return {
        kind: config.kind,
        over: false,
        done: 0,
        total: 0,
        errors: [],
        get busy() {
            return this.total > 0;
        },
        async upload(fileList) {
            const files = [...fileList].filter((f) => f.type.startsWith('image/'));
            if (!files.length || this.busy) return;
            this.errors = [];
            this.done = 0;
            this.total = files.length;
            for (const file of files) {
                const form = new FormData();
                form.set('file', this.kind === 'prueba' ? await shrinkForUpload(file) : file);
                form.set('kind', this.kind);
                try {
                    const res = await fetch(config.url, { method: 'POST', headers: jsonHeaders(), body: form });
                    if (!res.ok) {
                        const body = await res.json().catch(() => ({}));
                        this.errors.push(`${file.name}: ${res.status === 413 ? 'demasiado pesada para el servidor.' : body.message || 'no se pudo subir.'}`);
                    }
                } catch {
                    this.errors.push(`${file.name}: sin conexión.`);
                }
                this.done++;
            }
            const ok = this.total - this.errors.length;
            this.total = 0;
            this.$refs.input.value = '';
            if (ok > 0 && this.errors.length === 0) window.location.reload();
        },
    };
}

/**
 * Búsqueda de clientes con una pequeña espera mientras se escribe: llena
 * `hits` y `searched` del componente según su `query`.
 */
function watchClientSearch(component, searchUrl) {
    let timer;
    component.$watch('query', (q) => {
        clearTimeout(timer);
        component.searched = false;
        if (q.trim().length < 2) {
            component.hits = [];
            return;
        }
        timer = setTimeout(async () => {
            try {
                const res = await fetch(`${searchUrl}?q=${encodeURIComponent(q.trim())}`, { headers: { Accept: 'application/json' } });
                component.hits = res.ok ? await res.json() : [];
            } catch {
                component.hits = [];
            }
            component.searched = true;
        }, 300);
    });
}

/**
 * "Registrar contratación": cliente (búsqueda o nuevo), paquetes del
 * servicio elegido (al elegir uno, propone su precio) y el saldo en vivo
 * (precio acordado − adelanto). El servidor vuelve a validar todo.
 */
function directReservation(config) {
    const old = config.old ?? {};
    return {
        packages: config.packages,
        mode: old.clientMode ?? 'buscar',
        client: config.client,
        query: '',
        hits: [],
        searched: false,
        serviceId: old.serviceId ?? '',
        packageId: old.packageId ?? '',
        total: old.total ?? '',
        deposit: old.deposit ?? '',
        status: old.status ?? 'confirmada',
        override: Boolean(old.override),
        money,

        init() {
            watchClientSearch(this, config.searchUrl);
        },
        get servicePackages() {
            return this.packages.filter((p) => p.categoryId === this.serviceId);
        },
        /** Al elegir un paquete se propone su precio (se puede cambiar). */
        choosePackage() {
            const p = this.packages.find((x) => x.id === this.packageId);
            if (p) this.total = (p.priceCents / 100).toFixed(2).replace(/\.00$/, '');
        },
        get totalCents() {
            return parseSoles(this.total);
        },
        get paidCents() {
            return parseSoles(this.deposit) ?? 0;
        },
        get balance() {
            return (this.totalCents ?? 0) - this.paidCents;
        },
    };
}

/** Registra los componentes en Alpine (antes de Alpine.start()). */
export function registerPanelComponents(Alpine) {
    Alpine.data('galleryUploader', galleryUploader);
    Alpine.data('pagesEditor', pagesEditor);
    Alpine.data('imageField', imageField);
    Alpine.data('mediaUploader', mediaUploader);
    Alpine.data('convertForm', convertForm);
    Alpine.data('staffQuoteBuilder', staffQuoteBuilder);
    Alpine.data('directReservation', directReservation);
}
