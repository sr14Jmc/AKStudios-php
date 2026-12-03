{{-- Tarjetas de otras promociones vigentes (página de una promoción). Recibe $others y $heading. --}}
@if ($others->isNotEmpty())
    <section class="mx-auto max-w-6xl px-4 pb-20 sm:px-6 lg:px-8" aria-labelledby="otras-promociones">
        <h2 id="otras-promociones" class="mb-6 font-display text-2xl font-bold">{{ $heading }}</h2>
        <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($others as $o)
                <li>
                    <a href="{{ $o->url() }}" class="group block h-full overflow-hidden rounded-[var(--radius-card)] border border-border bg-surface transition-colors hover:border-primary/60">
                        <x-web.photo :src="$o->image" :alt="$o->title" tone="from-primary/40 via-amber-900/30 to-stone-950" class="aspect-[16/10]" />
                        <div class="p-5">
                            <h3 class="font-display text-xl font-bold group-hover:text-primary">{{ $o->title }}</h3>
                            <p class="mt-2 line-clamp-2 text-sm text-muted">{{ $o->description }}</p>
                            @if ($o->price_cents !== null)
                                <p class="mt-3 font-semibold text-primary">{{ \App\Support\Ui::soles($o->price_cents) }}</p>
                            @endif
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
