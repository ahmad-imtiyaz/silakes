/**
 * Efek gerak halaman publik (beranda). Dua jenis:
 *
 * 1. Dipicu saat elemen masuk layar (diputar ulang bila elemen keluar lewat bawah lalu masuk lagi):
 *    data-reveal[="up|left|right|zoom|fade"]  muncul dengan geser + blur yang menajam (CSS di app.css)
 *    data-reveal-stagger="120"                anak-anak [data-reveal] muncul bergiliran
 *    data-count-to="48" [data-count-delay]    angka berhitung dari 0, lalu memantul kecil
 *
 * 2. Mengikuti posisi scroll (terasa selama menggulir):
 *    data-parallax="0.2"        bergeser lebih lambat dari halaman (latar hero)
 *    data-scroll-out="0.3"      naik pelan dan memudar saat hero ditinggalkan
 *    data-parallax-inner        gambar bergeser di dalam bingkainya (kartu unit)
 *    data-scrub + data-scrub-line + data-step-at="0.5"
 *                               garis terisi sesuai scroll; langkah menyala saat garis sampai.
 *                               data-scrub="track": garis vertikal; tahap menyala saat garis baca (65% layar)
 *                               sampai di lingkarannya (nilai data-step-at tidak dipakai)
 *    data-scrollspy             menu isi halaman: tautan bagian yang sedang dibaca diberi .is-active
 *    data-header / data-scroll-progress  navbar & bilah kemajuan scroll
 *
 * Plus data-tilt: kartu miring mengikuti kursor (hanya perangkat dengan mouse).
 *
 * Bila pengguna memilih "kurangi gerakan" (prefers-reduced-motion, mis. Efek animasi Windows dimatikan),
 * halaman tetap hidup tapi tanpa gerak: konten memudar masuk, garis langkah tetap terisi, menu isi tetap
 * mengikuti, sedangkan geser, blur, paralaks, miring, dan hitung angka dimatikan (CSS .motion-soft).
 */
const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches;
const clamp = (v, min = 0, max = 1) => Math.min(max, Math.max(min, v));

let observer = null;
let spies = [];
const tiltBound = new WeakSet();
let scrollBound = false;
let ticking = false;
const els = { header: null, progress: null, parallax: [], scrollOut: [], inner: [], scrubs: [] };

function countUp(el) {
    const target = Number(el.dataset.countTo);
    if (!Number.isFinite(target)) return;
    const format = (n) => Math.round(n).toLocaleString('id-ID');
    cancelAnimationFrame(el._countFrame);
    clearTimeout(el._countTimer);
    if (reduceMotion()) {
        el.textContent = format(target);
        el.classList.add('is-counted');
        return;
    }
    el.textContent = '0';
    el.classList.remove('count-pop');
    el.classList.add('is-counted');
    const duration = 1800;
    el._countTimer = setTimeout(() => {
        const start = performance.now();
        const step = (now) => {
            const k = Math.min(1, (now - start) / duration);
            el.textContent = format(target * (1 - Math.pow(1 - k, 2.2)));
            if (k < 1) {
                el._countFrame = requestAnimationFrame(step);
            } else {
                el.classList.add('count-pop');
            }
        };
        el._countFrame = requestAnimationFrame(step);
    }, Number(el.dataset.countDelay) || 0);
}

function show(el) {
    el.classList.add('is-visible');
    if (el.hasAttribute('data-count-to')) countUp(el);
    el.querySelectorAll('[data-count-to]').forEach(countUp);
}

function hide(el) {
    el.classList.remove('is-visible');
    const counters = el.hasAttribute('data-count-to') ? [el] : el.querySelectorAll('[data-count-to]');
    counters.forEach((c) => {
        clearTimeout(c._countTimer);
        cancelAnimationFrame(c._countFrame);
        c.textContent = '0';
        c.classList.remove('count-pop');
    });
}

function onScroll() {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(updateScroll);
}

function updateScroll() {
    ticking = false;
    const y = window.scrollY;
    const vh = window.innerHeight;

    els.header?.toggleAttribute('data-scrolled', y > 12);
    if (els.progress) {
        const max = document.documentElement.scrollHeight - vh;
        els.progress.style.transform = `scaleX(${max > 0 ? clamp(y / max) : 0})`;
    }

    if (y < vh * 1.4) {
        els.parallax.forEach((el) => {
            el.style.translate = `0 ${(y * Number(el.dataset.parallax || 0)).toFixed(1)}px`;
        });
        // Hanya di layout dua kolom (≥1024px): di layar sempit teks dan diorama bertumpuk, kecepatan
        // berbeda akan membuat keduanya saling menimpa.
        const wide = window.innerWidth >= 1024;
        const out = clamp(y / (vh * 0.9));
        els.scrollOut.forEach((el) => {
            el.style.translate = wide ? `0 ${(y * Number(el.dataset.scrollOut || 0.3)).toFixed(1)}px` : '';
            el.style.opacity = wide ? (1 - out * 0.6).toFixed(3) : '';
        });
    }

    els.inner.forEach((el) => {
        const frame = el.parentElement.getBoundingClientRect();
        if (frame.bottom < -50 || frame.top > vh + 50) return;
        const centre = (frame.top + frame.height / 2 - vh / 2) / (vh / 2 + frame.height / 2);
        el.style.translate = `0 ${(clamp(centre, -1, 1) * frame.height * -0.08).toFixed(1)}px`;
    });

    els.scrubs.forEach((el) => {
        if (el.dataset.scrub === 'track') {
            // Garis vertikal: ujung isian = garis baca di 65% layar; tahap menyala saat garis sampai di lingkarannya.
            const line = vh * 0.65;
            const rail = el.querySelector('[data-scrub-line]')?.parentElement ?? el;
            const r = rail.getBoundingClientRect();
            el.style.setProperty('--progress', clamp((line - r.top) / Math.max(r.height, 1)).toFixed(3));
            el.querySelectorAll('[data-step-at]').forEach((step) => {
                const dot = (step.querySelector('.step-icon') ?? step).getBoundingClientRect();
                step.classList.toggle('is-lit', dot.top + dot.height / 2 <= line + 1);
            });
            return;
        }
        const rect = el.getBoundingClientRect();
        const start = vh * 0.82;
        const end = vh * 0.38;
        const p = clamp((start - rect.top) / (start - end));
        el.style.setProperty('--progress', p.toFixed(3));
        el.querySelectorAll('[data-step-at]').forEach((step) => {
            step.classList.toggle('is-lit', p >= Number(step.dataset.stepAt));
        });
    });

    updateSpies(vh);
}

