{{-- Botón "Eliminar" con confirmación en la misma línea. $action: URL (DELETE); $what: "esta promoción". Traslado de DeleteButton.tsx. --}}
@props(['action', 'what'])
<div x-data="{ confirming: false }" class="flex flex-wrap items-center gap-2">
    <button type="button" x-show="!confirming" @click="confirming = true" class="{{ \App\Support\Ui::panelButton('danger') }}">
        <x-lucide-trash-2 class="size-4" aria-hidden="true" /> Eliminar
    </button>
    <form x-cloak x-show="confirming" method="POST" action="{{ $action }}" class="flex flex-wrap items-center gap-2" role="alert">
        @csrf
        @method('DELETE')
        <span class="text-sm">¿Eliminar {{ $what }}? No se puede deshacer.</span>
        <button type="submit" class="{{ \App\Support\Ui::panelButton('danger') }}">Sí, eliminar</button>
        <button type="button" @click="confirming = false" class="{{ \App\Support\Ui::panelButton('ghost') }}">Cancelar</button>
    </form>
</div>
