{{-- Preguntas frecuentes con <details> nativo: accesible por teclado y funciona sin JavaScript. Sin preguntas, no aparece. Recibe $section. --}}
@php $faqs = app(\App\Services\WebContentService::class)->pages()['faqs']; @endphp
@if ($faqs)
    <x-web.section :eyebrow="$section['eyebrow'] ?: null" :title="$section['title']" :description="$section['description'] ?: null">
        <div class="mx-auto max-w-3xl divide-y divide-border border-y border-border">
            @foreach ($faqs as $f)
                <details class="group py-5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-medium">
                        {{ $f['q'] }}
                        <x-lucide-plus class="size-5 shrink-0 text-primary transition-transform group-open:rotate-45" aria-hidden="true" />
                    </summary>
                    <p class="mt-3 text-muted">{{ $f['a'] }}</p>
                </details>
            @endforeach
        </div>
    </x-web.section>
@endif
