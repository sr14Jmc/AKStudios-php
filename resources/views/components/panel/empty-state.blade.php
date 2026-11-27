{{-- Aviso de lista vacía. --}}
@props(['title'])
<div class="flex flex-col items-center rounded-2xl border border-dashed border-border px-6 py-14 text-center">
    <x-lucide-inbox class="size-8 text-muted" aria-hidden="true" />
    <p class="mt-3 font-medium">{{ $title }}</p>
    @if (trim($slot) !== '')
        <div class="mt-1 text-sm text-muted">{{ $slot }}</div>
    @endif
</div>
