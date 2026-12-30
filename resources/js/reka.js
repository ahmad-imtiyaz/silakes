/**
 * REKA, maskot Adminkes (Langkah 26).
 * - Alpine.data('rekaVideo'): video jargon. Berputar tanpa suara saat terlihat (bila tidak "kurangi gerakan");
 *   tombol suara memutar ulang dari awal dengan suara (browser melarang suara otomatis).
 * - Alpine.data('rekaGuide'): pemandu mengambang di halaman publik. Balon sapaan muncul sekali per sesi browser,
 *   panel tautan dibuka dengan klik, ditutup dengan Esc/klik di luar.
 */
const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export function registerReka(Alpine) {
    Alpine.data('rekaVideo', () => ({
        playing: false,
        sound: false,
        allowed: !reduceMotion(),
        get video() {
            return this.$refs.video;
        },
        init() {
            this.video.muted = true;
        },
        enter() {
            if (this.allowed || this.sound) this.play();
        },
        leave() {
            this.video.pause();
            this.playing = false;
        },
        play() {
            this.video
                .play()
                .then(() => (this.playing = true))
                .catch(() => {
                    // Browser menolak memutar dengan suara: kembali tanpa suara agar video tetap jalan.
                    if (this.sound) {
                        this.sound = false;
                        this.video.muted = true;
                        return this.play();
                    }
                    this.playing = false;
                });
        },
        toggleSound() {
            this.sound = !this.sound;
            this.video.muted = !this.sound;
            if (this.sound) {
                this.video.currentTime = 0;
                this.play();
            }
        },
        togglePlay() {
            this.allowed = true;
            this.playing ? this.leave() : this.play();
        },
    }));

    Alpine.data('rekaGuide', () => ({
        open: false,
        teaser: false,
        init() {
            let seen = false;
            try {
                seen = sessionStorage.getItem('reka-sapa') === '1';
            } catch (e) {}
            if (!seen) {
                this.teaserTimer = setTimeout(() => (this.teaser = true), 1800);
                this.hideTimer = setTimeout(() => this.dismissTeaser(), 11000);
            }
        },
        destroy() {
            clearTimeout(this.teaserTimer);
            clearTimeout(this.hideTimer);
        },
        dismissTeaser() {
            this.teaser = false;
            try {
                sessionStorage.setItem('reka-sapa', '1');
            } catch (e) {}
        },
        toggle() {
            this.open = !this.open;
            this.dismissTeaser();
            if (this.open) this.$nextTick(() => this.$refs.panel?.querySelector('a')?.focus());
        },
    }));
}
