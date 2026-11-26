{{-- "Cómo trabajamos": línea de tiempo numerada. Los pasos se editan en Panel → Textos de la web. Recibe $section. --}}
@php $steps = app(\App\Services\WebContentService::class)->pages()['process']; @endphp
<x-web.section :eyebrow="$section['eyebrow'] ?: null" :title="$section['title']" :description="$section['description'] ?: null" class="bg-surface/40">
    <ol class="grid gap-6 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ($steps as $i => $step)
            <x-web.reveal :delay="$i * 100">
                <li class="relative h-full border-t border-primary/40 pt-6">
                    <span class="font-display text-5xl font-bold text-primary/30">{{ sprintf('%02d', $i + 1) }}</span>
                    <h3 class="mt-2 text-lg font-semibold">{{ $step['title'] }}</h3>
                    <p class="mt-2 text-sm text-muted">{{ $step['text'] }}</p>
                </li>
            </x-web.reveal>
        @endforeach
    </ol>
</x-web.section>
