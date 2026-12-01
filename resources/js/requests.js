/**
 * Formularios de la web pública con Alpine.js:
 * - quoteBuilder: cotizador de /cotizar (paquete, extras, total en vivo);
 * - bookingForm: calendario + solicitud de /reservar-sesion;
 * - reservationLookup: "Consulta tu reserva".
 *
 * El total que se muestra aquí es solo una estimación: el servidor lo vuelve
 * a calcular con el catálogo de la base (Domain\Pricing) y es la autoridad.
 * Los datos se validan otra vez en el servidor, que responde:
 *   201 { status: "saved", code }            → se guardó
 *   4xx { status: "invalid", message, fields } → se marcan los campos
 * Si el servidor no responde, se ofrece enviar la solicitud por WhatsApp.
 *
 * Traslado de QuoteBuilder.tsx, BookingForm.tsx, BookingCalendar.tsx,
 * ReservationLookup.tsx y SubmitNotice.tsx de la versión React.
 */

const DAYS = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
const MONTHS = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

/** Céntimos → "S/ 950" o "S/ 1,050.50" (igual que Domain\Money::format). */
export function money(cents) {
    const abs = Math.abs(cents);
    const text = (abs / 100).toFixed(abs % 100 !== 0 ? 2 : 0).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return `${cents < 0 ? '−' : ''}S/ ${text}`;
}

/** Porcentaje redondeado al céntimo, con enteros (igual que Money::percentOf). */
function percentOf(cents, percent) {
    return Math.floor((cents * percent * 2 + 100) / 200);
}

/** "2026-07-28" → "martes, 28 de julio de 2026" (sin zonas horarias). */
export function formatDate(date) {
    const [y, m, d] = date.split('-').map(Number);
    const weekday = new Date(Date.UTC(y, m - 1, d)).getUTCDay();
    return `${DAYS[weekday]}, ${d} de ${MONTHS[m - 1]} de ${y}`;
}

/** Igual que formatDate, con mayúscula inicial. */
export function formatDateTitle(date) {
    const text = formatDate(date);
    return text.charAt(0).toUpperCase() + text.slice(1);
}

/** "2026-11" + n meses → "2027-01". */
function addMonths(month, count) {
    const [y, m] = month.split('-').map(Number);
    const total = y * 12 + (m - 1) + count;
    return `${Math.floor(total / 12)}-${String((total % 12) + 1).padStart(2, '0')}`;
}

/** Enlace de WhatsApp con el mensaje ya escrito. */
function whatsappLink(number, message) {
    return `https://wa.me/${number}?text=${encodeURIComponent(message)}`;
}

/** Clave de idempotencia (UUID v4). crypto.randomUUID no existe fuera de https. */
function newKey() {
    if (window.crypto?.randomUUID) return window.crypto.randomUUID();
    const b = window.crypto.getRandomValues(new Uint8Array(16));
    b[6] = (b[6] & 0x0f) | 0x40;
    b[8] = (b[8] & 0x3f) | 0x80;
    const h = [...b].map((x) => x.toString(16).padStart(2, '0')).join('');
    return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
}

/** Número entero de un campo opcional ("" → null). */
function optionalNumber(value) {
    const text = String(value ?? '').trim();
    return text === '' ? null : Number(text);
}

/**
 * Envía JSON al servidor y traduce la respuesta a un resultado para la
 * pantalla: saved | found | invalid (con mensaje y campos) | offline.
 */
export async function send(url, data) {
    let response;
    try {
        response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify(data),
        });
    } catch {
        return { status: 'offline' };
    }
    if (response.status === 429) {
        return { status: 'invalid', message: 'Demasiados intentos seguidos. Espera un minuto e inténtalo de nuevo.', fields: {} };
    }
    if (response.status === 419) {
        return { status: 'invalid', message: 'La página estuvo abierta mucho tiempo. Recárgala e inténtalo de nuevo.', fields: {} };
    }
    const body = await response.json().catch(() => null);
    if (response.ok && body) return body;
    if (body?.status === 'invalid') return { ...body, fields: body.fields ?? {} };
    return { status: 'offline' };
}

