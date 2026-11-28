{{-- Menú agrupado del panel y bloque de la cuenta (nombre, "Mi cuenta" y "Cerrar sesión"). Variables: $nav, $user. --}}
<nav aria-label="Panel" class="flex flex-1 flex-col gap-5 overflow-y-auto">
    @foreach ($nav as $group)
        <div>
            <p class="mb-1.5 px-3 text-[11px] font-semibold uppercase tracking-[0.2em] text-muted">{{ $group['title'] }}</p>
            <div class="flex flex-col gap-0.5">
                @foreach ($group['items'] as $item)
                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                        class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-colors {{ $item['active'] ? 'bg-primary/15 text-primary' : 'text-text/80 hover:bg-elevated hover:text-text' }}">
                        <x-dynamic-component :component="'lucide-'.$item['icon']" class="size-[18px]" aria-hidden="true" />
                        {{ $item['label'] }}
                        @if ($item['badge'] > 0)
                            <span class="ml-auto rounded-full bg-primary px-2 py-0.5 text-[11px] font-bold tabular-nums text-on-primary" aria-label="{{ $item['badge'] }} pendientes">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    @endforeach
</nav>
<div class="border-t border-border pt-4">
    <a href="{{ route('panel.account') }}" @if (request()->routeIs('panel.account')) aria-current="page" @endif title="Mi cuenta: cambiar contraseña"
        class="flex items-center gap-3 rounded-xl px-3 py-2 hover:bg-elevated aria-[current=page]:bg-primary/15">
        <x-lucide-user-cog class="size-[18px] shrink-0 text-muted" aria-hidden="true" />
        <span class="min-w-0">
            <span class="block truncate text-sm font-medium">{{ $user->name }}</span>
            <span class="block truncate text-xs text-muted">{{ $user->email }}</span>
        </span>
    </a>
    <form method="POST" action="{{ route('panel.logout') }}">
        @csrf
        <button type="submit" class="mt-1 flex w-full items-center gap-2 rounded-xl px-3 py-2 text-sm text-muted hover:bg-elevated hover:text-text">
            <x-lucide-log-out class="size-4" aria-hidden="true" /> Cerrar sesión
        </button>
    </form>
</div>
