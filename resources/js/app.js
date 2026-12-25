import { initMotion } from './motion';

/**
 * Diorama 3D beranda dimuat terpisah (three.js ±150 KB) hanya bila halaman punya [data-hero-scene],
 * layar cukup lebar, dan peramban mendukung WebGL. Bila tidak, gambar pengganti tetap tampil.
 */
let heroScene = null;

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
    if (!stage || stage.dataset.mounted || !window.matchMedia('(min-width: 768px)').matches || !supportsWebGL()) return;
    stage.dataset.mounted = '1';

    const start = () =>
        import('./hero-scene')
            .then(({ mountHeroScene }) => {
                if (!document.body.contains(stage)) return;
                heroScene = mountHeroScene(stage);
            })
            .catch(() => delete stage.dataset.mounted);

    'requestIdleCallback' in window ? window.requestIdleCallback(start, { timeout: 1200 }) : setTimeout(start, 200);
}

function boot() {
    initMotion();
    mountHero();
}

document.addEventListener('livewire:navigating', () => {
    heroScene?.destroy();
    heroScene = null;
});
document.addEventListener('livewire:navigated', boot);
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot, { once: true });
} else {
    boot();
}
