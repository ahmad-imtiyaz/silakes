import { initMotion } from './motion';
import { registerGallery } from './gallery';
import { registerReka } from './reka';

// Komponen Alpine galeri kegiatan (lightbox & video latar), didaftarkan sebelum Alpine dijalankan Livewire.
document.addEventListener('alpine:init', () => {
    registerGallery(window.Alpine);
    registerReka(window.Alpine);
});

/**
 * Diorama 3D beranda dimuat terpisah (three.js ±140 KB gzip) hanya bila halaman punya [data-hero-scene]
 * dan peramban mendukung WebGL (di HP memakai versi ringan). Gambar pengganti hanya tampil bila 3D tidak
 * bisa dimuat: tanpa WebGL, mode hemat data, gagal dimuat, atau perangkat terlalu lambat (< 24 fps).
 */
let heroScene = null;
let mountedStage = null;

function supportsWebGL() {
    try {
        const canvas = document.createElement('canvas');
        return !!(window.WebGLRenderingContext && (canvas.getContext('webgl2') || canvas.getContext('webgl')));
    } catch {
        return false;
    }
}

function mountHero() {
    const stage = document.querySelector('[data-hero-scene]');
    // Dicatat lewat variabel, bukan atribut: salinan halaman untuk tombol Back menyimpan atribut <div> apa adanya.
    if (!stage || stage === mountedStage) return;
    mountedStage = stage;

    // Tanpa 3D: tampilkan gambar pengganti (lihat CSS .no-3d).
    const fallback = () => stage.classList.add('no-3d');
    if (navigator.connection?.saveData || !supportsWebGL()) {
        fallback();
        return;
    }

    const start = () =>
        import('./hero-scene')
            .then(({ mountHeroScene }) => {
                if (!document.body.contains(stage) || stage !== mountedStage) return;
                heroScene = mountHeroScene(stage, {
                    // Perangkat terlalu lambat: lepas 3D, tampilkan gambar.
                    onSlow: () => {
                        heroScene?.destroy();
                        heroScene = null;
                        fallback();
                    },
                });
                if (!heroScene) fallback();
            })
            .catch(fallback);

    'requestIdleCallback' in window ? window.requestIdleCallback(start, { timeout: 1200 }) : setTimeout(start, 200);
}

/**
 * Kelas penanda di <html> (.js, .motion-ok / .motion-soft) dipasang skrip di <head> layout publik saat halaman pertama dimuat.
 * wire:navigate mengganti atribut <html> dengan versi dari server (tanpa kelas itu) dan tidak menjalankan ulang
 * skrip <head>. Tanpa dipasang lagi, gambar pengganti hero ikut tampil di belakang 3D dan efek scroll mati.
 */
function markScriptReady() {
    const root = document.documentElement;
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    root.classList.add('js', reduce ? 'motion-soft' : 'motion-ok');
}

function boot() {
    markScriptReady();
    initMotion();
    mountHero();
}

/**
 * Livewire menyimpan salinan halaman untuk tombol Back tepat setelah event ini. Kembalikan diorama ke keadaan
 * awal (tanpa kelas status dan posisi label 3D) agar saat dipulihkan dipasang ulang dari nol, bukan setengah jadi.
 */
function resetHeroStage() {
    heroScene?.destroy();
    heroScene = null;
    mountedStage = null;
    const stage = document.querySelector('[data-hero-scene]');
    if (!stage) return;
    stage.classList.remove('no-3d', 'is-ready', 'is-touched');
    stage.querySelectorAll('[data-scene-label]').forEach((el) => {
        el.classList.remove('is-active');
        el.style.removeProperty('transform');
    });
}

document.addEventListener('livewire:navigating', (event) => {
    resetHeroStage();
    // Dijalankan tepat setelah halaman ditukar, sebelum digambar, agar gambar pengganti tidak sempat berkedip.
    event.detail?.onSwap?.(markScriptReady);
});
document.addEventListener('livewire:navigated', boot);
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
