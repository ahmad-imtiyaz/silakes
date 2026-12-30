{{-- Lightbox galeri kegiatan. Dipakai di dalam elemen x-data="silakesGallery(...)" (resources/js/gallery.js). --}}
<template x-teleport="body">
    <div x-show="current" x-cloak x-transition.opacity.duration.200ms
        class="fixed inset-0 z-[60] flex flex-col bg-primary-900/95 backdrop-blur-sm"
        role="dialog" aria-modal="true" :aria-label="current ? current.title : ''"
        @keydown.window.escape="index !== null && close()" @keydown.window.arrow-right="index !== null && step(1)" @keydown.window.arrow-left="index !== null && step(-1)"
        @touchstart.passive="swipeStart($event)" @touchend="swipeEnd($event)">
        <div class="flex items-center justify-between gap-3 px-4 py-3 text-sm text-primary-100 sm:px-6">
            <span class="tabular-nums" x-text="current ? (index + 1) + ' / ' + items.length : ''"></span>
            <button type="button" x-ref="close" @click="close()" class="grid size-11 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/20" aria-label="Tutup galeri">
                <flux:icon.x-mark />
            </button>
        </div>
        <div class="relative flex min-h-0 flex-1 items-center justify-center px-14 sm:px-20" @click.self="close()">
            <button type="button" @click="step(-1)" x-show="items.length > 1" class="absolute left-2 grid size-11 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/25 sm:left-5" aria-label="Foto sebelumnya">
                <flux:icon.chevron-left />
            </button>
            <template x-if="current && current.kind === 'photo'">
                <img :src="current.src" :alt="current.title" class="max-h-full max-w-full rounded-2xl object-contain shadow-2xl">
            </template>
            <template x-if="current && current.kind === 'video'">
                <video :src="current.src" :poster="current.poster" class="max-h-full max-w-full rounded-2xl shadow-2xl" controls autoplay muted loop playsinline></video>
            </template>
            <button type="button" @click="step(1)" x-show="items.length > 1" class="absolute right-2 grid size-11 place-items-center rounded-full bg-white/10 text-white transition hover:bg-white/25 sm:right-5" aria-label="Foto berikutnya">
                <flux:icon.chevron-right />
            </button>
        </div>
        <div class="px-4 pt-3 pb-6 text-center sm:px-6">
            <p class="font-display text-lg font-bold text-white" x-text="current ? current.title : ''"></p>
            <p class="mt-1 text-xs text-primary-200" x-show="current && current.unit" x-text="current ? 'Unit ' + current.unit : ''"></p>
        </div>
    </div>
</template>
