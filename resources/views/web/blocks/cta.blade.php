{{--
    Cierre: invitación final con botón principal y WhatsApp. Sin título, usa
    el lema comercial (Panel → Datos y redes). Recibe $title, $text y
    $button (texto y destino; por defecto, reservar).
--}}
@php
    $content = app(\App\Services\WebContentService::class);
    $site = $content->site();
    $button ??= ['label' => 'Reservar mi fecha', 'href' => '/reservar-sesion'];
@endphp
<section class="px-4 py-20 sm:px-6 lg:px-8">
    <x-web.reveal>
        <div class="grain relative mx-auto max-w-5xl overflow-hidden rounded-[2rem] border border-primary/30 bg-gradient-to-br from-primary/25 via-surface to-background px-6 py-16 text-center sm:px-16">
            <h2 class="font-display text-4xl font-bold sm:text-5xl">{{ ($title ?? '') ?: $site['motto'] }}</h2>
            <p class="mx-auto mt-4 max-w-xl text-lg text-muted">{{ $text ?? '' }}</p>
            <div class="mt-10 flex flex-col justify-center gap-3 sm:flex-row">
                <x-web.button :href="$button['href']" size="lg">{{ $button['label'] }}</x-web.button>
                <x-web.button :href="\App\Domain\Contact::whatsappUrl($content->mainWhatsapp(), 'Hola, quiero reservar una fecha.')" external size="lg" variant="outline">
                    <x-lucide-message-circle class="size-4" aria-hidden="true" /> Escríbenos por WhatsApp
                </x-web.button>
            </div>
        </div>
    </x-web.reveal>
</section>
