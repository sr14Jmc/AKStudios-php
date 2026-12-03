{{-- Promoción nueva o editada: contenido, botón, fechas, estado, precio opcional y su enlace para compartir en redes. Traslado de PromotionForm.tsx. --}}
@extends('layouts.panel', ['title' => $promotion ? $promotion->title : 'Nueva promoción'])
@use('App\Support\Ui')
@use('App\Domain\Money')

@section('content')
    @php $p = $promotion; @endphp
    <x-panel.page-title :title="$p ? $p->title : 'Nueva promoción'">
        <x-slot:back><x-panel.back-link :href="route('panel.promotions')">Promociones</x-panel.back-link></x-slot:back>
    </x-panel.page-title>

    <form method="POST" action="{{ $p ? route('panel.promotions.update', $p) : route('panel.promotions.store') }}" novalidate class="grid grid-cols-1 gap-6 xl:grid-cols-[1fr_340px]">
        @csrf
        @if ($p) @method('PUT') @endif
        <div class="min-w-0 space-y-6">
            <x-panel.card title="Contenido">
                <div class="space-y-5">
                    <x-panel.field label="Título" name="title" :value="$p?->title" placeholder="Sesiones Navideñas" />
                    <x-panel.field label="Descripción" name="description">
                        <textarea id="field-description" name="description" rows="4" maxlength="400" class="{{ Ui::PANEL_INPUT }}">{{ old('description', $p?->description) }}</textarea>
                    </x-panel.field>
                    <x-panel.image-field name="image" label="Foto de la campaña" :value="$p?->image" aspect="aspect-[16/10]" />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-panel.field label="Texto del botón" name="ctaLabel" :value="$p?->cta_label ?? 'Reservar mi sesión'" />
                        <x-panel.field label="El botón lleva a" name="ctaHref" list="cta-sugerencias" :value="$p?->cta_href ?? '/reservar-sesion'" hint="Ruta de la web o enlace completo." />
                        <datalist id="cta-sugerencias">
                            @foreach (['/reservar-sesion', '/cotizar', '/paquetes', '/contacto'] as $s)<option value="{{ $s }}"></option>@endforeach
                        </datalist>
                    </div>
                </div>
            </x-panel.card>
        </div>
        <div class="space-y-6">
            <x-panel.card title="Publicación">
                <div class="space-y-5">
                    <x-panel.field label="Estado" name="status">
                        <select id="field-status" name="status" class="{{ Ui::PANEL_INPUT }}">
                            @foreach (\App\Http\Requests\Panel\PromotionForm::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $p?->status ?? 'borrador') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-panel.field>
                    <x-panel.field label="Desde" name="startsOn" type="date" :value="$p ? substr((string) $p->starts_on, 0, 10) : $today" />
                    <x-panel.field label="Hasta (inclusive)" name="endsOn" type="date" :value="$p ? substr((string) $p->ends_on, 0, 10) : ''" />
                    <x-panel.check name="datesConfirmed" label="Mostrar «Válido hasta…» en la web" hint="Márcalo solo si la fecha final es definitiva." :checked="$p?->dates_confirmed ?? false" />
                </div>
            </x-panel.card>
            @if ($p)
                {{-- Enlace propio de la promoción: al compartirlo se ve con su foto y su título. --}}
                <x-panel.card title="Compartir en redes">
                    <div class="space-y-3 text-sm">
                        @if ($p->isLive())
                            <p class="inline-flex items-center gap-1.5 rounded-full bg-success/15 px-2.5 py-1 text-xs font-semibold text-success"><x-lucide-eye class="size-3.5" aria-hidden="true" /> Visible en la web</p>
                        @else
                            <p class="rounded-xl border border-warning/40 bg-warning/10 p-3 text-xs">Aún no se ve en la web (borrador o fuera de sus fechas): quien abra el enlace verá «ya terminó». Tú la ves como vista previa.</p>
                        @endif
                        <p class="select-all break-all font-mono text-xs text-muted">{{ $p->url() }}</p>
                        <x-web.share :url="$p->url()" :title="$p->title" :text="'✨ '.$p->title.' — '.\Illuminate\Support\Str::limit(trim((string) $p->description), 110)" />
                        <a href="{{ $p->url() }}" target="_blank" rel="noopener" class="{{ Ui::panelButton('outline', 'w-full') }}"><x-lucide-external-link class="size-4" aria-hidden="true" /> Ver la página de la promoción</a>
                    </div>
                </x-panel.card>
            @endif
            <x-panel.card title="Precio (opcional)">
                <div class="space-y-5">
                    <x-panel.field label="Precio de la promoción (S/)" name="price" inputmode="decimal" :value="$p?->price_cents !== null && $p ? Money::toInput($p->price_cents) : ''" />
                    <x-panel.field label="Precio anterior (S/)" name="regularPrice" inputmode="decimal" :value="$p?->regular_price_cents !== null && $p ? Money::toInput($p->regular_price_cents) : ''" hint="Se muestra tachado." />
                    <x-panel.field label="Orden" name="sortOrder" type="number" min="0" :value="$p?->sort_order ?? 1" />
                </div>
            </x-panel.card>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="{{ Ui::panelButton('primary', 'flex-1') }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar</button>
                <a href="{{ route('panel.promotions') }}" class="{{ Ui::panelButton('outline') }}">Cancelar</a>
            </div>
        </div>
    </form>
    @if ($p)
        <div class="mt-6"><x-panel.delete-button :action="route('panel.promotions.destroy', $p)" what="esta promoción" /></div>
    @endif
@endsection
