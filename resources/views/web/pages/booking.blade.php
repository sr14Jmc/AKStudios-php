{{--
    Reservar sesión (/reservar-sesion), SPEC cap. 10, 11 y 33.7.
    Celular: calendario → formulario → consulta. Escritorio: calendario y
    consulta a la izquierda, formulario a la derecha.
    SOLICITAR no es CONFIRMAR, y el formulario no realiza pagos: el servidor
    vuelve a comprobar la fecha (bloqueos, cupos, anticipación) al registrar.
    Lógica en resources/js/requests.js (bookingForm y reservationLookup).
    Traslado de BookingView.tsx, BookingForm.tsx, BookingCalendar.tsx y ReservationLookup.tsx.
--}}
@extends('layouts.web')

@section('content')
    @php
        $content = app(\App\Services\WebContentService::class);
        $categories = $content->categories();
        $input = \App\Support\Ui::INPUT;
        $config = [
            'month' => $month,
            'serviceId' => $categories->contains('id', $initialServiceId) ? $initialServiceId : '',
            'services' => $categories->pluck('name', 'id'),
            'packagesByService' => $categories->mapWithKeys(fn ($c) => [
                $c->id => $content->packagesOf($c->id)->map(fn ($p) => ['id' => $p->id, 'name' => $p->name])->values(),
            ]),
            'voucherId' => \App\Domain\Vouchers::PACKAGE_ID,
            'whatsapp' => $content->mainWhatsapp(),
            'endpoint' => route('booking.store'),
            'monthEndpoint' => route('booking.month'),
        ];
        $arrow = 'grid size-10 place-items-center rounded-full border border-border transition-colors hover:border-primary hover:text-primary disabled:opacity-30 disabled:hover:border-border disabled:hover:text-text';
    @endphp

    <x-web.page-header :eyebrow="$texts['eyebrow']" :title="$texts['title']" :description="$texts['description']" />

    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8">
        <div x-data="bookingForm(@js($config))" class="grid gap-8 lg:grid-cols-[1.05fr_1fr] lg:items-start">
            {{-- Calendario de disponibilidad --}}
            <div id="calendario" class="min-w-0 scroll-mt-24 lg:col-start-1 lg:row-start-1">
                <div class="rounded-[var(--radius-card)] border border-border bg-surface/70 p-5 sm:p-7">
                    <p class="text-xs font-semibold uppercase tracking-[0.25em] text-primary">Disponibilidad</p>
                    <h2 class="mt-2 font-display text-3xl font-bold sm:text-4xl">Encuentra tu fecha ideal</h2>
                    <p class="mt-2 text-sm text-muted">Elige un día disponible. La fecha quedará solicitada y la confirmará nuestro equipo.</p>

                    <div class="mt-6 flex items-center justify-between">
                        <button type="button" @click="load(addMonth(-1))" :disabled="!canGoBack || loadingMonth" class="{{ $arrow }}" aria-label="Mes anterior">
                            <x-lucide-chevron-left class="size-5" aria-hidden="true" />
                        </button>
                        <p class="flex items-center gap-2 font-display text-xl font-bold sm:text-2xl" aria-live="polite">
                            <span x-text="month.title">{{ $month['title'] }}</span>
                            <x-web.aperture-spinner x-show="loadingMonth" x-cloak class="size-5 text-primary" label="Cargando" />
                        </p>
                        <button type="button" @click="load(addMonth(1))" :disabled="!canGoForward || loadingMonth" class="{{ $arrow }}" aria-label="Mes siguiente">
                            <x-lucide-chevron-right class="size-5" aria-hidden="true" />
                        </button>
                    </div>

                    <div class="mt-5 transition-opacity" :class="loadingMonth && 'opacity-50'">
                        <div class="grid grid-cols-7 gap-1.5 text-center text-xs font-semibold text-muted sm:gap-2" aria-hidden="true">
                            @foreach (['L', 'M', 'M', 'J', 'V', 'S', 'D'] as $weekday)
                                <span class="py-1">{{ $weekday }}</span>
                            @endforeach
                        </div>
                        <div class="mt-1 grid grid-cols-7 gap-1.5 sm:gap-2" role="grid" :aria-label="`Días de ${month.title}`">
                            <template x-for="i in leading" :key="'vacio-' + i">
                                <span aria-hidden="true"></span>
                            </template>
                            <template x-for="day in month.days" :key="day.date">
                                <button type="button" role="gridcell" @click="choose(day)" :disabled="!bookable(day)"
                                    :aria-pressed="day.date === selected" :aria-label="`${formatDate(day.date)}: ${caption(day)}`" :title="`${formatDate(day.date)}: ${caption(day)}`"
                                    :class="dayClass(day)"
                                    class="relative flex aspect-square flex-col items-start justify-between rounded-xl border p-1.5 text-left transition-all sm:aspect-[1/0.95] sm:p-2.5">
                                    <span class="text-sm font-semibold sm:text-base" x-text="Number(day.date.slice(8))"></span>
                                    {{-- En el celular solo un punto de color; desde tablet, el texto. --}}
                                    <span class="hidden text-[10px] leading-tight font-medium sm:block" :class="captionClass(day)" x-text="caption(day)"></span>
                                    <span x-show="bookable(day) && day.date !== selected" class="size-1.5 rounded-full sm:hidden"
                                        :class="day.status === 'disponible' ? 'bg-success' : 'bg-warning'" aria-hidden="true"></span>
                                    <span x-show="day.date === month.today" class="absolute top-1.5 right-1.5 size-1.5 rounded-full bg-primary" aria-hidden="true" title="Hoy"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Anticipación recomendada: solo un aviso, no impide elegir fechas cercanas. --}}
                    <p x-show="month.recommendedNoticeDays > 0" class="mt-4 flex gap-2 rounded-xl border border-primary/30 bg-primary/10 p-3 text-sm">
                        <x-lucide-info class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                        <span>
                            Te recomendamos separar tu fecha con al menos <strong x-text="`${month.recommendedNoticeDays} días de anticipación`"></strong>.<span
                                x-text="selected && selected < month.recommendedFrom
                                    ? ' Elegiste una fecha cercana: puedes enviarla igual y te confirmaremos la disponibilidad lo antes posible.'
                                    : ' Si necesitas una fecha más cercana, puedes solicitarla igual.'"></span>
                        </span>
                    </p>

                    <p x-cloak x-show="!hasAvailable && !loadingMonth" class="mt-4 rounded-xl border border-primary/30 bg-primary/10 p-3 text-sm">
                        <template x-if="firstMonth > month.month">
                            <span>
                                Las sesiones se solicitan con anticipación. La primera fecha disponible es el
                                <strong x-text="formatDate(month.minDate)"></strong>.
                                <button type="button" class="font-semibold text-primary hover:underline" @click="load(firstMonth)" x-text="`Ver ${firstMonthName} →`"></button>
                            </span>
                        </template>
                        <template x-if="firstMonth <= month.month">
                            <span>
                                No quedan fechas disponibles este mes.
                                <button type="button" x-show="canGoForward" class="font-semibold text-primary hover:underline" @click="load(addMonth(1))">Ver el mes siguiente →</button>
                            </span>
                        </template>
                    </p>

                    <ul class="mt-5 flex flex-wrap gap-x-5 gap-y-2 text-xs" aria-label="Leyenda">
                        <li class="flex items-center gap-2 text-success"><span class="size-2.5 rounded-full bg-success" aria-hidden="true"></span> Disponible</li>
                        <li class="flex items-center gap-2 text-warning"><span class="size-2.5 rounded-full bg-warning" aria-hidden="true"></span> Pocos cupos</li>
                        <li class="flex items-center gap-2 text-muted"><span class="size-2.5 rounded-full bg-muted/60" aria-hidden="true"></span> No disponible · Ocupado</li>
                    </ul>
                </div>
            </div>

            {{-- Consulta tu reserva: debajo del calendario en escritorio, al final en el celular --}}
            <div class="order-last min-w-0 lg:order-none lg:col-start-1 lg:row-start-2">
                @include('web.partials.reservation-lookup')
            </div>

            {{-- Formulario de solicitud --}}
            <form id="datos-reserva" @submit.prevent="submit($el)" novalidate
                class="min-w-0 scroll-mt-24 rounded-[var(--radius-card)] border border-border bg-surface/70 p-5 sm:p-7 lg:col-start-2 lg:row-span-2 lg:row-start-1">
                <p class="text-xs font-semibold uppercase tracking-[0.25em] text-primary">Separa tu fecha</p>
                <h2 class="mt-2 font-display text-3xl font-bold sm:text-4xl">Cuéntanos qué deseas crear</h2>
                <p class="mt-2 text-sm text-muted">Completa los datos principales. No se realiza ningún cobro desde este formulario.</p>

                {{-- Fecha elegida en el calendario --}}
                <div class="mt-6">
                    <p class="mb-1.5 text-sm font-medium">Fecha seleccionada *</p>
                    <button type="button" @click="document.getElementById('calendario').scrollIntoView({ behavior: 'smooth', block: 'start' })"
                        :aria-describedby="errors.eventDate ? 'fecha-error' : null"
                        :class="selected ? 'border-primary bg-primary/10' : 'border-border bg-background hover:border-primary/60'"
                        class="flex w-full items-center gap-3 rounded-xl border px-3.5 py-3 text-left transition-colors">
                        <x-lucide-calendar-days class="size-5 shrink-0" ::class="selected ? 'text-primary' : 'text-muted'" aria-hidden="true" />
                        <span :class="selected ? 'font-semibold' : 'text-muted'" x-text="selected ? formatDateTitle(selected) : 'Elige un día en el calendario'">Elige un día en el calendario</span>
                    </button>
                    <p id="fecha-error" x-cloak x-show="errors.eventDate" x-text="errors.eventDate" class="mt-1.5 text-sm text-danger"></p>
                </div>

                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <x-web.field label="Nombre y apellido *" name="fullName">
                        <input id="field-fullName" name="fullName" autocomplete="name" maxlength="120" class="{{ $input }}"
                            :aria-invalid="!!errors.fullName" aria-describedby="field-fullName-error">
                    </x-web.field>
                    <x-web.field label="WhatsApp *" name="phone">
                        <input id="field-phone" name="phone" type="tel" autocomplete="tel" placeholder="999 999 999" class="{{ $input }}"
                            :aria-invalid="!!errors.phone" aria-describedby="field-phone-error">
                    </x-web.field>
                    <x-web.field label="Correo" name="email">
                        <input id="field-email" name="email" type="email" autocomplete="email" class="{{ $input }}"
                            :aria-invalid="!!errors.email" aria-describedby="field-email-error">
                    </x-web.field>
                    <x-web.field label="Servicio *" name="serviceId">
                        <select id="field-serviceId" x-model="serviceId" class="{{ $input }}" :aria-invalid="!!errors.serviceId" aria-describedby="field-serviceId-error">
                            <option value="" disabled>Seleccionar</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </x-web.field>
                    <x-web.field label="Paquete (opcional)" name="packageId">
                        <select id="field-packageId" x-model="packageId" :disabled="!serviceId" class="{{ $input }}">
                            <option value="" x-text="serviceId ? 'Aún no lo sé' : 'Elige primero un servicio'">Elige primero un servicio</option>
                            <template x-for="p in servicePackages" :key="p.id">
                                <option :value="p.id" x-text="p.name"></option>
                            </template>
                            <option x-show="serviceId" value="{{ \App\Domain\Vouchers::PACKAGE_ID }}">Canjear vale</option>
                        </select>
                    </x-web.field>
                    <x-web.field x-cloak x-show="isVoucher" label="Código del vale *" name="voucherCode"
                        hint="Lo verás impreso en tu vale. Lo comprobamos al registrar tu solicitud.">
                        <input id="field-voucherCode" name="voucherCode" x-model="voucherCode" maxlength="{{ \App\Domain\Vouchers::MAX_LENGTH }}"
                            autocapitalize="characters" autocomplete="off" placeholder="Ej.: AK-2026-015" class="{{ $input }} font-mono uppercase"
                            :aria-invalid="!!errors.voucherCode" aria-describedby="field-voucherCode-error">
                    </x-web.field>
                    <x-web.field label="Hora aprox. (opcional)" name="startTime">
                        <select id="field-startTime" name="startTime" class="{{ $input }}">
                            <option value="">Por definir</option>
                            <template x-for="t in month.startTimes" :key="t">
                                <option :value="t" x-text="t"></option>
                            </template>
                        </select>
                    </x-web.field>
                    <x-web.field label="Número aproximado de invitados" name="guests">
                        <input id="field-guests" name="guests" type="number" inputmode="numeric" min="1" max="5000" class="{{ $input }}"
                            :aria-invalid="!!errors.guests" aria-describedby="field-guests-error">
                    </x-web.field>
                    <x-web.field label="Lugar" name="location">
                        <input id="field-location" name="location" maxlength="160" placeholder="Estudio, salón, distrito…" class="{{ $input }}"
                            :aria-invalid="!!errors.location" aria-describedby="field-location-error">
                    </x-web.field>
                    <x-web.field label="Cuéntanos tu idea" name="notes" class="sm:col-span-2">
                        <textarea id="field-notes" name="notes" rows="4" maxlength="1000" class="{{ $input }}"
                            placeholder="Horario, estilo, temática, fotografía, video y cualquier detalle importante."
                            :aria-invalid="!!errors.notes" aria-describedby="field-notes-error"></textarea>
                    </x-web.field>
                    <x-web.field label="¿Te recomendó un Cliente AK? (opcional)" name="referralCode" class="sm:col-span-2"
                        hint="Escribe su código Cliente AK. Lo tendremos en cuenta para los beneficios del programa.">
                        <input id="field-referralCode" name="referralCode" maxlength="20" autocapitalize="characters" autocomplete="off" placeholder="AK-2026-001"
                            class="{{ $input }} font-mono uppercase sm:max-w-xs" :aria-invalid="!!errors.referralCode" aria-describedby="field-referralCode-error">
                    </x-web.field>
                    {{-- Campo trampa antispam --}}
                    <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                </div>

                <label class="mt-6 flex items-start gap-3 text-sm">
                    <input type="checkbox" name="acceptsTerms" class="mt-1 size-4 shrink-0 accent-[var(--ak-primary)]">
                    <span>Entiendo que mi fecha se confirma con el adelanto y acepto ser contactado por WhatsApp.</span>
                </label>
                <p x-cloak x-show="errors.acceptsTerms" x-text="errors.acceptsTerms" class="mt-1.5 text-sm text-danger"></p>

                <button type="submit" :disabled="pending || !!savedCode" class="{{ \App\Support\Ui::button('primary', 'lg', 'mt-6 w-full') }}">
                    <x-web.aperture-spinner x-show="pending" x-cloak class="size-5" />
                    <x-lucide-calendar-check x-show="!pending" class="size-5" aria-hidden="true" />
                    <span x-text="pending ? 'Registrando…' : (savedCode ? 'Solicitud registrada' : 'Registrar solicitud')">Registrar solicitud</span>
                </button>
                @include('web.partials.submit-notice', ['noun' => 'solicitud de reserva'])

                <p class="mt-5 flex gap-2 text-xs text-muted">
                    <x-lucide-info class="mt-0.5 size-4 shrink-0 text-primary" aria-hidden="true" />
                    La solicitud se registra primero. La fecha queda confirmada únicamente después de la coordinación con el estudio
                    y el registro del adelanto.
                </p>
            </form>
        </div>
    </div>
@endsection
