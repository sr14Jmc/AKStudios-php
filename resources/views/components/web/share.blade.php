{{--
    Compartir una página en redes: WhatsApp, Facebook, X, Telegram, correo,
    copiar el enlace y «Más…» (el menú del celular: Instagram, TikTok,
    Messenger…). Lógica en resources/js/share.js.
    Props: url, title, text (mensaje; por defecto el título),
    compact (un botón «Compartir» que abre las opciones; para tarjetas).
--}}
@props(['url', 'title', 'text' => null, 'compact' => false])
@php
    $message = trim($text ?: $title);
    $links = [
        ['WhatsApp', 'https://wa.me/?text='.rawurlencode($message."\n".$url), 'hover:border-[#25D366] hover:text-[#25D366]', 'whatsapp'],
        ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url), 'hover:border-[#1877F2] hover:text-[#1877F2]', 'facebook'],
        ['X', 'https://x.com/intent/post?text='.rawurlencode($message).'&url='.rawurlencode($url), 'hover:border-text hover:text-text', 'x'],
        ['Telegram', 'https://t.me/share/url?url='.rawurlencode($url).'&text='.rawurlencode($message), 'hover:border-[#29A9EB] hover:text-[#29A9EB]', 'telegram'],
        ['correo', 'mailto:?subject='.rawurlencode($title).'&body='.rawurlencode($message."\n\n".$url), 'hover:border-primary hover:text-primary', 'mail'],
    ];
    $round = 'grid size-10 shrink-0 place-items-center rounded-full border border-border text-muted transition-colors';
@endphp
<div x-data="shareMenu(@js(['url' => $url, 'title' => $title, 'text' => $message]))"
    {{ $attributes->merge(['class' => $compact ? 'relative' : 'flex flex-wrap items-center gap-2']) }}
    @if ($compact) @click.outside="open = false" @keydown.escape="open = false" @endif>
    @if ($compact)
        <button type="button" @click="open = !open" :aria-expanded="open.toString()" class="inline-flex items-center gap-2 rounded-full border border-border px-4 py-2 text-sm font-semibold text-muted transition-colors hover:border-primary hover:text-primary">
            <x-lucide-share-2 class="size-4" aria-hidden="true" /> Compartir
        </button>
    @else
        <span class="mr-1 text-sm text-muted">Compartir:</span>
    @endif

    <div @if ($compact) x-show="open" x-cloak x-transition.opacity class="absolute bottom-full left-0 z-20 mb-2 flex w-max max-w-[min(20rem,calc(100vw-5rem))] flex-wrap gap-2 rounded-2xl border border-border bg-elevated p-2 shadow-xl shadow-black/50" role="group" aria-label="Compartir en" @else class="contents" @endif>
        @foreach ($links as [$name, $href, $hover, $icon])
            <a href="{{ $href }}" @if ($icon !== 'mail') target="_blank" rel="noopener noreferrer" @endif class="{{ $round }} {{ $hover }}" title="{{ $icon === 'mail' ? 'Enviar por correo' : "Compartir en {$name}" }}" aria-label="{{ $icon === 'mail' ? 'Enviar por correo' : "Compartir en {$name}" }}">
                @switch($icon)
                    @case('whatsapp')
                        <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.75-.86-2.02-.96-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.38-1.47-.88-.78-1.47-1.75-1.64-2.05-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.2-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48s1.06 2.88 1.21 3.08c.15.2 2.1 3.2 5.08 4.48.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.75-.72 2-1.41.25-.69.25-1.29.17-1.41-.07-.12-.27-.2-.57-.35M12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.32l-.34-.2-3.57.94.95-3.48-.22-.36a9.4 9.4 0 0 1-1.44-5.02c0-5.2 4.23-9.43 9.44-9.43a9.4 9.4 0 0 1 6.67 2.77 9.4 9.4 0 0 1 2.76 6.67c0 5.2-4.24 9.43-9.44 9.43m8.03-17.46A11.3 11.3 0 0 0 12.05.71C5.79.71.7 5.8.7 12.05c0 2 .52 3.95 1.52 5.67L.6 23.29l5.7-1.5a11.3 11.3 0 0 0 5.74 1.47h.01c6.25 0 11.34-5.09 11.34-11.34 0-3.03-1.18-5.88-3.32-8.02"/></svg>
                        @break
                    @case('facebook')
                        <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M24 12.07C24 5.41 18.63 0 12 0S0 5.4 0 12.07C0 18.1 4.39 23.1 10.13 24v-8.44H7.08v-3.49h3.04V9.41c0-3.02 1.8-4.7 4.54-4.7 1.31 0 2.68.24 2.68.24v2.97h-1.5c-1.5 0-1.96.93-1.96 1.89v2.26h3.32l-.53 3.5h-2.8V24C19.62 23.1 24 18.1 24 12.07"/></svg>
                        @break
                    @case('x')
                        <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.24 2.25h3.31l-7.23 8.26 8.5 11.24h-6.65l-5.21-6.82-5.97 6.82H1.68l7.73-8.84L1.25 2.25h6.83l4.71 6.23zm-1.16 17.52h1.83L7.08 4.13H5.12z"/></svg>
                        @break
                    @case('telegram')
                        <x-lucide-send class="size-5" aria-hidden="true" />
                        @break
                    @default
                        <x-lucide-mail class="size-5" aria-hidden="true" />
                @endswitch
            </a>
        @endforeach
        <button type="button" @click="copy()" class="{{ $round }} hover:border-primary hover:text-primary" :title="copied ? 'Enlace copiado' : 'Copiar enlace'" aria-label="Copiar enlace">
            <x-lucide-link class="size-5" x-show="!copied" aria-hidden="true" />
            <x-lucide-check class="size-5 text-success" x-show="copied" x-cloak aria-hidden="true" />
        </button>
        <button type="button" x-show="canNative" x-cloak @click="native()" class="inline-flex h-10 items-center gap-2 rounded-full border border-border px-4 text-sm text-muted hover:border-primary hover:text-primary" aria-label="Más opciones para compartir (Instagram, TikTok, Messenger…)">
            <x-lucide-share-2 class="size-4" aria-hidden="true" /> Más…
        </button>
    </div>
    <span x-show="copied" x-cloak x-transition @class(['text-sm text-success', 'absolute bottom-full left-0 mb-14 whitespace-nowrap' => $compact]) role="status">¡Enlace copiado!</span>
</div>