/** Menu isi halaman: bagian aktif = bagian terakhir yang judulnya sudah melewati 35% tinggi layar. */
function updateSpies(vh) {
    const atBottom = window.scrollY + vh >= document.documentElement.scrollHeight - 4;
    spies.forEach(({ links, sections }) => {
        let active = 0;
        sections.forEach((section, i) => {
            if (section && section.getBoundingClientRect().top <= vh * 0.35) active = i;
        });
        if (atBottom) active = sections.length - 1;
        links.forEach((link, i) => {
            link.classList.toggle('is-active', i === active);
            if (i === active) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
        });
    });
}

function bindTilt(el) {
    // WeakSet, bukan atribut data-: salinan halaman untuk tombol Back (wire:navigate) ikut menyimpan atribut,
    // padahal pendengar event-nya tidak ikut, sehingga kartu tidak lagi miring setelah kembali.
    if (tiltBound.has(el)) return;
    tiltBound.add(el);
    const max = Number(el.dataset.tilt) || 5;
    el.addEventListener('pointermove', (event) => {
        const rect = el.getBoundingClientRect();
        const px = (event.clientX - rect.left) / rect.width;
        const py = (event.clientY - rect.top) / rect.height;
        el.style.setProperty('--rx', `${((0.5 - py) * max).toFixed(2)}deg`);
        el.style.setProperty('--ry', `${((px - 0.5) * max).toFixed(2)}deg`);
        el.style.setProperty('--mx', `${(px * 100).toFixed(1)}%`);
        el.style.setProperty('--my', `${(py * 100).toFixed(1)}%`);
        el.classList.add('is-tilting');
    });
    el.addEventListener('pointerleave', () => {
        el.classList.remove('is-tilting');
        el.style.setProperty('--rx', '0deg');
        el.style.setProperty('--ry', '0deg');
    });
}

export function initMotion() {
    observer?.disconnect();
    const reduced = reduceMotion();

    document.querySelectorAll('[data-reveal-stagger]').forEach((group) => {
        const step = Number(group.dataset.revealStagger) || 100;
        group.querySelectorAll('[data-reveal]').forEach((el, i) => el.style.setProperty('--reveal-delay', `${i * step}ms`));
    });

    // Penghitung di dalam [data-reveal] ikut induknya; yang berdiri sendiri diamati langsung.
    const targets = [...document.querySelectorAll('[data-reveal], [data-count-to]')].filter(
        (el) => !(el.hasAttribute('data-count-to') && el.parentElement?.closest('[data-reveal]')),
    );
    // "Kurangi gerakan" tetap memakai pengamat: konten memudar masuk (tanpa geser, lihat .motion-soft di app.css).
    if (!('IntersectionObserver' in window)) {
        targets.forEach(show);
    } else {
        observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        if (!entry.target.classList.contains('is-visible')) show(entry.target);
                    } else if (entry.boundingClientRect.top > 0 && entry.target.classList.contains('is-visible')) {
                        // Keluar lewat bawah (pengguna scroll ke atas): siapkan agar diputar ulang saat turun lagi.
                        hide(entry.target);
                    }
                });
            },
            { rootMargin: '0px 0px -8% 0px', threshold: 0.1 },
        );
        targets.forEach((el) => observer.observe(el));
    }

    spies = [...document.querySelectorAll('[data-scrollspy]')].map((nav) => {
        const links = [...nav.querySelectorAll('a[href^="#"]')];
        return { links, sections: links.map((a) => document.getElementById(a.getAttribute('href').slice(1))) };
    });

    els.header = document.querySelector('[data-header]');
    els.progress = document.querySelector('[data-scroll-progress]');
    els.parallax = reduced ? [] : [...document.querySelectorAll('[data-parallax]')];
    els.scrollOut = reduced ? [] : [...document.querySelectorAll('[data-scroll-out]')];
    els.inner = reduced ? [] : [...document.querySelectorAll('[data-parallax-inner]')];
    // Garis langkah tetap mengikuti scroll: hanya warna dan isi garis yang berubah, tidak ada yang bergeser.
    els.scrubs = [...document.querySelectorAll('[data-scrub]')];
    if (!scrollBound) {
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll, { passive: true });
        scrollBound = true;
    }
    updateScroll();

    if (finePointer() && !reduced) {
        document.querySelectorAll('[data-tilt]').forEach(bindTilt);
    }

    window.__silakesMotionReady = true;
}
