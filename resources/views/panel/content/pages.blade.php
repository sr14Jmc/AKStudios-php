{{--
    Textos de la web (CMS por bloques): portada, secciones del inicio (orden,
    mostrar u ocultar y sus títulos), Nuestra historia, pasos de "Cómo
    trabajamos", preguntas frecuentes y encabezados de las páginas internas.
    Todo se edita en el navegador (Alpine) y se envía junto, como JSON.
    Traslado de PagesView y PagesForm.tsx.
--}}
@extends('layouts.panel', ['title' => 'Textos de la web'])
@use('App\Support\Ui')

@section('content')
    @php
        $initial = json_decode((string) old('payload', ''), true) ?: $pages;
        $input = Ui::PANEL_INPUT;
        $area = $input.' min-h-20 leading-relaxed';
        $sections = [
            'hero' => ['Portada', 'Título grande y botones (se editan arriba).', 'none'],
            'ticker' => ['Franja de servicios', 'Los nombres de tus servicios pasando.', 'none'],
            'promotions' => ['Promociones', 'Las campañas vigentes.', 'full'],
            'services' => ['Servicios', 'Tarjetas de cada servicio.', 'full'],
            'portfolio' => ['Portafolio', 'Los trabajos marcados para el inicio.', 'full'],
            'story' => ['Nuestra historia', 'Se edita más abajo.', 'none'],
            'packages' => ['Paquetes', 'Los paquetes destacados.', 'full'],
            'process' => ['Cómo trabajamos', 'Los pasos (más abajo).', 'full'],
            'testimonials' => ['Testimonios', 'Solo aparece si hay alguno visible.', 'full'],
            'news' => ['Actualidad', 'Las 3 últimas publicaciones. Solo aparece si hay alguna.', 'full'],
            'faq' => ['Preguntas frecuentes', 'Las preguntas (más abajo).', 'full'],
            'cta' => ['Cierre', 'Invitación final con botón para reservar.', 'cta'],
        ];
        $webPages = [
            ['servicios', 'Servicios', '/servicios', true], ['portafolio', 'Portafolio', '/portafolio', false],
            ['historia', 'Nuestra historia', '/nuestra-historia', true], ['paquetes', 'Paquetes', '/paquetes', false],
            ['cotizar', 'Cotizar', '/cotizar', false], ['reservar', 'Reservar', '/reservar-sesion', false], ['contacto', 'Contacto', '/contacto', false], ['actualidad', 'Actualidad', '/actualidad', false],
        ];
        $small = 'px-2 py-1.5';
    @endphp

    <x-panel.page-title title="Textos de la web" description="La portada, el orden de las secciones del inicio, Nuestra historia, los pasos de trabajo, las preguntas frecuentes y el encabezado de cada página." />

    <form method="POST" action="{{ route('panel.pages.save') }}" novalidate class="max-w-4xl space-y-6"
        x-data="pagesEditor(@js(['data' => $initial, 'errors' => $errors->getMessages(), 'sections' => $sections]))"
        x-init="$nextTick(() => { const f = document.querySelector('[aria-invalid=true]'); if (f) { f.scrollIntoView({ block: 'center' }); f.focus({ preventScroll: true }); } })">
        @csrf
        @method('PUT')
        <input type="hidden" name="payload" :value="JSON.stringify(data)">
        @if ($errors->any())
            <p class="rounded-xl border border-danger/40 bg-danger/10 p-3 text-sm" role="alert">Revisa los campos marcados.</p>
        @endif

        {{-- Portada --}}
        <x-panel.card title="Portada">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([['hero.eyebrow', 'Frase pequeña de arriba', null, false], ['hero.highlight', 'Parte del título en dorado', 'Copia una parte del título, tal cual.', false], ['hero.title', 'Título principal', null, true]] as [$path, $label, $hint, $wide])
                    <div @class(['sm:col-span-2' => $wide])>
                        <label for="f-{{ $path }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
                        <input id="f-{{ $path }}" x-model="data.{{ $path }}" :aria-invalid="!!err('{{ $path }}')" class="{{ $input }}">
                        <p x-show="err('{{ $path }}')" x-text="err('{{ $path }}')" class="mt-1.5 text-sm text-danger"></p>
                        @if ($hint)<p x-show="!err('{{ $path }}')" class="mt-1.5 text-xs text-muted">{{ $hint }}</p>@endif
                    </div>
                @endforeach
                <div class="sm:col-span-2">
                    <label for="f-hero.subtitle" class="mb-1.5 block text-sm font-medium">Texto de bienvenida</label>
                    <textarea id="f-hero.subtitle" x-model="data.hero.subtitle" rows="3" :aria-invalid="!!err('hero.subtitle')" class="{{ $area }}"></textarea>
                    <p x-show="err('hero.subtitle')" x-text="err('hero.subtitle')" class="mt-1.5 text-sm text-danger"></p>
                </div>
                @foreach (['primaryCta' => 'Botón principal', 'secondaryCta' => 'Botón secundario'] as $key => $legend)
                    <fieldset class="grid gap-3 rounded-xl border border-border p-3">
                        <legend class="px-1 text-sm font-medium">{{ $legend }}</legend>
                        <div>
                            <label for="f-hero.{{ $key }}.label" class="mb-1.5 block text-sm font-medium">Texto</label>
                            <input id="f-hero.{{ $key }}.label" x-model="data.hero.{{ $key }}.label" :aria-invalid="!!err('hero.{{ $key }}.label')" class="{{ $input }}">
                            <p x-show="err('hero.{{ $key }}.label')" x-text="err('hero.{{ $key }}.label')" class="mt-1.5 text-sm text-danger"></p>
                        </div>
                        <div>
                            <label for="f-hero.{{ $key }}.href" class="mb-1.5 block text-sm font-medium">Lleva a</label>
                            <input id="f-hero.{{ $key }}.href" x-model="data.hero.{{ $key }}.href" :aria-invalid="!!err('hero.{{ $key }}.href')" class="{{ $input }}">
                            <p x-show="err('hero.{{ $key }}.href')" x-text="err('hero.{{ $key }}.href')" class="mt-1.5 text-sm text-danger"></p>
                            <p x-show="!err('hero.{{ $key }}.href')" class="mt-1.5 text-xs text-muted">Ej.: /reservar-sesion, /paquetes, /cotizar</p>
                        </div>
                    </fieldset>
                @endforeach
            </div>
        </x-panel.card>

        {{-- Secciones del inicio --}}
        <x-panel.card title="Secciones del inicio">
            <p class="-mt-2 mb-4 text-sm text-muted">Ordénalas con las flechas y oculta las que no quieras mostrar. Los títulos vacíos no se muestran.</p>
            <p x-show="err('home')" x-text="err('home')" class="mb-3 text-sm text-danger"></p>
            <ol class="space-y-3">
                <template x-for="(s, i) in data.home" :key="s.id">
                    <li class="rounded-xl border border-border p-3" :class="s.enabled ? '' : 'opacity-60'" :data-section="s.id">
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-elevated text-xs font-semibold tabular-nums" x-text="i + 1"></span>
                            <div class="min-w-48 flex-1">
                                <p class="font-medium" x-text="info(s.id)[0]"></p>
                                <p class="text-xs text-muted" x-text="info(s.id)[1]"></p>
                            </div>
                            <div class="ml-auto flex items-center gap-1">
                                <button type="button" @click="s.enabled = !s.enabled" class="{{ Ui::panelButton('outline', 'px-3 py-1.5 text-sm') }}">
                                    <span x-show="s.enabled" class="inline-flex items-center gap-2"><x-lucide-eye class="size-4" aria-hidden="true" /> Visible</span>
                                    <span x-show="!s.enabled" class="inline-flex items-center gap-2"><x-lucide-eye-off class="size-4" aria-hidden="true" /> Oculta</span>
                                </button>
                                <button type="button" :disabled="i === 0" @click="move(data.home, i, -1)" class="{{ Ui::panelButton('ghost', $small) }}" :aria-label="`Subir ${info(s.id)[0]}`"><x-lucide-arrow-up class="size-4" aria-hidden="true" /></button>
                                <button type="button" :disabled="i === data.home.length - 1" @click="move(data.home, i, 1)" class="{{ Ui::panelButton('ghost', $small) }}" :aria-label="`Bajar ${info(s.id)[0]}`"><x-lucide-arrow-down class="size-4" aria-hidden="true" /></button>
                            </div>
                        </div>
                        <div x-show="info(s.id)[2] !== 'none'" class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div x-show="info(s.id)[2] === 'full'">
                                <label :for="`f-home-${i}-eyebrow`" class="mb-1.5 block text-sm font-medium">Frase pequeña</label>
                                <input :id="`f-home-${i}-eyebrow`" x-model="s.eyebrow" class="{{ $input }}">
                            </div>
                            <div>
                                <label :for="`f-home-${i}-title`" class="mb-1.5 block text-sm font-medium">Título</label>
                                <input :id="`f-home-${i}-title`" x-model="s.title" :aria-invalid="!!err(`home.${i}.title`)" class="{{ $input }}">
                                <p x-show="err(`home.${i}.title`)" x-text="err(`home.${i}.title`)" class="mt-1.5 text-sm text-danger"></p>
                                <p x-show="info(s.id)[2] === 'cta'" class="mt-1.5 text-xs text-muted">Vacío = tu lema comercial (Datos y redes).</p>
                            </div>
                            <div class="sm:col-span-2">
                                <label :for="`f-home-${i}-description`" class="mb-1.5 block text-sm font-medium">Descripción (opcional)</label>
                                <input :id="`f-home-${i}-description`" x-model="s.description" class="{{ $input }}">
                            </div>
                        </div>
                    </li>
                </template>
            </ol>
        </x-panel.card>

        {{-- Nuestra historia --}}
        <x-panel.card title="Nuestra historia">
            <div class="grid gap-4 sm:grid-cols-2">
                @foreach ([['story.eyebrow', 'Frase pequeña'], ['story.title', 'Título'], ['story.highlight', 'Continuación en dorado']] as $n => [$path, $label])
                    <div>
                        <label for="f-{{ $path }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
                        <input id="f-{{ $path }}" x-model="data.{{ $path }}" :aria-invalid="!!err('{{ $path }}')" class="{{ $input }}">
                        <p x-show="err('{{ $path }}')" x-text="err('{{ $path }}')" class="mt-1.5 text-sm text-danger"></p>
                    </div>
                    @if ($n === 0)<div class="hidden sm:block"></div>@endif
                @endforeach
                <div class="sm:col-span-2">
                    <label for="f-story.intro" class="mb-1.5 block text-sm font-medium">Introducción</label>
                    <textarea id="f-story.intro" x-model="data.story.intro" rows="3" :aria-invalid="!!err('story.intro')" class="{{ $area }}"></textarea>
                    <p x-show="err('story.intro')" x-text="err('story.intro')" class="mt-1.5 text-sm text-danger"></p>
                </div>
                <template x-for="(p, i) in data.story.pillars" :key="i">
                    <fieldset class="grid gap-3 rounded-xl border border-border p-3">
                        <legend class="px-1 text-sm font-medium" x-text="`Columna ${i + 1}`"></legend>
                        <div>
                            <label :for="`f-pillar-${i}-title`" class="mb-1.5 block text-sm font-medium">Título</label>
                            <input :id="`f-pillar-${i}-title`" x-model="p.title" :aria-invalid="!!err(`story.pillars.${i}.title`)" class="{{ $input }}">
                            <p x-show="err(`story.pillars.${i}.title`)" x-text="err(`story.pillars.${i}.title`)" class="mt-1.5 text-sm text-danger"></p>
                        </div>
                        <div>
                            <label :for="`f-pillar-${i}-text`" class="mb-1.5 block text-sm font-medium">Texto</label>
                            <textarea :id="`f-pillar-${i}-text`" x-model="p.text" rows="6" :aria-invalid="!!err(`story.pillars.${i}.text`)" class="{{ $area }}"></textarea>
                            <p x-show="err(`story.pillars.${i}.text`)" x-text="err(`story.pillars.${i}.text`)" class="mt-1.5 text-sm text-danger"></p>
                        </div>
                    </fieldset>
                </template>
                @foreach ([['story.badge.title', 'Sello (letras grandes)', false], ['story.badge.text', 'Texto del sello', false], ['story.quote', 'Frase destacada', true]] as [$path, $label, $wide])
                    <div @class(['sm:col-span-2' => $wide])>
                        <label for="f-{{ $path }}" class="mb-1.5 block text-sm font-medium">{{ $label }}</label>
                        <input id="f-{{ $path }}" x-model="data.{{ $path }}" :aria-invalid="!!err('{{ $path }}')" class="{{ $input }}">
                        <p x-show="err('{{ $path }}')" x-text="err('{{ $path }}')" class="mt-1.5 text-sm text-danger"></p>
                    </div>
                @endforeach
            </div>
        </x-panel.card>

        {{-- Cómo trabajamos --}}
        <x-panel.card title="Cómo trabajamos">
            <p class="-mt-2 mb-4 text-sm text-muted">Entre 2 y 6 pasos. Se numeran solos.</p>
            <ol class="space-y-3">
                <template x-for="(step, i) in data.process" :key="step._k">
                    <li class="flex gap-3 rounded-xl border border-border p-3">
                        <span class="mt-8 grid size-7 shrink-0 place-items-center rounded-full bg-elevated text-xs font-semibold" x-text="i + 1"></span>
                        <div class="grid min-w-0 flex-1 gap-3 sm:grid-cols-[1fr_2fr]">
                            <div>
                                <label :for="`f-step-${i}-title`" class="mb-1.5 block text-sm font-medium">Paso</label>
                                <input :id="`f-step-${i}-title`" x-model="step.title" :aria-invalid="!!err(`process.${i}.title`)" class="{{ $input }}">
                                <p x-show="err(`process.${i}.title`)" x-text="err(`process.${i}.title`)" class="mt-1.5 text-sm text-danger"></p>
                            </div>
                            <div>
                                <label :for="`f-step-${i}-text`" class="mb-1.5 block text-sm font-medium">Explicación</label>
                                <input :id="`f-step-${i}-text`" x-model="step.text" :aria-invalid="!!err(`process.${i}.text`)" class="{{ $input }}">
                                <p x-show="err(`process.${i}.text`)" x-text="err(`process.${i}.text`)" class="mt-1.5 text-sm text-danger"></p>
                            </div>
                        </div>
                        <div class="mt-7 flex shrink-0 gap-1">
                            <button type="button" :disabled="i === 0" @click="move(data.process, i, -1)" class="{{ Ui::panelButton('ghost', $small) }}" :aria-label="`Subir el paso ${i + 1}`"><x-lucide-arrow-up class="size-4" aria-hidden="true" /></button>
                            <button type="button" :disabled="i === data.process.length - 1" @click="move(data.process, i, 1)" class="{{ Ui::panelButton('ghost', $small) }}" :aria-label="`Bajar el paso ${i + 1}`"><x-lucide-arrow-down class="size-4" aria-hidden="true" /></button>
                            <button type="button" x-show="data.process.length > 2" @click="data.process.splice(i, 1)" class="{{ Ui::panelButton('ghost', $small) }}" :aria-label="`Quitar el paso ${i + 1}`"><x-lucide-trash-2 class="size-4" aria-hidden="true" /></button>
                        </div>
                    </li>
                </template>
            </ol>
            <p x-show="err('process')" x-text="err('process')" class="mt-2 text-sm text-danger"></p>
            <button type="button" x-show="data.process.length < 6" @click="add(data.process, { title: '', text: '' })" class="{{ Ui::panelButton('outline', 'mt-3') }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Agregar paso</button>
        </x-panel.card>

        {{-- Preguntas frecuentes --}}
        <x-panel.card title="Preguntas frecuentes">
            <ol class="space-y-3">
                <template x-for="(faq, i) in data.faqs" :key="faq._k">
                    <li class="flex gap-3 rounded-xl border border-border p-3">
                        <div class="grid min-w-0 flex-1 gap-3">
                            <div>
                                <label :for="`f-faq-${i}-q`" class="mb-1.5 block text-sm font-medium" x-text="`Pregunta ${i + 1}`"></label>
                                <input :id="`f-faq-${i}-q`" x-model="faq.q" :aria-invalid="!!err(`faqs.${i}.q`)" class="{{ $input }}">
                                <p x-show="err(`faqs.${i}.q`)" x-text="err(`faqs.${i}.q`)" class="mt-1.5 text-sm text-danger"></p>
                            </div>
                            <div>
                                <label :for="`f-faq-${i}-a`" class="mb-1.5 block text-sm font-medium">Respuesta</label>
                                <textarea :id="`f-faq-${i}-a`" x-model="faq.a" rows="3" :aria-invalid="!!err(`faqs.${i}.a`)" class="{{ $area }}"></textarea>
                                <p x-show="err(`faqs.${i}.a`)" x-text="err(`faqs.${i}.a`)" class="mt-1.5 text-sm text-danger"></p>
                            </div>
                        </div>
                        <div class="mt-7 flex shrink-0 gap-1">
                            <button type="button" :disabled="i === 0" @click="move(data.faqs, i, -1)" class="{{ Ui::panelButton('ghost', $small) }}" :aria-label="`Subir la pregunta ${i + 1}`"><x-lucide-arrow-up class="size-4" aria-hidden="true" /></button>
                            <button type="button" :disabled="i === data.faqs.length - 1" @click="move(data.faqs, i, 1)" class="{{ Ui::panelButton('ghost', $small) }}" :aria-label="`Bajar la pregunta ${i + 1}`"><x-lucide-arrow-down class="size-4" aria-hidden="true" /></button>
                            <button type="button" @click="data.faqs.splice(i, 1)" class="{{ Ui::panelButton('ghost', $small) }}" :aria-label="`Quitar la pregunta ${i + 1}`"><x-lucide-trash-2 class="size-4" aria-hidden="true" /></button>
                        </div>
                    </li>
                </template>
            </ol>
            <p x-show="data.faqs.length === 0" class="text-sm text-muted">Sin preguntas: la sección no se muestra en la web.</p>
            <button type="button" x-show="data.faqs.length < 20" @click="add(data.faqs, { q: '', a: '' })" class="{{ Ui::panelButton('outline', 'mt-3') }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Agregar pregunta</button>
        </x-panel.card>

        {{-- Páginas internas --}}
        <x-panel.card title="Páginas internas">
            <p class="-mt-2 mb-4 text-sm text-muted">Encabezado de cada página y la descripción que muestra Google (y WhatsApp al compartir el enlace).</p>
            <div class="space-y-2">
                @foreach ($webPages as [$id, $label, $path, $closing])
                    <details class="group rounded-xl border border-border open:bg-elevated/40" @if (collect($errors->keys())->contains(fn ($k) => str_starts_with($k, "pages.$id."))) open @endif>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-3">
                            <span class="min-w-0">
                                <span class="font-medium">{{ $label }}</span> <span class="text-xs text-muted">{{ $path }}</span>
                                <span class="block truncate text-xs text-muted" x-text="data.pages.{{ $id }}.title"></span>
                            </span>
                            <x-lucide-arrow-down class="size-4 shrink-0 text-muted transition-transform group-open:rotate-180" aria-hidden="true" />
                        </summary>
                        <div class="grid gap-3 border-t border-border p-3 sm:grid-cols-2">
                            @foreach ([['eyebrow', 'Frase pequeña', false, null], ['title', 'Título', false, null], ['description', 'Texto bajo el título', true, $id === 'historia' ? 'Vacío = tu lema comercial (Datos y redes).' : null]] as [$key, $flabel, $wide, $hint])
                                <div @class(['sm:col-span-2' => $wide])>
                                    <label for="f-{{ $id }}-{{ $key }}" class="mb-1.5 block text-sm font-medium">{{ $flabel }}</label>
                                    <input id="f-{{ $id }}-{{ $key }}" x-model="data.pages.{{ $id }}.{{ $key }}" :aria-invalid="!!err('pages.{{ $id }}.{{ $key }}')" class="{{ $input }}">
                                    <p x-show="err('pages.{{ $id }}.{{ $key }}')" x-text="err('pages.{{ $id }}.{{ $key }}')" class="mt-1.5 text-sm text-danger"></p>
                                    @if ($hint)<p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>@endif
                                </div>
                            @endforeach
                            <div class="sm:col-span-2">
                                <label for="f-{{ $id }}-seo" class="mb-1.5 block text-sm font-medium">Descripción para Google</label>
                                <textarea id="f-{{ $id }}-seo" x-model="data.pages.{{ $id }}.seo" rows="2" :aria-invalid="!!err('pages.{{ $id }}.seo')" class="{{ $area }}"></textarea>
                                <p x-show="err('pages.{{ $id }}.seo')" x-text="err('pages.{{ $id }}.seo')" class="mt-1.5 text-sm text-danger"></p>
                                <p class="mt-1.5 text-xs" :class="data.pages.{{ $id }}.seo.length > 160 ? 'text-danger' : 'text-muted'" x-text="`${data.pages.{{ $id }}.seo.length} de 160 caracteres.`"></p>
                            </div>
                            @if ($closing)
                                @foreach ([['closingTitle', 'Invitación final: título', 'Vacío = tu lema comercial.'], ['closingText', 'Invitación final: texto', null]] as [$key, $flabel, $hint])
                                    <div>
                                        <label for="f-{{ $id }}-{{ $key }}" class="mb-1.5 block text-sm font-medium">{{ $flabel }}</label>
                                        <input id="f-{{ $id }}-{{ $key }}" x-model="data.pages.{{ $id }}.{{ $key }}" class="{{ $input }}">
                                        @if ($hint)<p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>@endif
                                    </div>
                                @endforeach
                            @endif
                        </div>
                    </details>
                @endforeach
            </div>
        </x-panel.card>

        <div class="sticky bottom-4 flex justify-end">
            <button type="submit" class="{{ Ui::panelButton('primary', 'shadow-lg') }}"><x-lucide-save class="size-4" aria-hidden="true" /> Guardar textos</button>
        </div>
    </form>
@endsection
