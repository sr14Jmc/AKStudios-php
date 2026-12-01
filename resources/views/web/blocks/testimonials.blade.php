{{-- Testimonios en tarjetas con comillas doradas y foto opcional. Sin ninguno visible, no aparece. Recibe $section. --}}
@php $testimonials = app(\App\Services\WebContentService::class)->testimonials(); @endphp
@if ($testimonials->isNotEmpty())
    <x-web.section :eyebrow="$section['eyebrow'] ?: null" :title="$section['title']" :description="$section['description'] ?: null" centered>
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($testimonials as $i => $t)
                <x-web.reveal :delay="$i * 100">
                    <figure class="flex h-full flex-col rounded-[var(--radius-card)] border border-border bg-surface p-8">
                        <x-lucide-quote class="size-8 text-primary" aria-hidden="true" />
                        <blockquote class="mt-4 flex-1 font-display text-xl leading-relaxed">“{{ $t->quote }}”</blockquote>
                        <figcaption class="mt-6 flex items-center gap-3 text-sm">
                            @if ($t->image)
                                <x-web.photo :src="$t->image" :alt="$t->name" sizes="44px" class="size-11 shrink-0 rounded-full" />
                            @endif
                            <span><span class="font-semibold">{{ $t->name }}</span><span class="text-muted"> · {{ $t->event }}</span></span>
                        </figcaption>
                    </figure>
                </x-web.reveal>
            @endforeach
        </div>
    </x-web.section>
@endif
