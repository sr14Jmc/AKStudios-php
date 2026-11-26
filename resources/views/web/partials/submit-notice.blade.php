{{--
    Aviso tras enviar una solicitud (dentro de un componente Alpine con
    `result`, `lastRequest` y `whatsappHref()`):
    - guardada: muestra el código para conservarlo y ofrece seguir por WhatsApp;
    - sin conexión con el servidor: ofrece enviarla por WhatsApp;
    - rechazada: muestra el mensaje del servidor.
    Variable: $noun ("cotización" o "solicitud de reserva").
--}}
<div aria-live="polite">
    <template x-if="result && lastRequest">
        <div>
            <div x-show="result.status === 'invalid'" class="mt-4 rounded-xl border border-danger/40 bg-danger/10 p-4 text-sm" role="alert" x-text="result.message"></div>
            <div x-show="result.status === 'saved'" class="mt-4 rounded-xl border border-success/40 bg-success/10 p-4 text-sm" role="status">
                <p class="flex items-center gap-2 font-semibold">
                    <x-lucide-circle-check class="size-5 text-success" aria-hidden="true" /> ¡Recibimos tu {{ $noun }}!
                </p>
                <p class="mt-2">
                    Tu código es <strong class="font-mono text-base text-primary" x-text="result.code"></strong>. Guárdalo para
                    consultar tu solicitud. Te contactaremos muy pronto.
                </p>
                <a :href="whatsappHref()" target="_blank" rel="noopener noreferrer" class="{{ \App\Support\Ui::button('outline', 'md', 'mt-3 w-full') }}">
                    <x-lucide-message-circle class="size-4" aria-hidden="true" /> Escribirnos por WhatsApp
                </a>
            </div>
            <div x-show="result.status === 'offline'" class="mt-4 rounded-xl border border-primary/40 bg-primary/10 p-4 text-sm" role="status">
                <p>Tu {{ $noun }} está lista. Envíala por WhatsApp para que la revisemos.</p>
                <a :href="whatsappHref()" target="_blank" rel="noopener noreferrer" class="{{ \App\Support\Ui::button('primary', 'md', 'mt-3 w-full') }}">
                    <x-lucide-message-circle class="size-4" aria-hidden="true" /> Enviar por WhatsApp
                </a>
            </div>
        </div>
    </template>
</div>
