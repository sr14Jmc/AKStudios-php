{{--
    Panel → Actualidad: publicaciones con filtro por estado (borradores y
    programadas arriba), contadores de lecturas, Me gusta y comentarios, y
    acceso a los comentarios por revisar.
--}}
@extends('layouts.panel', ['title' => 'Actualidad'])
@use('App\Support\Ui')
@use('App\Domain\News')

@section('content')
    <x-panel.page-title title="Actualidad" description="Historias, consejos y novedades del estudio. Escribes una vez y la web les pone su diseño, su página y su tarjeta.">
        <x-slot:actions>
            <a href="{{ route('panel.news.comments') }}" class="{{ Ui::panelButton('outline') }}">
                <x-lucide-messages-square class="size-4" aria-hidden="true" /> Comentarios
                @if ($pending > 0)<span class="rounded-full bg-primary px-2 py-0.5 text-xs font-semibold text-on-primary">{{ $pending }}</span>@endif
            </a>
            <a href="{{ route('panel.news.create') }}" class="{{ Ui::panelButton() }}"><x-lucide-plus class="size-4" aria-hidden="true" /> Nueva publicación</a>
        </x-slot:actions>
    </x-panel.page-title>

    @if ($pending > 0)
        <a href="{{ route('panel.news.comments') }}" class="mb-6 flex items-center gap-3 rounded-2xl border border-primary/40 bg-primary/10 p-4 text-sm transition-colors hover:border-primary">
            <x-lucide-message-circle-warning class="size-5 shrink-0 text-primary" aria-hidden="true" />
            <span>{{ $pending === 1 ? '1 comentario espera' : $pending.' comentarios esperan' }} tu revisión antes de verse en la web. <span class="font-medium text-primary underline">Revisar</span></span>
        </a>
    @endif

    <nav aria-label="Filtrar por estado" class="-mx-4 mb-6 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:px-0">
        @foreach (['' => 'Todas', 'publicada' => 'Publicadas', 'programada' => 'Programadas', 'borrador' => 'Borradores'] as $value => $label)
            @php $active = (string) $status === (string) $value; @endphp
            <a href="{{ route('panel.news', $value === '' ? [] : ['estado' => $value]) }}" @if ($active) aria-current="page" @endif
                class="shrink-0 whitespace-nowrap rounded-full border px-4 py-1.5 text-sm {{ $active ? 'border-primary bg-primary text-on-primary' : 'border-border text-text/80 hover:border-primary/60' }}">{{ $label }}</a>
        @endforeach
    </nav>

    @php
        $tone = ['publicada' => 'success', 'programada' => 'gold', 'borrador' => 'muted'];
        $items = $posts->map(function ($p) use ($tone) {
            $state = $p->status();
            $when = match ($state) {
                'publicada' => 'Publicada el '.Ui::dateTime($p->published_at, false),
                'programada' => 'Sale el '.Ui::dateTime($p->published_at),
                default => 'Editado el '.Ui::dateTime($p->updated_at),
            };
            $stats = $state === 'publicada'
                ? " · {$p->views_count} ".($p->views_count === 1 ? 'lectura' : 'lecturas')." · {$p->likes_count} Me gusta · {$p->comments_count} ".($p->comments_count === 1 ? 'comentario' : 'comentarios')
                : '';

            return [
                'url' => route('panel.news.edit', $p),
                'title' => $p->title,
                'image' => $p->coverUrl(thumb: true),
                'detail' => $when.$stats,
                'dimmed' => $state === 'borrador',
                'badges' => array_values(array_filter([
                    [News::STATUS_LABELS[$state], $tone[$state]],
                    [$p->categoryLabel(), 'muted'],
                    $p->featured ? ['Destacada', 'gold'] : null,
                    $p->pending_count > 0 ? [$p->pending_count.' por revisar', 'danger'] : null,
                ])),
            ];
        })->all();
    @endphp

    @if ($posts->isEmpty() && ! $status)
        <x-panel.empty-state title="Todavía no hay publicaciones">
            Cuenta cómo fue una sesión, comparte un consejo o anuncia una novedad.
            <div class="mt-4"><a href="{{ route('panel.news.create') }}" class="{{ Ui::panelButton() }}"><x-lucide-pen-line class="size-4" aria-hidden="true" /> Escribir la primera</a></div>
        </x-panel.empty-state>
    @else
        <x-panel.item-list :items="$items" empty="No hay publicaciones en este estado." show-image />
    @endif
@endsection
