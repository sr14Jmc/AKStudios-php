{{-- Una tarjeta por servicio, con foto (o marcador), "Desde S/ X" y zoom al pasar. Cada una lleva a sus paquetes. Recibe $section. --}}
@php $content = app(\App\Services\WebContentService::class); @endphp
<x-web.section id="servicios" :eyebrow="$section['eyebrow'] ?: null" :title="$section['title']" :description="$section['description'] ?: null">
    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($content->categories() as $i => $category)
            @php $from = $content->startingPrice($category->id); @endphp
            <x-web.reveal :delay="($i % 3) * 80">
                <a href="/paquetes?categoria={{ $category->id }}" class="group relative block overflow-hidden rounded-[var(--radius-card)] border border-border">
                    <x-web.photo :src="$category->image" :alt="$category->name" :tone="$category->tone" class="aspect-[4/3] transition-transform duration-700 group-hover:scale-105 sm:aspect-[4/5]" />
                    <div class="absolute inset-0 bg-gradient-to-t from-black via-black/40 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 p-6">
                        @if ($from !== null)
                            <p class="mb-1 text-xs font-semibold uppercase tracking-[0.2em] text-primary">Desde {{ \App\Support\Ui::soles($from) }}</p>
                        @endif
                        <h3 class="flex items-center justify-between gap-2 font-display text-2xl font-bold">
                            {{ $category->name }}
                            <x-lucide-arrow-up-right class="size-5 shrink-0 text-primary transition-transform group-hover:translate-x-1 group-hover:-translate-y-1" aria-hidden="true" />
                        </h3>
                        <p class="mt-2 text-sm text-text/75">{{ $category->summary }}</p>
                    </div>
                </a>
            </x-web.reveal>
        @endforeach
    </div>
</x-web.section>
