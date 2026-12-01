{{--
    Lista de elementos editables (servicios, extras, promociones…): miniatura
    opcional, título, etiquetas y detalle; cada fila lleva a su edición.
    $items: lista de [url, title, detail?, image?, dimmed?, badges? [[texto, tono]]].
    Tonos: gold, muted, success, danger. Traslado de ItemList.tsx.
--}}
@props(['items', 'empty', 'showImage' => false])
@php
    $tones = ['gold' => 'bg-primary text-on-primary', 'muted' => 'bg-elevated text-muted', 'success' => 'bg-success/15 text-success', 'danger' => 'bg-danger/15 text-danger'];
@endphp
@if (count($items) === 0)
    <x-panel.empty-state :title="$empty" />
@else
    <ul class="divide-y divide-border overflow-hidden rounded-2xl border border-border">
        @foreach ($items as $item)
            <li>
                <a href="{{ $item['url'] }}" class="flex items-center gap-4 bg-surface p-4 hover:bg-elevated {{ ! empty($item['dimmed']) ? 'opacity-60' : '' }}">
                    @if ($showImage)
                        <span class="relative size-14 shrink-0 overflow-hidden rounded-xl border border-border bg-background">
                            @if (! empty($item['image']))
                                <img src="{{ \App\Support\Img::src($item['image'], 400) }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">
                            @else
                                <x-lucide-image class="absolute inset-0 m-auto size-5 text-muted" aria-hidden="true" />
                            @endif
                        </span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ $item['title'] }}</span>
                            @foreach ($item['badges'] ?? [] as [$label, $tone])
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $tones[$tone] }}">{{ $label }}</span>
                            @endforeach
                        </span>
                        @if (! empty($item['detail']))
                            <span class="mt-0.5 block truncate text-sm text-muted">{{ $item['detail'] }}</span>
                        @endif
                    </span>
                    <x-lucide-chevron-right class="size-5 shrink-0 text-muted" aria-hidden="true" />
                </a>
            </li>
        @endforeach
    </ul>
@endif
