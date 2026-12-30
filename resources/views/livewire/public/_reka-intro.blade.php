{{-- Kenalan dengan REKA, maskot Adminkes (Langkah 26): REKA melambai + balon ucapan, video jargon (diam, suara saat diklik) --}}
<section class="mx-auto max-w-6xl px-5 pt-20" aria-labelledby="kenalan-reka">
    <div class="relative overflow-hidden rounded-[2rem] bg-linear-to-br from-primary-50 via-white to-primary-100 ring-1 ring-primary-100">
        <div class="pointer-events-none absolute -top-24 -left-24 size-72 rounded-full bg-primary-200/40 blur-2xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -right-10 -bottom-28 size-80 rounded-full bg-primary-300/30 blur-2xl" aria-hidden="true"></div>

        <div class="relative grid items-center gap-10 px-6 py-10 sm:px-10 lg:grid-cols-[1.05fr_1fr] lg:py-12">
            <div data-reveal>
                <p class="text-sm font-bold tracking-wide text-primary">KENALAN DENGAN REKA</p>
                <h2 id="kenalan-reka" class="mt-1 font-display text-3xl font-extrabold text-primary-900 sm:text-4xl">Hai, aku REKA, pemandumu di lab!</h2>
                <p class="mt-3 max-w-xl text-ink-2">
                    Aku maskot Prodi Administrasi Kesehatan. Selama kamu berlatih di SILAKES, aku ikut menemani:
                    dari mencari unit praktik sampai mengingatkan hal penting sebelum mulai.
                </p>
                <ul class="mt-6 grid gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3" data-reveal-stagger="90">
                    @foreach ([
                        ['cursor-arrow-rays', 'Penunjuk jalan', 'Klik aku di pojok kanan bawah untuk pindah halaman dengan cepat.'],
                        ['light-bulb', 'Pemberi tips', 'Setelah masuk, aku menyapa dan memberi tips sesuai peranmu.'],
                        ['shield-check', 'Pengingat aturan', 'Semua pasien di aplikasi praktik itu fiktif. Jaga data tetap aman!'],
                    ] as [$icon, $title, $text])
                        <li data-reveal class="rounded-2xl bg-white/80 p-4 ring-1 ring-line backdrop-blur">
                            <span class="grid size-9 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon :name="$icon" variant="mini" /></span>
                            <p class="mt-2 text-sm font-bold text-ink">{{ $title }}</p>
                            <p class="mt-0.5 text-xs leading-relaxed text-muted">{{ $text }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- REKA melambai di samping video jargon --}}
            <div class="relative mx-auto flex w-full max-w-md items-end justify-center gap-0 sm:max-w-lg" data-reveal>
                <div class="relative z-10 -mr-10 hidden shrink-0 sm:block">
                    <x-reka.bubble tail="bottom" class="absolute -top-10 -left-6 w-48 text-[13px]" style="--tail-x: 60px">
                        <span class="font-bold text-ink">Halo!</span> Nyalakan suaranya untuk mendengar jargonku.
                    </x-reka.bubble>
                    <img src="{{ asset('images/reka/reka.webp') }}" alt="REKA, maskot Adminkes: burung hantu berompi ungu yang melambai sambil memegang tablet"
                         class="reka-bob h-72 w-auto drop-shadow-[0_18px_24px_rgba(43,23,96,0.25)] lg:h-80" width="283" height="320" loading="lazy">
                </div>

                <figure x-data="rekaVideo" x-intersect:enter="enter()" x-intersect:leave="leave()"
                        class="relative w-56 shrink-0 overflow-hidden rounded-[2rem] bg-primary-900 shadow-card-hover ring-8 ring-white sm:w-60">
                    <video x-ref="video" class="aspect-[9/16] w-full object-cover" src="{{ asset('videos/reka-jargon.mp4') }}"
                           poster="{{ asset('images/reka/reka-jargon-sampul.jpg') }}" muted loop playsinline preload="none"
                           aria-label="Video jargon REKA, maskot Adminkes"></video>
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-24 bg-linear-to-t from-primary-900/80 to-transparent" aria-hidden="true"></div>
                    <div class="absolute inset-x-3 bottom-3 flex items-center gap-2">
                        <button type="button" @click="toggleSound()"
                                class="inline-flex min-h-9 flex-1 items-center justify-center gap-1.5 rounded-full bg-white px-3 text-xs font-bold text-primary-800 shadow hover:bg-primary-50"
                                :aria-pressed="sound">
                            <flux:icon.speaker-wave variant="micro" x-show="!sound" />
                            <flux:icon.speaker-x-mark variant="micro" x-show="sound" x-cloak />
                            <span x-text="sound ? 'Matikan suara' : 'Dengarkan REKA'">Dengarkan REKA</span>
                        </button>
                        <button type="button" @click="togglePlay()" class="grid size-9 place-items-center rounded-full bg-white/90 text-primary-800 shadow hover:bg-white"
                                :aria-label="playing ? 'Jeda video' : 'Putar video'">
                            <flux:icon.pause variant="micro" x-show="playing" x-cloak />
                            <flux:icon.play variant="micro" x-show="!playing" />
                        </button>
                    </div>
                    <figcaption class="sr-only">Video singkat REKA menyapa dan menyampaikan jargon Prodi Administrasi Kesehatan.</figcaption>
                </figure>
            </div>
        </div>
    </div>
</section>
