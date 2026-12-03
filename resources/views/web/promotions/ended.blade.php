{{--
    Promoción que ya terminó, en borrador o que no existe (respuesta 404 para
    que los buscadores no la guarden): aviso amable y las promociones
    vigentes, para que quien llegó por un enlace compartido no se vaya en blanco.
--}}
@extends('layouts.web', ['title' => 'Promoción terminada', 'noindex' => true])

@section('content')
    <section class="relative isolate overflow-hidden pt-32 pb-10">
        <div aria-hidden="true" class="absolute -top-40 left-1/2 -z-10 size-[36rem] -translate-x-1/2 glow-gold"></div>
        <div class="mx-auto max-w-2xl px-4 text-center sm:px-6">
            <x-lucide-calendar-x class="mx-auto size-12 text-primary" aria-hidden="true" />
            <h1 class="mt-5 font-display text-4xl font-bold">Esta promoción ya terminó</h1>
            <p class="mt-4 text-lg text-muted">
                @if ($others->isNotEmpty())
                    Pero tenemos otras vigentes: míralas aquí abajo.
                @else
                    Escríbenos y te contamos lo que tenemos ahora, o mira nuestros paquetes.
                @endif
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <x-web.button href="/paquetes" size="lg">Ver paquetes</x-web.button>
                <x-web.button href="/contacto" size="lg" variant="outline">Escribirnos</x-web.button>
            </div>
        </div>
    </section>

    @include('web.promotions.others', ['others' => $others, 'heading' => 'Promociones vigentes'])
@endsection
