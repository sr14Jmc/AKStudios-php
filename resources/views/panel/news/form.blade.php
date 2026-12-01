{{--
    Publicación de Actualidad AK, nueva o existente (SPEC cap. 23.3–23.4):
    - contenido: título, categoría, entradilla y texto con formato (Trix,
      resources/js/editor.js; el servidor lo limpia con RichText);
    - portada (biblioteca de fotos), texto alternativo y video de YouTube/Vimeo;
    - buscadores: dirección, título y descripción, con vista como en Google;
    - publicación: borrador, publicar ahora o programar; destacada,
      comentarios, autor y servicio del botón "Reservar";
    - al editarla: vista previa, galería de fotos y eliminar.
--}}
@extends('layouts.panel', ['title' => $post ? $post->title : 'Nueva publicación'])
@use('App\Support\Ui')
@use('App\Domain\News')

@push('head')
    @vite('resources/js/editor.js')
@endpush

@section('content')
    @php
        $state = $post?->status() ?? 'nueva';
        $publish = old('publish', match ($state) { 'publicada' => 'now', 'programada' => 'schedule', default => 'draft' });
        $publishAt = old('publishAt', $post?->published_at && $state === 'programada' ? $post->published_at->format('Y-m-d\TH:i') : now()->addDay()->setTime(9, 0)->format('Y-m-d\TH:i'));
        $input = Ui::PANEL_INPUT;
        $tone = ['publicada' => 'bg-success/15 text-success', 'programada' => 'bg-primary/15 text-primary', 'borrador' => 'bg-elevated text-muted', 'nueva' => 'bg-elevated text-muted'];
        $toolbarButton = 'grid size-9 place-items-center rounded-lg text-text/80 hover:bg-elevated hover:text-text';
    @endphp

    <x-panel.page-title :title="$post ? $post->title : 'Nueva publicación'">
        <x-slot:back><x-panel.back-link :href="route('panel.news')">Actualidad</x-panel.back-link></x-slot:back>
        @if ($post)
            <x-slot:actions>
                <a href="{{ route('panel.news.preview', $post) }}" target="_blank" rel="noopener" class="{{ Ui::panelButton('outline') }}"><x-lucide-eye class="size-4" aria-hidden="true" /> Vista previa</a>
                @if ($state === 'publicada')
                    <a href="{{ $post->url() }}" target="_blank" rel="noopener" class="{{ Ui::panelButton('outline') }}"><x-lucide-external-link class="size-4" aria-hidden="true" /> Ver en la web</a>
                @endif
            </x-slot:actions>
        @endif
    </x-panel.page-title>

    <form method="POST" action="{{ $post ? route('panel.news.update', $post) : route('panel.news.store') }}" novalidate
        x-data="{
            publish: @js($publish),
            title: @js(old('title', $post?->title ?? '')),
            excerpt: @js(old('excerpt', $post?->excerpt ?? '')),
            slug: @js(old('slug', $post?->slug ?? '')),
            seoTitle: @js(old('seoTitle', $post?->seo_title ?? '')),
            seoDescription: @js(old('seoDescription', $post?->seo_description ?? '')),
            wasPublished: @js($state === 'publicada'),
            get autoSlug() {
                return this.title.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 120);
            },
            get submitLabel() {
                if (this.publish === 'draft') return this.wasPublished ? 'Pasar a borrador' : 'Guardar borrador';
                if (this.publish === 'schedule') return 'Programar';
                return this.wasPublished ? 'Guardar cambios' : 'Publicar ahora';
            },
        }"
        class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_340px]">
        @csrf
        @if ($post) @method('PUT') @endif

        <div class="min-w-0 space-y-6">
            {{-- Contenido --}}
            <x-panel.card title="Contenido">
                <div class="grid gap-5 sm:grid-cols-[1fr_220px]">
                    <x-panel.field label="Título" name="title" hint="Corto y claro: es lo primero que se lee en la tarjeta y en Google.">
                        <input id="field-title" name="title" value="{{ old('title', $post?->title) }}" x-model="title" maxlength="160" required placeholder="Cinco ideas para tu sesión de pre boda"
                            class="{{ $input }} font-display text-lg font-semibold" @error('title') aria-invalid="true" @enderror>
                    </x-panel.field>
                    <x-panel.field label="Categoría" name="category">
                        <select id="field-category" name="category" class="{{ $input }}">
                            @foreach (News::CATEGORIES as $key => $label)
                                <option value="{{ $key }}" @selected(old('category', $post?->category ?? 'historias') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-panel.field>
                    <x-panel.field label="Entradilla (opcional)" name="excerpt" class="sm:col-span-2" hint="Una o dos frases que invitan a leer. Se ve grande al inicio del artículo y en las tarjetas; si la dejas vacía, se usa el comienzo del texto.">
                        <textarea id="field-excerpt" name="excerpt" x-model="excerpt" rows="2" maxlength="300" class="{{ $input }}" placeholder="Lo que vivimos en el mirador una tarde de neblina…">{{ old('excerpt', $post?->excerpt) }}</textarea>
                    </x-panel.field>
                </div>

                {{-- Texto con formato --}}
                <div class="mt-5">
                    <div class="mb-1.5 flex items-end justify-between gap-3">
                        <label for="field-body" class="text-sm font-medium">Texto</label>
                        <span class="text-xs text-muted" data-word-count="field-body" aria-live="polite"></span>
                    </div>
                    <div class="overflow-hidden rounded-xl border {{ $errors->has('body') ? 'border-danger' : 'border-border' }} bg-background focus-within:border-primary">
                        <trix-toolbar id="field-body-toolbar" class="block border-b border-border bg-surface px-2 py-1.5">
                            <div class="flex flex-wrap items-center gap-0.5">
                                <button type="button" class="{{ $toolbarButton }}" data-trix-attribute="bold" data-trix-key="b" title="Negrita (Ctrl+B)" aria-label="Negrita"><x-lucide-bold class="size-4" aria-hidden="true" /></button>
                                <button type="button" class="{{ $toolbarButton }}" data-trix-attribute="italic" data-trix-key="i" title="Cursiva (Ctrl+I)" aria-label="Cursiva"><x-lucide-italic class="size-4" aria-hidden="true" /></button>
                                <button type="button" class="{{ $toolbarButton }}" data-trix-attribute="strike" title="Tachado" aria-label="Tachado"><x-lucide-strikethrough class="size-4" aria-hidden="true" /></button>
                                <button type="button" class="{{ $toolbarButton }}" data-trix-attribute="href" data-trix-action="link" data-trix-key="k" title="Enlace (Ctrl+K)" aria-label="Enlace"><x-lucide-link-2 class="size-4" aria-hidden="true" /></button>
                                <span class="mx-1 h-5 w-px bg-border" aria-hidden="true"></span>
                                <button type="button" class="{{ $toolbarButton }}" data-trix-attribute="heading1" title="Subtítulo" aria-label="Subtítulo"><x-lucide-heading-2 class="size-4" aria-hidden="true" /></button>
                                <button type="button" class="{{ $toolbarButton }}" data-trix-attribute="quote" title="Cita destacada" aria-label="Cita"><x-lucide-text-quote class="size-4" aria-hidden="true" /></button>
                                <button type="button" class="{{ $toolbarButton }}" data-trix-attribute="bullet" title="Lista con viñetas" aria-label="Lista con viñetas"><x-lucide-list class="size-4" aria-hidden="true" /></button>
                                <button type="button" class="{{ $toolbarButton }}" data-trix-attribute="number" title="Lista numerada" aria-label="Lista numerada"><x-lucide-list-ordered class="size-4" aria-hidden="true" /></button>
                                <span class="mx-1 h-5 w-px bg-border" aria-hidden="true"></span>
                                <button type="button" class="{{ $toolbarButton }}" data-trix-action="undo" data-trix-key="z" title="Deshacer (Ctrl+Z)" aria-label="Deshacer"><x-lucide-undo-2 class="size-4" aria-hidden="true" /></button>
                                <button type="button" class="{{ $toolbarButton }}" data-trix-action="redo" data-trix-key="shift+z" title="Rehacer" aria-label="Rehacer"><x-lucide-redo-2 class="size-4" aria-hidden="true" /></button>
                            </div>
                            <div data-trix-dialogs>
                                <div data-trix-dialog="href" data-trix-dialog-attribute="href" class="py-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input type="url" name="href" data-trix-input required placeholder="Pega el enlace (https://…)" aria-label="Dirección del enlace" class="{{ $input }} min-w-0 flex-1 py-2">
                                        <input type="button" value="Enlazar" data-trix-method="setAttribute" class="{{ Ui::panelButton() }} cursor-pointer">
                                        <input type="button" value="Quitar enlace" data-trix-method="removeAttribute" class="{{ Ui::panelButton('ghost') }} cursor-pointer">
                                    </div>
                                </div>
                            </div>
                        </trix-toolbar>
                        <input id="field-body-input" type="hidden" name="body" value="{{ old('body', $post?->body) }}">
                        <trix-editor id="field-body" input="field-body-input" toolbar="field-body-toolbar" aria-label="Texto de la publicación"
                            placeholder="Escribe aquí. Enter empieza un párrafo nuevo; usa «Subtítulo» para separar las partes y «Cita» para una frase especial."
                            class="prose-ak max-h-[70vh] overflow-y-auto px-5 py-4"></trix-editor>
                    </div>
                    @error('body')<p class="mt-1.5 text-sm text-danger">{{ $message }}</p>@else<p class="mt-1.5 text-xs text-muted">Las fotos no van dentro del texto: usa la portada y la galería (se optimizan solas).</p>@enderror
                </div>
            </x-panel.card>

            {{-- Portada y video --}}
            <x-panel.card title="Portada y video">
                <div class="grid gap-5">
                    <x-panel.image-field name="cover" label="Portada" :value="$post?->cover" aspect="aspect-[16/10]" hint="Horizontal se ve mejor. Si no eliges una, se usa la primera foto de la galería." />
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-panel.field label="Descripción de la portada (opcional)" name="coverAlt" :value="$post?->cover_alt" maxlength="200" placeholder="Novios caminando entre la neblina" hint="Ayuda a quien usa lector de pantalla y a Google." />
                        <x-panel.field label="Video (opcional)" name="videoUrl" type="url" :value="$post?->video_url" placeholder="https://youtu.be/…" hint="Enlace de YouTube o Vimeo: se verá dentro del artículo." />
                    </div>
                </div>
            </x-panel.card>

            {{-- Buscadores --}}
            <x-panel.card title="Google y al compartir (opcional)">
                <p class="mb-4 text-sm text-muted">Si lo dejas vacío, se usan el título y la entradilla. Así se verá en Google:</p>
                <div class="mb-5 rounded-xl border border-border bg-background p-4" aria-hidden="true">
                    <p class="truncate text-xs text-muted">akstudios.jhamilmc.com › actualidad › <span x-text="slug || autoSlug || 'tu-publicacion'"></span></p>
                    <p class="mt-1 truncate text-lg text-[#8ab4f8]" x-text="(seoTitle || title || 'Título de la publicación') + ' · AK Studios'"></p>
                    <p class="mt-0.5 line-clamp-2 text-sm text-text/70" x-text="seoDescription || excerpt || 'La entradilla o el comienzo del texto.'"></p>
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-panel.field label="Dirección" name="slug" class="sm:col-span-2" hint="Solo minúsculas, números y guiones. Si la publicación ya se compartió, cambiarla rompe ese enlace.">
                        <div class="flex items-stretch overflow-hidden rounded-xl border border-border bg-background focus-within:border-primary">
                            <span class="hidden items-center bg-surface px-3 text-sm text-muted sm:flex">/actualidad/</span>
                            <input id="field-slug" name="slug" value="{{ old('slug', $post?->slug) }}" x-model="slug" maxlength="120" :placeholder="autoSlug || 'se-crea-del-titulo'" class="min-w-0 flex-1 bg-transparent px-3 py-2.5 font-mono text-sm focus:outline-none">
                        </div>
                    </x-panel.field>
                    <x-panel.field label="Título para Google" name="seoTitle">
                        <input id="field-seoTitle" name="seoTitle" value="{{ old('seoTitle', $post?->seo_title) }}" x-model="seoTitle" maxlength="70" class="{{ $input }}">
                        <p class="mt-1 text-right text-xs text-muted" x-text="`${seoTitle.length} / 70`"></p>
                    </x-panel.field>
                    <x-panel.field label="Descripción para Google" name="seoDescription">
                        <textarea id="field-seoDescription" name="seoDescription" x-model="seoDescription" rows="2" maxlength="160" class="{{ $input }}">{{ old('seoDescription', $post?->seo_description) }}</textarea>
                        <p class="mt-1 text-right text-xs text-muted" x-text="`${seoDescription.length} / 160`"></p>
                    </x-panel.field>
                </div>
            </x-panel.card>
        </div>

        {{-- Publicación --}}
        <aside class="space-y-6 xl:sticky xl:top-6">
            <x-panel.card title="Publicación">
                <x-slot:actions><span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $tone[$state] }}">{{ $state === 'nueva' ? 'Nueva' : News::STATUS_LABELS[$state] }}</span></x-slot:actions>
                <fieldset>
                    <legend class="sr-only">Cómo publicar</legend>
                    <div class="space-y-2">
                        @foreach (['draft' => ['Borrador', 'Solo la ve el equipo.', 'file-pen'], 'now' => [$state === 'publicada' ? 'Publicada' : 'Publicar ahora', $state === 'publicada' ? 'Desde el '.Ui::dateTime($post->published_at, false).'.' : 'Aparece en la web al guardar.', 'sparkles'], 'schedule' => ['Programar', 'Sale sola el día y la hora que elijas.', 'calendar-clock']] as $value => [$label, $hint, $icon])
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-border p-3 has-[:checked]:border-primary has-[:checked]:bg-primary/10 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary">
                                <input type="radio" name="publish" value="{{ $value }}" x-model="publish" @checked($publish === $value) class="sr-only">
                                <x-dynamic-component :component="'lucide-'.$icon" class="mt-0.5 size-5 shrink-0 text-primary" aria-hidden="true" />
                                <span><span class="block text-sm font-medium">{{ $label }}</span><span class="block text-xs text-muted">{{ $hint }}</span></span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div x-show="publish === 'schedule'" x-cloak class="mt-3">
                    <x-panel.field label="Fecha y hora (Lima)" name="publishAt">
                        <input id="field-publishAt" type="datetime-local" name="publishAt" value="{{ $publishAt }}" class="{{ $input }}" @error('publishAt') aria-invalid="true" @enderror>
                    </x-panel.field>
                </div>
                @error('publish')<p class="mt-2 text-sm text-danger">{{ $message }}</p>@enderror

                <div class="mt-5 space-y-3 border-t border-border pt-5">
                    <x-panel.check name="featured" label="Destacada" hint="Sale grande al inicio de Actualidad." :checked="$post?->featured ?? false" />
                    <x-panel.check name="allowComments" label="Permitir comentarios" hint="Los revisas antes de que se vean." :checked="$post?->allow_comments ?? true" />
                </div>

                <div class="mt-5 space-y-4 border-t border-border pt-5">
                    <x-panel.field label="Autor" name="authorName" :value="$post?->author_name ?? auth()->user()->name" maxlength="120" hint="Como se firma en la web." />
                    <x-panel.field label="Botón «Reservar» para…" name="serviceId" hint="El artículo invita a reservar este servicio.">
                        <select id="field-serviceId" name="serviceId" class="{{ $input }}">
                            <option value="">Cualquier servicio</option>
                            @foreach ($services as $s)
                                <option value="{{ $s->id }}" @selected(old('serviceId', $post?->service_id) === $s->id)>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </x-panel.field>
                </div>

                <button type="submit" class="{{ Ui::panelButton('primary', 'mt-6 w-full') }}">
                    <x-lucide-save class="size-4" aria-hidden="true" /> <span x-text="submitLabel">{{ $post ? 'Guardar' : 'Guardar borrador' }}</span>
                </button>
                @if (! $post)
                    <p class="mt-2 text-center text-xs text-muted">Después de guardar podrás subir la galería y ver la vista previa.</p>
                @endif
            </x-panel.card>

            @if ($post && $state === 'publicada')
                <x-panel.card title="Cómo le va">
                    <dl class="grid grid-cols-3 gap-2 text-center">
                        @foreach ([['Lecturas', $post->views_count, 'eye'], ['Me gusta', $post->likes_count, 'heart'], ['Comentarios', $post->comments_count, 'message-circle']] as [$label, $n, $icon])
                            <div class="rounded-xl bg-elevated px-2 py-3">
                                <x-dynamic-component :component="'lucide-'.$icon" class="mx-auto size-4 text-primary" aria-hidden="true" />
                                <dd class="mt-1 font-display text-2xl font-bold tabular-nums">{{ $n }}</dd>
                                <dt class="text-xs text-muted">{{ $label }}</dt>
                            </div>
                        @endforeach
                    </dl>
                </x-panel.card>
            @endif
        </aside>
    </form>

    @if ($post)
        {{-- Galería de la publicación --}}
        <x-panel.card id="galeria" title="Galería · {{ $photos->count() }} {{ $photos->count() === 1 ? 'foto' : 'fotos' }}" class="mt-8 max-w-5xl scroll-mt-6">
            <p class="mb-4 text-sm text-muted">Se ven después del texto, en mosaico, y se abren en grande con un toque. Cada foto se guarda liviana (miniatura y 1920 px) y sin datos de ubicación.</p>
            <div class="space-y-3" x-data="galleryUploader(@js(['url' => route('panel.news.photos.store', $post), 'kind' => '']))">
                <label @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; upload($event.dataTransfer.files)"
                    :class="[over ? 'border-primary bg-primary/10' : 'border-border hover:border-primary/60', busy ? 'pointer-events-none opacity-70' : '']"
                    class="flex cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed p-8 text-center transition-colors">
                    <x-lucide-image-plus class="size-8 text-primary" aria-hidden="true" />
                    <span class="font-medium" x-text="busy ? `Subiendo ${done} de ${total}…` : 'Arrastra las fotos aquí o toca para elegirlas'">Arrastra las fotos aquí o toca para elegirlas</span>
                    <span class="text-xs text-muted">JPG, PNG, WebP o AVIF, hasta {{ \App\Services\PortfolioService::MAX_UPLOAD_MB }} MB cada una. Puedes elegir varias a la vez.</span>
                    <input x-ref="input" type="file" accept="image/*" multiple class="sr-only" :disabled="busy" @change="upload($event.target.files)">
                    <span x-show="!busy" class="{{ Ui::panelButton('outline', 'pointer-events-none mt-2') }}"><x-lucide-upload class="size-4" aria-hidden="true" /> Elegir fotos</span>
                </label>
                <div x-show="busy" x-cloak class="h-2 overflow-hidden rounded-full bg-elevated" role="progressbar" :aria-valuenow="done" aria-valuemin="0" :aria-valuemax="total">
                    <div class="h-full bg-primary transition-all" :style="`width: ${total ? (done / total) * 100 : 0}%`"></div>
                </div>
                <ul x-show="errors.length" x-cloak class="space-y-1 rounded-xl border border-danger/40 bg-danger/10 p-3 text-sm" role="alert">
                    <template x-for="e in errors" :key="e"><li x-text="e"></li></template>
                </ul>
            </div>

            @if ($photos->isNotEmpty())
                <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($photos as $i => $p)
                        <li class="overflow-hidden rounded-xl border border-border bg-background">
                            <div class="relative aspect-square">
                                <img src="{{ $p->thumbUrl() }}" alt="{{ $p->original_name }}" loading="lazy" class="absolute inset-0 size-full object-cover">
                                <span class="absolute left-2 top-2 rounded-md bg-black/60 px-1.5 py-0.5 text-xs font-semibold text-white">{{ $i + 1 }}</span>
                                @if ($i === 0 && ! $post->cover)
                                    <span class="absolute right-2 top-2 rounded-md bg-primary px-1.5 py-0.5 text-[11px] font-semibold text-on-primary">Portada</span>
                                @endif
                            </div>
                            <div class="flex items-center justify-between gap-1 p-1.5">
                                <div class="flex">
                                    @foreach ([-1 => ['chevron-left', 'Mover antes'], 1 => ['chevron-right', 'Mover después']] as $dir => [$icon, $label])
                                        <form method="POST" action="{{ route('panel.news.photos.move', [$post, $p]) }}">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="dir" value="{{ $dir }}">
                                            <button type="submit" @disabled(($dir < 0 && $i === 0) || ($dir > 0 && $i === $photos->count() - 1))
                                                class="rounded-lg p-1.5 text-muted hover:bg-elevated hover:text-text disabled:opacity-30" aria-label="{{ $label }} (foto {{ $i + 1 }})">
                                                <x-dynamic-component :component="'lucide-'.$icon" class="size-4" aria-hidden="true" />
                                            </button>
                                        </form>
                                    @endforeach
                                </div>
                                <form method="POST" action="{{ route('panel.news.photos.destroy', [$post, $p]) }}" x-data @submit="if (!confirm('¿Quitar esta foto de la galería?')) $event.preventDefault()">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg p-1.5 text-muted hover:bg-elevated hover:text-danger" aria-label="Quitar foto {{ $i + 1 }}"><x-lucide-trash-2 class="size-4" aria-hidden="true" /></button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel.card>

        <div class="mt-6"><x-panel.delete-button :action="route('panel.news.destroy', $post)" what="esta publicación, su galería, sus Me gusta y sus comentarios" /></div>
    @endif
@endsection
