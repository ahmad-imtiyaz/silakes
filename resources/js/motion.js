/**
 * Efek gerak halaman publik (beranda): muncul saat di-scroll, angka berhitung naik, garis alur yang
 * tergambar, kartu miring mengikuti kursor, navbar saat di-scroll, dan parallax halus di hero.
 *
 * Atribut yang dipakai di Blade:
 *   data-reveal[="up|left|right|zoom|fade"]  muncul saat masuk layar (CSS di app.css)
 *   data-reveal-stagger                      anak-anak [data-reveal] muncul bergiliran
 *   data-count-to="48"                       angka berhitung dari 0
 *   data-draw                                garis tergambar (CSS: .is-visible)
 *   data-tilt                                kartu miring mengikuti kursor
 *   data-parallax="0.2"                      bergeser pelan saat scroll (hanya di atas lipatan)
 *   data-header / data-scroll-progress        navbar & bilah kemajuan scroll
 * Semua dimatikan bila pengguna memilih "kurangi gerakan" (prefers-reduced-motion).
 */
const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const finePointer = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches;

let observer = null;
let scrollBound = false;
let parallaxEls = [];
let header = null;
let progress = null;
let ticking = false;

function countUp(el) {
    const target = Number(el.dataset.countTo);
    if (!Number.isFinite(target)) return;
    const format = (n) => Math.round(n).toLocaleString('id-ID');
    if (reduceMotion()) {
        el.textContent = format(target);
        return;
    }
    const duration = 1400;
    const start = performance.now();
    const step = (now) => {
        const k = Math.min(1, (now - start) / duration);
        el.textContent = format(target * (1 - Math.pow(1 - k, 3)));
        if (k < 1) requestAnimationFrame(step);
    };
    el.textContent = '0';
    requestAnimationFrame(step);
}

function show(el) {
    el.classList.add('is-visible');
    if (el.hasAttribute('data-count-to')) countUp(el);
    el.querySelectorAll('[data-count-to]').forEach(countUp);
}

function onScroll() {
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(() => {
        ticking = false;
        const y = window.scrollY;
        header?.toggleAttribute('data-scrolled', y > 12);
        if (progress) {
            const max = document.documentElement.scrollHeight - window.innerHeight;
            progress.style.transform = `scaleX(${max > 0 ? Math.min(1, y / max) : 0})`;
        }
        if (y < window.innerHeight * 1.3) {
            parallaxEls.forEach((el) => {
                el.style.translate = `0 ${(y * Number(el.dataset.parallax || 0)).toFixed(1)}px`;
            });
        }
    });
}

function bindTilt(el) {
    if (el.dataset.tiltBound) return;
    el.dataset.tiltBound = '1';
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

    document.querySelectorAll('[data-reveal-stagger]').forEach((group) => {
        const step = Number(group.dataset.revealStagger) || 90;
        group.querySelectorAll(':scope [data-reveal]').forEach((el, i) => {
            if (!el.style.getPropertyValue('--reveal-delay')) el.style.setProperty('--reveal-delay', `${i * step}ms`);
        });
    });

    const targets = document.querySelectorAll('[data-reveal]:not(.is-visible), [data-draw]:not(.is-visible), [data-count-to]:not([data-reveal] [data-count-to])');
    if (reduceMotion() || !('IntersectionObserver' in window)) {
        targets.forEach(show);
    } else {
        observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (!entry.isIntersecting) return;
                    show(entry.target);
                    observer.unobserve(entry.target);
                });
            },
            { rootMargin: '0px 0px -8% 0px', threshold: 0.12 },
        );
        targets.forEach((el) => observer.observe(el));
    }

    header = document.querySelector('[data-header]');
    progress = document.querySelector('[data-scroll-progress]');
    parallaxEls = reduceMotion() ? [] : [...document.querySelectorAll('[data-parallax]')];
    if (!scrollBound) {
        window.addEventListener('scroll', onScroll, { passive: true });
        window.addEventListener('resize', onScroll, { passive: true });
        scrollBound = true;
    }
    onScroll();

    if (finePointer() && !reduceMotion()) {
        document.querySelectorAll('[data-tilt]').forEach(bindTilt);
    }

    window.__silakesMotionReady = true;
}
