{{--
    Visor de fotos a pantalla completa (portafolio y Actualidad). Va dentro de
    un bloque x-data="photoViewer(…)" (resources/js/portfolio.js): flechas,
    Esc, deslizar en el celular; la foto grande se descarga al abrirla.
--}}
<template x-if="current">
    <div class="fixed inset-0 z-50 flex flex-col bg-black" role="dialog" aria-modal="true" :aria-label="`Foto ${index + 1} de ${photos.length}`"
        @touchstart="touchStart($event)" @touchend="touchEnd($event)">
        <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm text-white/80">
            <span x-text="`${index + 1} / ${photos.length}`"></span>
            <button x-ref="close" type="button" @click="close()" class="grid size-10 place-items-center rounded-full hover:bg-white/10" aria-label="Cerrar"><x-lucide-x class="size-6" aria-hidden="true" /></button>
        </div>
        <div class="relative flex min-h-0 flex-1 items-center justify-center px-2 pb-6">
            <button type="button" @click="go(-1)" class="absolute left-2 hidden size-12 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:grid" aria-label="Foto anterior"><x-lucide-chevron-left class="size-7" aria-hidden="true" /></button>
            <x-web.aperture-spinner x-show="loading" class="absolute size-10 text-white/60" />
            <img :src="current.full" :alt="`${title} — foto ${index + 1}`" :width="current.w" :height="current.h" @load="loading = false"
                class="max-h-full max-w-full object-contain transition-opacity duration-300" :class="loading ? 'opacity-0' : 'opacity-100'">
            <button type="button" @click="go(1)" class="absolute right-2 hidden size-12 place-items-center rounded-full bg-white/10 text-white hover:bg-white/20 sm:grid" aria-label="Foto siguiente"><x-lucide-chevron-right class="size-7" aria-hidden="true" /></button>
        </div>
    </div>
</template>
