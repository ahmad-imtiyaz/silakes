import { initMotion } from './motion';

/**
 * Diorama 3D beranda dimuat terpisah (three.js ±140 KB gzip) hanya bila halaman punya [data-hero-scene]
 * dan peramban mendukung WebGL (di HP memakai versi ringan). Gambar pengganti hanya tampil bila 3D tidak
 * bisa dimuat: tanpa WebGL, mode hemat data, gagal dimuat, atau perangkat terlalu lambat (< 24 fps).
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
    if (!stage || stage.dataset.mounted) return;
    stage.dataset.mounted = '1';

    // Tanpa 3D: tampilkan gambar pengganti (lihat CSS .no-3d).
    const fallback = () => stage.classList.add('no-3d');
    if (navigator.connection?.saveData || !supportsWebGL()) {
        fallback();
        return;
    }

    const start = () =>
        import('./hero-scene')
            .then(({ mountHeroScene }) => {
                if (!document.body.contains(stage)) return;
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