/** Lleva la vista a un elemento (suave, respetando el encabezado fijo). */
function scrollToId(id) {
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/**
 * Cotizador. `config`: categorías, paquetes y extras publicados, selección
 * inicial, fecha mínima, WhatsApp principal y dirección de envío.
 */
function quoteBuilder(config) {
    return {
        categoryId: config.categoryId,
        packageId: config.packageId,
        quantities: {},
        errors: {},
        result: null,
        lastRequest: null,
        pending: false,
        key: newKey(),

        get isCustom() {
            return this.packageId === config.customId;
        },
        get selectedPackage() {
            return this.isCustom ? null : (config.packages[this.packageId] ?? null);
        },
        get categoryName() {
            return config.categories[this.categoryId] ?? '';
        },
        get savedCode() {
            return this.result?.status === 'saved' ? this.result.code : null;
        },
        /** Desglose del precio (igual que Domain\Pricing); null en una propuesta a medida. */
        get breakdown() {
            const pkg = this.selectedPackage;
            if (!pkg) return null;
            const extras = Object.entries(this.quantities).reduce((sum, [id, qty]) => sum + (config.extras[id] && qty > 0 ? config.extras[id].price * qty : 0), 0);
            const total = pkg.price + extras;
            const deposit = percentOf(total, pkg.depositPercent);
            return { packagePrice: pkg.price, extras, total, depositPercent: pkg.depositPercent, deposit, balance: total - deposit };
        },
        money,

        /** Cambia de categoría y preselecciona su primer paquete. */
        changeCategory(id) {
            this.categoryId = id;
            this.packageId = config.firstPackage[id] ?? config.customId;
        },
        /** Cantidad de un extra dentro del rango 0–500. */
        setQuantity(id, next) {
            this.quantities = { ...this.quantities, [id]: Math.max(0, Math.min(500, next)) };
        },
        qty(id) {
            return this.quantities[id] ?? 0;
        },

        /** Revisa lo básico en el navegador y envía la solicitud. */
        async submit(form) {
            const f = new FormData(form);
            const get = (k) => String(f.get(k) ?? '').trim();
            const data = {
                packageId: this.packageId,
                categoryId: this.categoryId,
                extras: Object.entries(this.quantities)
                    .filter(([, q]) => q > 0)
                    .map(([extraId, quantity]) => ({ extraId, quantity })),
                eventDate: get('eventDate'),
                eventType: get('eventType'),
                guests: optionalNumber(f.get('guests')),
                location: get('location') || null,
                notes: get('notes') || null,
                fullName: get('fullName'),
                phone: get('phone'),
                email: get('email') || null,
                referralCode: get('referralCode').toUpperCase() || null,
                website: String(f.get('website') ?? ''),
                idempotencyKey: this.key,
            };
            const errors = {};
            if (data.eventType.length < 2) errors.eventType = 'Cuéntanos qué tipo de evento es';
            if (!/^\d{4}-\d{2}-\d{2}$/.test(data.eventDate)) errors.eventDate = 'Elige una fecha válida';
            else if (data.eventDate < config.minDate) errors.eventDate = 'Elige una fecha a partir del día que permite el calendario';
            if (data.fullName.length < 3) errors.fullName = 'Escribe tu nombre completo';
            if (!/^\+?[0-9\s-]{7,20}$/.test(data.phone)) errors.phone = 'Escribe un número de WhatsApp válido';
            if (data.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email)) errors.email = 'Correo no válido';
            if (data.referralCode && !/^AK-\d{4}-\d{3,}$/.test(data.referralCode)) errors.referralCode = 'El código Cliente AK tiene la forma AK-2026-001';
            this.errors = errors;
            if (Object.keys(errors).length) return;

            this.lastRequest = data;
            this.pending = true;
            this.result = await send(config.endpoint, data);
            this.pending = false;
            if (this.result.status === 'invalid') this.errors = this.result.fields ?? {};
        },

        /** Texto de WhatsApp con el detalle; si ya se guardó, empieza con su código. */
        whatsappHref() {
            const d = this.lastRequest;
            if (!d) return '#';
            const pkg = config.packages[d.packageId];
            const lines = [
                this.savedCode ? `Hola AK Studios, envié la cotización ${this.savedCode}:` : 'Hola AK Studios, quiero cotizar:',
                config.categories[d.categoryId] ? `• Servicio: ${config.categories[d.categoryId]}` : null,
                `• Paquete: ${pkg?.name ?? 'Propuesta a medida'}`,
                ...d.extras.map((e) => `• Extra: ${config.extras[e.extraId]?.name ?? e.extraId} × ${e.quantity}`),
                `• Evento: ${d.eventType}`,
                `• Fecha: ${formatDate(d.eventDate)}`,
                d.location ? `• Lugar: ${d.location}` : null,
                d.guests ? `• Invitados aprox.: ${d.guests}` : null,
                this.breakdown ? `• Total estimado: ${money(this.breakdown.total)}` : null,
                '',
                `Nombre: ${d.fullName}`,
                `WhatsApp: ${d.phone}`,
                d.email ? `Correo: ${d.email}` : null,
                d.notes ? `Notas: ${d.notes}` : null,
                d.referralCode ? `Me recomendó: ${d.referralCode}` : null,
            ];
            return whatsappLink(config.whatsapp, lines.filter((l) => l !== null).join('\n'));
        },
    };
}

