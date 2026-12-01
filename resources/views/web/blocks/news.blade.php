{{-- Bloque del inicio «Actualidad»: las 3 últimas publicaciones y enlace al listado. Sin ninguna publicada, no aparece. Recibe $section. --}}
@php $latest = app(\App\Services\NewsService::class)->latest(3); @endphp
@if ($latest->isNotEmpty())
    <x-web.section :eyebrow="$section['eyebrow'] ?: null" :title="$section['title']" :description="$section['description'] ?: null">
        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($latest as $i => $post)
                <li class="{{ $i === 2 ? 'sm:hidden lg:block' : '' }}"><x-web.reveal :delay="$i * 100" class="h-full"><x-web.news-card :post="$post" /></x-web.reveal></li>
            @endforeach
        </ul>
        <div class="mt-10 text-center">
            <x-web.button href="/actualidad" variant="outline">Ver todas las publicaciones <x-lucide-arrow-right class="size-4" aria-hidden="true" /></x-web.button>
        </div>
    </x-web.section>
@endif
