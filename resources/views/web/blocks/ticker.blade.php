{{-- Franja con los nombres de los servicios que se desplaza sin fin. La lista va duplicada para que el bucle sea continuo. --}}
@php $items = app(\App\Services\WebContentService::class)->categories()->pluck('name'); @endphp
<section aria-label="Servicios" class="overflow-hidden border-y border-border bg-surface/50 py-6">
    <div class="animate-marquee flex w-max">
        @foreach ([false, true] as $hidden)
            <ul class="flex shrink-0 items-center gap-10 pr-10" @if ($hidden) aria-hidden="true" @endif>
                @foreach ($items as $item)
                    <li class="flex items-center gap-10 font-display text-2xl whitespace-nowrap text-text/80 sm:text-3xl">{{ $item }}<span class="size-2 rounded-full bg-primary" aria-hidden="true"></span></li>
                @endforeach
            </ul>
        @endforeach
    </div>
</section>
