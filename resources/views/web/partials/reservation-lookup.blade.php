{{--
    "Consulta tu reserva": el cliente escribe su código (AK-AAMMDD-NNN) y el
    WhatsApp con el que reservó (completo o sus últimos 4 dígitos), y ve en
    qué etapa está su solicitud; para ver todo, entra a Mi Espacio AK. El
    servidor solo devuelve estado, fecha, servicio y paquete (nunca datos
    personales) y limita los intentos para que no se adivinen códigos.
--}}
@php $input = \App\Support\Ui::INPUT; @endphp
<div x-data="reservationLookup(@js(['endpoint' => route('booking.lookup')]))" class="rounded-[var(--radius-card)] border border-border bg-surface/70 p-5 sm:p-7">
    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-primary">Seguimiento privado</p>
    <h2 class="mt-2 font-display text-2xl font-bold sm:text-3xl">Consulta tu reserva</h2>
    <p class="mt-2 text-sm text-muted">Ingresa el código que recibiste y tu WhatsApp registrado (o solo sus últimos 4 dígitos).</p>

    <form @submit.prevent="submit($el)" novalidate class="mt-5 grid gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
        <div>
            <label for="field-lookupCode" class="mb-2 block text-sm font-medium">Código de reserva</label>
            <input id="field-lookupCode" name="code" placeholder="AK-261030-001" autocapitalize="characters" class="{{ $input }} font-mono uppercase">
        </div>
        <div>
            <label for="field-lookupPhone" class="mb-2 block text-sm font-medium">WhatsApp o últimos 4 dígitos</label>
            <input id="field-lookupPhone" name="phone" type="tel" autocomplete="tel" placeholder="999 999 999" class="{{ $input }}">
        </div>
        <button type="submit" :disabled="pending" class="{{ \App\Support\Ui::button('primary', 'md', 'h-[50px]') }}">
            <x-web.aperture-spinner x-show="pending" x-cloak class="size-4" />
            <x-lucide-search x-show="!pending" class="size-4" aria-hidden="true" />
            <span x-text="pending ? 'Buscando…' : 'Consultar'">Consultar</span>
        </button>
    </form>

    <div aria-live="polite">
        <p x-cloak x-show="errorMessage" x-text="errorMessage" class="mt-4 rounded-xl border border-danger/40 bg-danger/10 p-3 text-sm"></p>
        <p x-cloak x-show="result?.status === 'offline'" class="mt-4 rounded-xl border border-border bg-background/60 p-3 text-sm text-muted">
            La consulta no está disponible en este momento. Escríbenos por WhatsApp con tu código.
        </p>
        <template x-if="found">
            <div class="mt-6 rounded-2xl border border-primary/30 bg-gradient-to-br from-primary/10 to-transparent p-5">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <p class="font-mono text-sm text-primary" x-text="found.code"></p>
                    <p class="text-xs text-muted" x-text="found.serviceName + (found.packageName ? ` · ${found.packageName}` : '')"></p>
                </div>
                <p class="mt-1 font-display text-xl font-bold" x-text="formatDateTitle(found.eventDate)"></p>
                <p x-show="found.status === 'cancelada'" class="mt-4 flex items-center gap-2 text-sm text-danger">
                    <x-lucide-circle-x class="size-5" aria-hidden="true" /> Esta reserva fue cancelada. Si es un error, escríbenos.
                </p>
                <ol x-show="found.status !== 'cancelada'" class="mt-5 grid gap-3 sm:grid-cols-5 sm:gap-2">
                    <template x-for="(step, i) in steps" :key="step.status">
                        <li class="flex items-start gap-3 sm:flex-col sm:items-center sm:text-center">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full border text-xs font-bold" aria-hidden="true"
                                :class="i === stepIndex ? 'border-primary bg-primary text-on-primary shadow-[0_0_0_4px_rgba(229,174,47,.2)]' : (i < stepIndex ? 'border-success bg-success/20 text-success' : 'border-border text-muted')">
                                <x-lucide-check x-show="i < stepIndex" class="size-4" />
                                <span x-show="i >= stepIndex" x-text="i + 1"></span>
                            </span>
                            <span>
                                <span class="block text-sm font-semibold" :class="i === stepIndex ? 'text-primary' : (i < stepIndex ? 'text-text' : 'text-muted')">
                                    <span x-text="step.label"></span><span x-show="i === stepIndex" class="sr-only"> (estado actual)</span>
                                </span>
                                <span x-show="i === stepIndex" class="block text-xs text-muted" x-text="step.hint"></span>
                            </span>
                        </li>
                    </template>
                </ol>
                <a href="{{ route('portal') }}" class="mt-5 inline-flex items-center gap-2 text-sm font-semibold text-primary hover:underline">
                    Ver pagos, galería y más en Mi Espacio AK <x-lucide-arrow-right class="size-4" aria-hidden="true" />
                </a>
            </div>
        </template>
    </div>
</div>
