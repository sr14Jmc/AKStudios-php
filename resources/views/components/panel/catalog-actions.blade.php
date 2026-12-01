{{--
    Acciones de una fila del catálogo (servicios y paquetes): mostrar u
    ocultar en la web (ojo), editar (lápiz) y eliminar (papelera).
    Si algo lo usa ($blocked = motivo), la papelera no elimina: explica por
    qué y sugiere ocultarlo. Va dentro de una fila flex-wrap; el slot permite
    agregar botones antes (la estrella de "destacar" en paquetes).
    Props: name, active, toggleUrl, editUrl, deleteUrl, blocked (texto o null),
    deleteNote (se agrega a la pregunta de confirmación).
--}}
@props(['name', 'active', 'toggleUrl', 'editUrl', 'deleteUrl', 'blocked' => null, 'deleteNote' => ''])
@php $icon = 'rounded-lg p-2 text-muted hover:bg-elevated hover:text-text'; @endphp
<div x-data="{ why: false }" class="contents">
    <div class="flex shrink-0 items-center gap-1">
        {{ $slot }}
        <form method="POST" action="{{ $toggleUrl }}">
            @csrf @method('PUT')
            <button type="submit" title="{{ $active ? 'Ocultar de la web' : 'Mostrar en la web' }}" aria-label="{{ ($active ? 'Ocultar ' : 'Mostrar ').$name }}" class="{{ $icon }}">
                @if ($active)<x-lucide-eye class="size-5" />@else<x-lucide-eye-off class="size-5" />@endif
            </button>
        </form>
        <a href="{{ $editUrl }}" title="Editar" aria-label="Editar {{ $name }}" class="{{ $icon }}"><x-lucide-pencil class="size-5" /></a>
        @if ($blocked)
            <button type="button" @click="why = !why" :aria-expanded="why" title="No se puede eliminar" aria-label="Eliminar {{ $name }}: no disponible, ver motivo"
                class="rounded-lg p-2 text-muted/40 hover:bg-elevated hover:text-muted">
                <x-lucide-trash-2 class="size-5" />
            </button>
        @else
            <form method="POST" action="{{ $deleteUrl }}" @submit="if (!confirm({{ \Illuminate\Support\Js::from('¿Eliminar «'.$name.'»'.$deleteNote.'? No se puede deshacer.') }})) $event.preventDefault()">
                @csrf @method('DELETE')
                <button type="submit" title="Eliminar" aria-label="Eliminar {{ $name }}" class="rounded-lg p-2 text-muted hover:bg-danger/10 hover:text-danger">
                    <x-lucide-trash-2 class="size-5" />
                </button>
            </form>
        @endif
    </div>
    @if ($blocked)
        <p x-show="why" x-cloak role="status" class="basis-full rounded-xl bg-elevated px-3 py-2 text-sm text-muted">
            <x-lucide-lock class="mr-1 inline size-4 align-[-3px]" aria-hidden="true" /> {{ $blocked }}
        </p>
    @endif
</div>