/** Estilo de cada día del calendario según su estado. */
const DAY_STYLES = {
    disponible: 'border-success/35 bg-success/[0.06] hover:border-success hover:bg-success/15',
    pocos_cupos: 'border-warning/45 bg-warning/10 hover:border-warning hover:bg-warning/20',
    ocupado: 'border-border/50 bg-surface/40 opacity-45',
    bloqueado: 'border-border/50 bg-surface/40 opacity-45',
    no_laborable: 'border-border/50 bg-surface/40 opacity-45',
    fuera_de_plazo: 'border-transparent opacity-30',
};

/**
 * Reserva: calendario de disponibilidad + formulario. `config`: mes inicial
 * (lo arma el servidor), paquetes por servicio, nombres, WhatsApp y direcciones.
 */
function bookingForm(config) {
    return {
        month: config.month,
        loadingMonth: false,
        serviceId: config.serviceId,
        packageId: '',
        voucherCode: '',
        selected: null,
        errors: {},
        result: null,
        lastRequest: null,
        pending: false,
        key: newKey(),

        init() {
            // Al cambiar de servicio se reinicia la elección de paquete.
            // "Canjear vale" vale para cualquier servicio: esa elección se conserva.
            this.$watch('serviceId', () => {
                if (!this.isVoucher) this.packageId = '';
            });
        },

        get servicePackages() {
            return config.packagesByService[this.serviceId] ?? [];
        },
        /** Eligió "Canjear vale" en vez de un paquete: pide el código. */
        get isVoucher() {
            return this.packageId === config.voucherId;
        },
        get savedCode() {
            return this.result?.status === 'saved' ? this.result.code : null;
        },
        get canGoBack() {
            return this.month.month > this.month.today.slice(0, 7);
        },
        get canGoForward() {
            return this.month.month < this.month.maxDate.slice(0, 7);
        },
        /** Celdas vacías antes del día 1 (la semana empieza en lunes). */
        get leading() {
            const [y, m] = this.month.month.split('-').map(Number);
            return (new Date(Date.UTC(y, m - 1, 1)).getUTCDay() + 6) % 7;
        },
        get hasAvailable() {
            return this.month.days.some((d) => this.bookable(d));
        },
        /** Mes de la primera fecha que se puede solicitar. */
        get firstMonth() {
            return this.month.minDate.slice(0, 7);
        },
        get firstMonthName() {
            return MONTHS[Number(this.firstMonth.slice(5)) - 1];
        },
        formatDate,
        formatDateTitle,

        /** Mes visible ± n ("2026-11" → "2026-12"). */
        addMonth(count) {
            return addMonths(this.month.month, count);
        },
        bookable(day) {
            return day.status === 'disponible' || day.status === 'pocos_cupos';
        },
        /** Texto corto bajo el número del día. */
        caption(day) {
            if (day.date === this.selected) return 'Elegido';
            if (day.status === 'disponible') return 'Disponible';
            if (day.status === 'pocos_cupos') return day.remaining === 1 ? 'Último cupo' : 'Pocos cupos';
            if (day.status === 'ocupado') return 'Ocupado';
            return '—';
        },
        dayClass(day) {
            const base = day.date === this.selected
                ? 'scale-[1.04] border-primary bg-primary text-on-primary shadow-[0_10px_30px_-8px_rgba(229,174,47,.7)]'
                : DAY_STYLES[day.status];
            return `${base} ${this.bookable(day) ? 'cursor-pointer' : 'cursor-not-allowed'}`;
        },
        captionClass(day) {
            if (day.date === this.selected) return 'text-on-primary';
            return day.status === 'disponible' ? 'text-success' : day.status === 'pocos_cupos' ? 'text-warning' : 'text-muted';
        },

        /** Carga otro mes desde el servidor. */
        async load(month) {
            this.loadingMonth = true;
            try {
                const response = await fetch(`${config.monthEndpoint}?mes=${month}`, { headers: { Accept: 'application/json' } });
                if (response.ok) this.month = await response.json();
            } catch {
                // Sin conexión: se queda el mes actual.
            }
            this.loadingMonth = false;
        },

        /** Elegir un día lleva al formulario (útil en celular). */
        choose(day) {
            if (!this.bookable(day)) return;
            this.selected = day.date;
            this.errors = { ...this.errors, eventDate: '' };
            if (window.matchMedia('(max-width: 1023px)').matches) scrollToId('datos-reserva');
        },

        async submit(form) {
            if (!this.selected) {
                this.errors = { eventDate: 'Elige un día disponible en el calendario' };
                scrollToId('calendario');
                return;
            }
            const f = new FormData(form);
            const get = (k) => String(f.get(k) ?? '').trim();
            const data = {
                serviceId: this.serviceId,
                packageId: this.packageId || null,
                voucherCode: this.isVoucher ? this.voucherCode.trim().toUpperCase() : null,
                eventDate: this.selected,
                startTime: get('startTime') || null,
                guests: optionalNumber(f.get('guests')),
                location: get('location') || null,
                notes: get('notes') || null,
                referralCode: get('referralCode').toUpperCase() || null,
                fullName: get('fullName'),
                phone: get('phone'),
                email: get('email') || null,
                acceptsTerms: f.get('acceptsTerms') === 'on',
                website: String(f.get('website') ?? ''),
                idempotencyKey: this.key,
            };
            const errors = {};
            if (data.fullName.length < 3) errors.fullName = 'Escribe tu nombre completo';
            if (!/^\+?[0-9\s-]{7,20}$/.test(data.phone)) errors.phone = 'Escribe un número de WhatsApp válido';
            if (data.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email)) errors.email = 'Correo no válido';
            if (!data.serviceId) errors.serviceId = 'Elige un servicio';
            if (this.isVoucher && !/^[A-Z0-9][A-Z0-9 -]{1,38}[A-Z0-9]$/.test(data.voucherCode)) {
                errors.voucherCode = 'Escribe el código de tu vale (letras y números)';
            }
            if (data.referralCode && !/^AK-\d{4}-\d{3,}$/.test(data.referralCode)) errors.referralCode = 'El código Cliente AK tiene la forma AK-2026-001';
            if (!data.acceptsTerms) errors.acceptsTerms = 'Debes aceptar las condiciones para enviar';
            this.errors = errors;
            if (Object.keys(errors).length) return;

            this.lastRequest = data;
            this.pending = true;
            this.result = await send(config.endpoint, data);
            this.pending = false;
            if (this.result.status === 'invalid') this.errors = this.result.fields ?? {};
            // Tras guardar, o si la fecha ya no estaba libre, se actualizan los cupos.
            if (this.result.status === 'saved' || this.errors.eventDate) this.load(this.month.month);
        },

        whatsappHref() {
            const d = this.lastRequest;
            if (!d) return '#';
            const pkg = (config.packagesByService[d.serviceId] ?? []).find((p) => p.id === d.packageId);
            const lines = [
                this.savedCode ? `Hola AK Studios, registré la solicitud de reserva ${this.savedCode}:` : 'Hola AK Studios, quiero solicitar una reserva:',
                `• Servicio: ${config.services[d.serviceId] ?? d.serviceId}`,
                d.voucherCode ? `• Canje de vale: ${d.voucherCode}` : d.packageId ? `• Paquete: ${pkg?.name ?? d.packageId}` : null,
                `• Fecha: ${formatDate(d.eventDate)}${d.startTime ? ` a las ${d.startTime}` : ''}`,
                d.guests ? `• Invitados aprox.: ${d.guests}` : null,
                d.location ? `• Lugar: ${d.location}` : null,
                `Nombre: ${d.fullName}`,
                `WhatsApp: ${d.phone}`,
                d.email ? `Correo: ${d.email}` : null,
                d.notes ? `Idea: ${d.notes}` : null,
                d.referralCode ? `Me recomendó: ${d.referralCode}` : null,
            ];
            return whatsappLink(config.whatsapp, lines.filter(Boolean).join('\n'));
        },
    };
}

