/**
 * Componentes Alpine del panel:
 * - convertForm: vista previa del total al convertir una cotización en reserva;
 * - staffQuoteBuilder: armador de cotizaciones con 1 a 4 alternativas,
 *   búsqueda de clientes y total en vivo.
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
            // Búsqueda de clientes con una pequeña espera mientras se escribe.
            let timer;
            this.$watch('query', (q) => {
                clearTimeout(timer);
                this.searched = false;
                if (q.trim().length < 2) {
                    this.hits = [];
                    return;
                }
                timer = setTimeout(async () => {
                    try {
                        const res = await fetch(`${config.searchUrl}?q=${encodeURIComponent(q.trim())}`, { headers: { Accept: 'application/json' } });
                        this.hits = res.ok ? await res.json() : [];
                    } catch {
                        this.hits = [];
                    }
                    this.searched = true;
                }, 300);
            });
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

/** Registra los componentes en Alpine (antes de Alpine.start()). */
export function registerPanelComponents(Alpine) {
    Alpine.data('convertForm', convertForm);
    Alpine.data('staffQuoteBuilder', staffQuoteBuilder);
}
