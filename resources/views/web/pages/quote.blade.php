{{--
    Cotizador (/cotizar), SPEC cap. 12.3 y 33.6.
    Flujo: categoría → paquete (o propuesta a medida) → extras → datos del
    evento → enviar. El resumen con el total se actualiza en vivo
    (resources/js/requests.js → quoteBuilder). El total es una estimación:
    el servidor lo recalcula al guardar.
    Traslado de QuoteView.tsx y QuoteBuilder.tsx.
--}}
@extends('layouts.web')

@section('content')
    @php
        $content = app(\App\Services\WebContentService::class);
        $categories = $content->categories();
        $packages = $content->packages();
        $extras = $content->extras();
        $custom = \App\Services\WebContentService::CUSTOM_PACKAGE_ID;
        $input = \App\Support\Ui::INPUT;

        // Categoría inicial: la del paquete de la URL, la de ?categoria= o la primera.
        $fromPackage = $packages->firstWhere('id', $initialPackageId);
        $categoryId = $fromPackage?->category_id
            ?? $categories->firstWhere('id', $initialCategoryId)?->id
            ?? $categories->first()?->id ?? '';
        $packageId = ($initialPackageId === $custom || $fromPackage)
            ? $initialPackageId
            : ($packages->firstWhere('category_id', $categoryId)?->id ?? $custom);

        $config = [
            'categoryId' => $categoryId,
            'packageId' => $packageId,
            'customId' => $custom,
            'minDate' => $minDate,
            'whatsapp' => $content->mainWhatsapp(),
            'endpoint' => route('quote.store'),
            'categories' => $categories->pluck('name', 'id'),
            'firstPackage' => $categories->mapWithKeys(fn ($c) => [$c->id => $packages->firstWhere('category_id', $c->id)?->id]),
            'packages' => $packages->mapWithKeys(fn ($p) => [$p->id => ['name' => $p->name, 'price' => $p->price_cents, 'depositPercent' => $p->deposit_percent]]),
            'extras' => $extras->mapWithKeys(fn ($e) => [$e->id => ['name' => $e->name, 'price' => $e->unit_price_cents]]),
        ];
    @endphp

    <x-web.page-header :eyebrow="$texts['eyebrow']" :title="$texts['title']" :description="$texts['description']" />

    <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
        <form x-data="quoteBuilder(@js($config))" @submit.prevent="submit($el)" novalidate class="grid gap-10 lg:grid-cols-[1fr_380px]">
            <div class="min-w-0 space-y-12">
                {{-- Paso 1: categoría y paquete --}}
                <fieldset class="min-w-0">
                    <legend class="mb-5 font-display text-2xl font-bold">1. ¿Qué necesitas?</legend>
                    <x-web.field label="Tipo de servicio" name="category">
                        <select id="field-category" x-model="categoryId" @change="changeCategory($event.target.value)" class="{{ $input }}">
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected($category->id === $categoryId)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </x-web.field>

                    <div class="mt-5 grid gap-4 sm:grid-cols-2" role="radiogroup" aria-label="Paquete">
                        @foreach ($packages as $package)
                            <label x-show="categoryId === @js($package->category_id)" @if ($package->category_id !== $categoryId) style="display: none" @endif
                                :class="packageId === @js($package->id) ? 'border-primary bg-primary/10' : 'border-border bg-surface hover:border-primary/50'"
                                class="relative cursor-pointer rounded-2xl border p-5 transition-all has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-primary">
                                <input type="radio" name="package" value="{{ $package->id }}" x-model="packageId" class="sr-only">
                                <x-lucide-check x-show="packageId === {{ \Illuminate\Support\Js::from($package->id) }}" x-cloak class="absolute top-4 right-4 size-5 rounded-full bg-primary p-0.5 text-on-primary" aria-hidden="true" />
                                <span class="block font-semibold">{{ $package->name }}</span>
                                <x-web.price :cents="$package->price_cents" :regular="$package->regular_price_cents" class="mt-2 [&>span:first-child]:text-2xl" />
                                <span class="mt-2 block text-xs text-muted">{{ $package->duration }} · Entrega en {{ $package->delivery }}</span>
                            </label>
                        @endforeach
                        <label :class="isCustom ? 'border-primary bg-primary/10' : 'border-dashed border-border bg-surface hover:border-primary/50'"
                            class="relative cursor-pointer rounded-2xl border p-5 transition-all has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-primary">
                            <input type="radio" name="package" value="{{ $custom }}" x-model="packageId" class="sr-only">
                            <x-lucide-check x-show="isCustom" x-cloak class="absolute top-4 right-4 size-5 rounded-full bg-primary p-0.5 text-on-primary" aria-hidden="true" />
                            <span class="flex items-center gap-2 font-semibold">
                                <x-lucide-sparkles class="size-4 text-primary" aria-hidden="true" /> Propuesta a medida
                            </span>
                            <span class="mt-2 block text-sm text-muted">Cuéntanos tu idea y armamos un paquete con las horas y entregables que necesitas.</span>
                        </label>
                    </div>
                    <p x-cloak x-show="errors.packageId" x-text="errors.packageId" class="mt-2 text-sm text-danger"></p>
                </fieldset>

                {{-- Paso 2: extras --}}
                @if ($extras->isNotEmpty())
                    <fieldset class="min-w-0">
                        <legend class="mb-5 font-display text-2xl font-bold">2. Agrega extras (opcional)</legend>
                        <ul class="divide-y divide-border rounded-2xl border border-border bg-surface">
                            @foreach ($extras as $extra)
                                @php $id = \Illuminate\Support\Js::from($extra->id); @endphp
                                <li class="flex items-center justify-between gap-4 p-4">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium">{{ $extra->name }}</p>
                                        <p class="text-xs text-muted">{{ \App\Support\Ui::soles($extra->unit_price_cents) }} {{ $extra->unit }}</p>
                                    </div>
                                    @if ($extra->allows_quantity)
                                        <div class="flex shrink-0 items-center gap-2" role="group" aria-label="Cantidad de {{ $extra->name }}">
                                            <button type="button" @click="setQuantity({{ $id }}, qty({{ $id }}) - 1)" :disabled="qty({{ $id }}) === 0"
                                                class="grid size-9 place-items-center rounded-full border border-border disabled:opacity-30" aria-label="Quitar uno">
                                                <x-lucide-minus class="size-4" aria-hidden="true" />
                                            </button>
                                            <span class="w-6 text-center tabular-nums" aria-live="polite" x-text="qty({{ $id }})">0</span>
                                            <button type="button" @click="setQuantity({{ $id }}, qty({{ $id }}) + 1)"
                                                class="grid size-9 place-items-center rounded-full border border-primary/60 text-primary" aria-label="Agregar uno">
                                                <x-lucide-plus class="size-4" aria-hidden="true" />
                                            </button>
                                        </div>
                                    @else
                                        <input type="checkbox" :checked="qty({{ $id }}) > 0" @change="setQuantity({{ $id }}, $event.target.checked ? 1 : 0)"
                                            class="size-5 shrink-0 accent-[var(--ak-primary)]" aria-label="Agregar {{ $extra->name }}">
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        <p x-cloak x-show="errors.extras" x-text="errors.extras" class="mt-2 text-sm text-danger"></p>
                    </fieldset>
                @endif

                {{-- Paso 3: datos del evento y contacto --}}
                <fieldset class="grid min-w-0 gap-5 sm:grid-cols-2">
                    <legend class="mb-5 font-display text-2xl font-bold">{{ $extras->isNotEmpty() ? '3' : '2' }}. Tu evento y contacto</legend>
                    <x-web.field label="Tipo de evento o sesión" name="eventType">
                        <input id="field-eventType" name="eventType" maxlength="80" placeholder="Boda, cumpleaños, sesión familiar…" class="{{ $input }}"
                            :aria-invalid="!!errors.eventType" aria-describedby="field-eventType-error">
                    </x-web.field>
                    <x-web.field label="Fecha" name="eventDate">
                        <input id="field-eventDate" type="date" name="eventDate" min="{{ $minDate }}" class="{{ $input }}"
                            :aria-invalid="!!errors.eventDate" aria-describedby="field-eventDate-error">
                    </x-web.field>
                    <x-web.field label="Lugar (distrito o local)" name="location">
                        <input id="field-location" name="location" maxlength="160" class="{{ $input }}"
                            :aria-invalid="!!errors.location" aria-describedby="field-location-error">
                    </x-web.field>
                    <x-web.field label="Invitados aprox. (opcional)" name="guests">
                        <input id="field-guests" name="guests" type="number" inputmode="numeric" min="1" max="5000" class="{{ $input }}"
                            :aria-invalid="!!errors.guests" aria-describedby="field-guests-error">
                    </x-web.field>
                    <x-web.field label="Nombre completo" name="fullName">
                        <input id="field-fullName" name="fullName" autocomplete="name" maxlength="120" class="{{ $input }}"
                            :aria-invalid="!!errors.fullName" aria-describedby="field-fullName-error">
                    </x-web.field>
                    <x-web.field label="WhatsApp" name="phone">
                        <input id="field-phone" name="phone" type="tel" autocomplete="tel" placeholder="+51 9…" class="{{ $input }}"
                            :aria-invalid="!!errors.phone" aria-describedby="field-phone-error">
                    </x-web.field>
                    <x-web.field label="Correo (opcional)" name="email" class="sm:col-span-2">
                        <input id="field-email" name="email" type="email" autocomplete="email" class="{{ $input }}"
                            :aria-invalid="!!errors.email" aria-describedby="field-email-error">
                    </x-web.field>
                    <div class="sm:col-span-2">
                        <label for="field-notes" class="mb-2 block text-sm font-medium" x-text="isCustom ? 'Describe lo que necesitas' : 'Detalles o pedidos especiales'">Detalles o pedidos especiales</label>
                        <textarea id="field-notes" name="notes" rows="4" maxlength="1000" class="{{ $input }}"
                            :aria-invalid="!!errors.notes" aria-describedby="field-notes-error"></textarea>
                        <p id="field-notes-error" x-cloak x-show="errors.notes" x-text="errors.notes" class="mt-1.5 text-sm text-danger"></p>
                    </div>
                    <x-web.field label="¿Te recomendó un Cliente AK? (opcional)" name="referralCode" class="sm:col-span-2"
                        hint="Escribe su código Cliente AK. Lo tendremos en cuenta para los beneficios del programa.">
                        <input id="field-referralCode" name="referralCode" maxlength="20" autocapitalize="characters" autocomplete="off" placeholder="AK-2026-001"
                            class="{{ $input }} font-mono uppercase sm:max-w-xs" :aria-invalid="!!errors.referralCode" aria-describedby="field-referralCode-error">
                    </x-web.field>
                    {{-- Campo trampa antispam: oculto para personas (cap. 12.4). --}}
                    <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                </fieldset>
            </div>

            {{-- Resumen: fijo al hacer scroll en escritorio, al final en el celular. --}}
            <aside class="lg:sticky lg:top-24 lg:self-start">
                <div class="rounded-[var(--radius-card)] border border-primary/30 bg-gradient-to-b from-primary/10 to-surface p-6">
                    <h2 class="font-display text-xl font-bold">Resumen</h2>
                    <p class="mt-1 text-xs text-muted" x-text="categoryName"></p>
                    <template x-if="breakdown">
                        <dl class="mt-5 space-y-3 text-sm">
                            <div class="flex justify-between gap-4">
                                <dt class="text-muted" x-text="selectedPackage.name"></dt>
                                <dd class="tabular-nums" x-text="money(breakdown.packagePrice)"></dd>
                            </div>
                            <div class="flex justify-between gap-4" x-show="breakdown.extras > 0">
                                <dt class="text-muted">Extras</dt>
                                <dd class="tabular-nums" x-text="money(breakdown.extras)"></dd>
                            </div>
                            <div class="border-t border-border pt-3">
                                <div class="flex justify-between gap-4">
                                    <dt class="font-semibold">Total estimado</dt>
                                    <dd class="font-display text-2xl font-bold text-primary tabular-nums" x-text="money(breakdown.total)"></dd>
                                </div>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-muted" x-text="`Adelanto (${breakdown.depositPercent} %)`"></dt>
                                <dd class="tabular-nums" x-text="money(breakdown.deposit)"></dd>
                            </div>
                            <div class="flex justify-between gap-4">
                                <dt class="text-muted">Saldo al final</dt>
                                <dd class="tabular-nums" x-text="money(breakdown.balance)"></dd>
                            </div>
                        </dl>
                    </template>
                    <p class="mt-5 text-sm" x-show="!breakdown" x-cloak>
                        <strong>Propuesta a medida.</strong> Revisaremos tu pedido y te enviaremos el precio por WhatsApp.
                    </p>
                    <button type="submit" :disabled="pending || !!savedCode" class="{{ \App\Support\Ui::button('primary', 'lg', 'mt-6 w-full') }}">
                        <x-web.aperture-spinner x-show="pending" x-cloak class="size-5" />
                        <x-lucide-send x-show="!pending" class="size-4" aria-hidden="true" />
                        <span x-text="pending ? 'Enviando…' : (savedCode ? 'Solicitud enviada' : 'Solicitar cotización')">Solicitar cotización</span>
                    </button>
                    @include('web.partials.submit-notice', ['noun' => 'cotización'])
                    <p class="mt-4 text-xs text-muted">
                        Precios referenciales. Pueden variar por fecha, movilidad, tiempo de cobertura y lugar. El estudio confirma el
                        monto final al revisar tu solicitud.
                    </p>
                </div>
            </aside>
        </form>
    </div>
@endsection