/** Etapas que ve el cliente al consultar su reserva, en orden. */
const LOOKUP_STEPS = [
    { status: 'nueva', label: 'Recibida', hint: 'Tu solicitud llegó al estudio.' },
    { status: 'contactada', label: 'Contactada', hint: 'Te escribimos para coordinar.' },
    { status: 'pendiente', label: 'Por confirmar', hint: 'Falta el adelanto o un último detalle.' },
    { status: 'confirmada', label: 'Confirmada', hint: '¡Tu fecha está reservada!' },
    { status: 'finalizada', label: 'Finalizada', hint: 'Gracias por confiar en nosotros.' },
];

/** "Consulta tu reserva": código + WhatsApp → etapa de la solicitud. */
function reservationLookup(config) {
    return {
        steps: LOOKUP_STEPS,
        result: null,
        pending: false,
        formatDateTitle,

        get found() {
            return this.result?.status === 'found' ? this.result.reservation : null;
        },
        get stepIndex() {
            return this.found ? LOOKUP_STEPS.findIndex((s) => s.status === this.found.status) : -1;
        },
        /** Mensaje de error del servidor (primero el del campo, si hay). */
        get errorMessage() {
            if (this.result?.status !== 'invalid') return '';
            const fields = Object.values(this.result.fields ?? {});
            return fields[0] ?? this.result.message;
        },

        async submit(form) {
            const f = new FormData(form);
            this.pending = true;
            this.result = await send(config.endpoint, { code: String(f.get('code') ?? ''), phone: String(f.get('phone') ?? '') });
            this.pending = false;
        },
    };
}

/** Registra los componentes en Alpine (antes de Alpine.start()). */
export function registerRequestForms(Alpine) {
    Alpine.data('quoteBuilder', quoteBuilder);
    Alpine.data('bookingForm', bookingForm);
    Alpine.data('reservationLookup', reservationLookup);
}
