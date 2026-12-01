{{--
    Panel → Actualidad → Comentarios: lo que escribieron los lectores. Los
    nuevos esperan "Por revisar" y solo se ven en la web cuando se publican;
    se pueden ocultar después o borrar.
--}}
@extends('layouts.panel', ['title' => 'Comentarios'])
@use('App\Support\Ui')
@use('App\Domain\News')

@section('content')
    <x-panel.page-title title="Comentarios" description="Revisa lo que escriben los lectores antes de que se vea en la web.">
        <x-slot:back><x-panel.back-link :href="route('panel.news')">Actualidad</x-panel.back-link></x-slot:back>
    </x-panel.page-title>

    <nav aria-label="Filtrar comentarios" class="-mx-4 mb-6 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
        @foreach (News::COMMENT_LABELS as $value => $label)
            @php $active = $status === $value; @endphp
            <a href="{{ route('panel.news.comments', ['estado' => $value]) }}" @if ($active) aria-current="page" @endif
                class="inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-full border px-4 py-1.5 text-sm {{ $active ? 'border-primary bg-primary text-on-primary' : 'border-border text-text/80 hover:border-primary/60' }}">
                {{ $value === 'aprobado' ? 'Publicados' : ($value === 'oculto' ? 'Ocultos' : $label) }}
                <span class="tabular-nums {{ $active ? 'text-on-primary/70' : 'text-muted' }}">{{ $counts[$value] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    @if ($comments->isEmpty())
        <x-panel.empty-state :title="$status === 'pendiente' ? 'No hay comentarios por revisar' : 'No hay comentarios aquí'">
            @if ($status === 'pendiente')Cuando un lector comente una publicación, aparecerá aquí para que lo revises.@endif
        </x-panel.empty-state>
    @else
        <ul class="space-y-4">
            @foreach ($comments as $c)
                <li class="rounded-2xl border border-border bg-surface p-5">
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                        <p class="text-sm">
                            <strong>{{ $c->name }}</strong>
                            <span class="text-muted">en</span>
                            @if ($c->post)
                                <a href="{{ route('panel.news.edit', $c->post) }}" class="text-primary hover:underline">{{ $c->post->title }}</a>
                            @endif
                        </p>
                        <time datetime="{{ $c->created_at->toIso8601String() }}" class="text-xs text-muted">{{ Ui::dateTime($c->created_at) }}</time>
                    </div>
                    <p class="mt-3 whitespace-pre-line break-words rounded-xl bg-background p-4 text-sm leading-relaxed">{{ $c->body }}</p>
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        @if ($c->status !== 'aprobado')
                            <form method="POST" action="{{ route('panel.news.comments.update', $c) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="aprobado">
                                <button type="submit" class="{{ Ui::panelButton() }}"><x-lucide-check class="size-4" aria-hidden="true" /> Publicar</button>
                            </form>
                        @endif
                        @if ($c->status !== 'oculto')
                            <form method="POST" action="{{ route('panel.news.comments.update', $c) }}">
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="oculto">
                                <button type="submit" class="{{ Ui::panelButton('outline') }}"><x-lucide-eye-off class="size-4" aria-hidden="true" /> Ocultar</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('panel.news.comments.destroy', $c) }}" x-data @submit="if (!confirm('¿Borrar este comentario? No se puede deshacer.')) $event.preventDefault()">
                            @csrf @method('DELETE')
                            <button type="submit" class="{{ Ui::panelButton('ghost') }} text-danger"><x-lucide-trash-2 class="size-4" aria-hidden="true" /> Borrar</button>
                        </form>
                        @if ($c->post && $c->status === 'aprobado' && $c->post->isPublished())
                            <a href="{{ $c->post->url() }}#comentarios" target="_blank" rel="noopener" class="ml-auto text-sm text-primary hover:underline">Ver en la web</a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
