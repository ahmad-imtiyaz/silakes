/**
 * Galeri kegiatan (Langkah 25b).
 * - Alpine.data('silakesGallery'): lightbox foto/video dengan tombol sebelumnya/berikutnya, panah keyboard, Esc,
 *   dan geser di layar sentuh. Butir diberikan sebagai array {kind, src, thumb, poster, title, unit}.
 * - Alpine.data('ambientVideo'): video latar tanpa suara yang berulang. Hanya diputar saat terlihat di layar dan
 *   bila pengguna tidak memilih "kurangi gerakan"; selain itu sampulnya saja yang tampil + tombol putar.
 */
const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function registerGallery(Alpine) {
    Alpine.data('silakesGallery', (items = []) => ({
        items,
        index: null,
        touchX: null,
        get current() {
            return this.index === null ? null : this.items[this.index];
        },
        open(i) {
            this.index = i;
            document.documentElement.classList.add('overflow-hidden');
            this.$nextTick(() => this.$refs.close?.focus());
        },
        close() {
            this.index = null;
            document.documentElement.classList.remove('overflow-hidden');
        },
        step(delta) {
            if (this.index === null || this.items.length === 0) return;
            this.index = (this.index + delta + this.items.length) % this.items.length;
        },
        swipeStart(event) {
            this.touchX = event.changedTouches[0].clientX;
        },
        swipeEnd(event) {
            if (this.touchX === null) return;
            const dx = event.changedTouches[0].clientX - this.touchX;
            if (Math.abs(dx) > 50) this.step(dx < 0 ? 1 : -1);
            this.touchX = null;
        },
    }));

    Alpine.data('ambientVideo', () => ({
        playing: false,
        allowed: !reduceMotion(),
        init() {
            this.$el.querySelector('video').muted = true;
        },
        enter() {
            if (this.allowed) this.play();
        },
        leave() {
            this.$el.querySelector('video')?.pause();
            this.playing = false;
        },
        play() {
            const video = this.$el.querySelector('video');
            video?.play().then(() => (this.playing = true)).catch(() => (this.playing = false));
        },
        toggle() {
            this.allowed = true;
            this.playing ? this.leave() : this.play();
        },
    }));
}
