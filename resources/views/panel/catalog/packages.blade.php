{{--
    Paquetes agrupados por servicio, con atajos de un clic: destacar como
    "Más elegido" (estrella) y mostrar u ocultar en la web (ojo).
    Traslado de PackagesView.tsx y PackageList.tsx.
--}}
@extends('layouts.panel', ['title' => 'Paquetes'])
@use('App\Support\Ui')

@section('content')
    <x-panel.page-title title="Paquetes" description="Lo que cambies aquí se publica en la web enseguida. La estrella destaca un paquete como «Más elegido» y el ojo lo muestra u oculta.">
        <x-slot:actions><a href="{{ route('panel.packages.create') }}" class="{{ Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nuevo paquete</a></x-slot:actions>
    </x-panel.page-title>

    <div class="space-y-8">
        @foreach ($categories as $category)
            @php $items = $packages->where('category_id', $category->id); @endphp
            @continue($items->isEmpty())
            <section aria-labelledby="cat-{{ $category->id }}">
                <h2 id="cat-{{ $category->id }}" class="mb-3 text-xs font-semibold uppercase tracking-[0.2em] text-primary">
                    {{ $category->name }} @unless ($category->active)<span class="ml-2 rounded-full bg-elevated px-2 py-0.5 text-[11px] normal-case tracking-normal text-muted">Servicio oculto</span>@endunless
                </h2>
                <ul class="divide-y divide-border overflow-hidden rounded-2xl border border-border">
                    @foreach ($items as $p)
                        <li class="flex flex-wrap items-center gap-x-4 gap-y-3 bg-surface p-4 {{ $p->active ? '' : 'opacity-60' }}">
                            <div class="min-w-0 flex-1 basis-56">
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('panel.packages.edit', $p) }}" class="font-medium hover:text-primary">{{ $p->name }}</a>
                                    @if ($p->badge)<span class="rounded-full bg-primary px-2 py-0.5 text-[11px] font-bold text-on-primary">{{ $p->badge }}</span>@endif
                                    @unless ($p->active)<span class="rounded-full bg-elevated px-2 py-0.5 text-[11px] text-muted">Oculto</span>@endunless
                                </div>
                                <p class="mt-1 text-sm text-muted">
                                    <span class="font-semibold tabular-nums text-text">{{ Ui::soles($p->price_cents) }}</span>
                                    @if ($p->regular_price_cents !== null)<span class="ml-2 line-through">{{ Ui::soles($p->regular_price_cents) }}</span>@endif
                                    <span class="ml-2">· {{ $p->duration }} · {{ $p->delivery }}</span>
                                </p>
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <form method="POST" action="{{ route('panel.packages.featured', $p) }}">
                                    @csrf @method('PUT')
                                    <button type="submit" title="{{ $p->badge ? 'Quitar destacado' : 'Destacar como Más elegido' }}" aria-label="{{ $p->badge ? 'Quitar destacado de '.$p->name : 'Destacar '.$p->name }}"
                                        class="rounded-lg p-2 hover:bg-elevated {{ $p->badge ? 'text-primary' : 'text-muted' }}">
                                        <x-lucide-star class="size-5" :fill="$p->badge ? 'currentColor' : 'none'" />
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('panel.packages.active', $p) }}">
                                    @csrf @method('PUT')
                                    <button type="submit" title="{{ $p->active ? 'Ocultar de la web' : 'Mostrar en la web' }}" aria-label="{{ ($p->active ? 'Ocultar ' : 'Mostrar ').$p->name }}" class="rounded-lg p-2 text-muted hover:bg-elevated hover:text-text">
                                        @if ($p->active)<x-lucide-eye class="size-5" />@else<x-lucide-eye-off class="size-5" />@endif
                                    </button>
                                </form>
                                <a href="{{ route('panel.packages.edit', $p) }}" aria-label="Editar {{ $p->name }}" class="rounded-lg p-2 text-muted hover:bg-elevated hover:text-text"><x-lucide-pencil class="size-5" /></a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
@endsection
