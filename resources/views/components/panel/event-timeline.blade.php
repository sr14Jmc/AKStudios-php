{{-- Historial de una solicitud: cada cambio con fecha, quién lo hizo y su nota (SPEC cap. 10.5). --}}
@props(['events'])
<ol class="space-y-4 border-l border-border pl-5">
    @foreach ($events as $e)
        <li class="relative">
            <span class="absolute -left-[25px] top-1.5 size-2.5 rounded-full bg-primary" aria-hidden="true"></span>
            <p class="text-sm">
                @if ($e->from_status && $e->from_status !== $e->to_status)
                    {{ \App\Domain\RequestStatus::label($e->from_status) }} → <strong>{{ \App\Domain\RequestStatus::label($e->to_status) }}</strong>
                @else
                    <strong>{{ \App\Domain\RequestStatus::label($e->to_status) }}</strong>
                @endif
            </p>
            <p class="text-xs text-muted">{{ \App\Support\Ui::dateTime($e->created_at) }} · {{ $e->user?->name ?? 'Web' }}</p>
            @if ($e->note)
                <p class="mt-1 text-sm text-text/80">{{ $e->note }}</p>
            @endif
        </li>
    @endforeach
</ol>
