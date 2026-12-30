@php
    $hasPhoto = \App\Support\SiteImages::available('hero-foto');
    $rasterHero = \App\Support\SiteImages::isRaster('hero-beranda');
    $shine = '--shine: color-mix(in srgb, var(--color-primary) 16%, transparent)';
    $sceneLabels = [
        ['key' => 'rs', 'href' => route('public.unit', 'u-01'), 'title' => 'RSU Sehat Bersama', 'dot' => 'bg-primary', 'text' => 'text-primary-800',
            'detail' => 'Loket, poli, rawat inap, rekam medis, dan kasir.', 'cta' => 'Buka unit U-01'],
        ['key' => 'pkm', 'href' => route('public.unit', 'u-06'), 'title' => 'Puskesmas Sukamaju', 'dot' => 'bg-teal', 'text' => 'text-teal-text',
            'detail' => 'Pelayanan dasar, sasaran wilayah, dan program kesehatan dari rencana sampai evaluasi.', 'cta' => 'Buka unit U-06'],
        ['key' => 'dash', 'href' => route('public.unit', 'u-03'), 'title' => 'Dasbor & laporan', 'dot' => 'bg-warning', 'text' => 'text-warning-text',
            'detail' => 'Data dari rumah sakit dan Puskesmas mengalir ke sini menjadi indikator dan laporan.', 'cta' => 'Buka unit U-03'],
    ];
@endphp
<div>
    {{-- Hero: foto latar + gradasi ungu + diorama 3D interaktif (gambar pengganti hanya bila 3D tidak bisa dimuat) --}}
    <section class="relative isolate overflow-hidden bg-primary-900 text-white">
        @if ($hasPhoto)
            <div class="absolute inset-0 -z-20" data-parallax="0.25" aria-hidden="true">
                <img src="{{ \App\Support\SiteImages::url('hero-foto') }}" alt="" class="size-full scale-110 object-cover" width="1500" height="640">
            </div>
            <div class="absolute inset-0 -z-10 bg-linear-to-r from-primary-900 via-primary-900/80 to-primary-800/45" aria-hidden="true"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-linear-to-br from-primary-900 via-primary-800 to-primary" aria-hidden="true"></div>
        @endif
        <svg class="pointer-events-none absolute inset-0 -z-10 size-full opacity-[.15]" aria-hidden="true">
            <defs><pattern id="titik" width="22" height="22" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.4" fill="#fff"/></pattern></defs>
            <rect width="100%" height="100%" fill="url(#titik)"/>
        </svg>
        <div class="pointer-events-none absolute -top-32 -right-24 -z-10 size-[28rem] rounded-full bg-primary-500/30 blur-2xl" data-parallax="-0.12" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-40 -left-20 -z-10 size-96 rounded-full bg-teal/25 blur-2xl" data-parallax="0.18" aria-hidden="true"></div>

        <div class="mx-auto grid max-w-6xl items-center gap-10 px-5 pt-14 pb-28 lg:grid-cols-[1fr_1.08fr] lg:pt-16 lg:pb-32">
            <div data-scroll-out="0.32">
                <span class="hero-in inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-primary-100 ring-1 ring-white/20 backdrop-blur">
                    <span class="relative flex size-1.5"><span class="absolute inline-flex size-full animate-ping rounded-full bg-warning opacity-60 motion-reduce:hidden"></span><span class="relative size-1.5 rounded-full bg-warning"></span></span>
                    LABORATORIUM SIMULASI TERPADU
                </span>
                <h1 class="mt-5 font-display text-4xl leading-[1.12] font-extrabold sm:text-5xl">
                    <span class="hero-in block" style="--d: 90ms">Berlatih mengelola fasilitas kesehatan,</span>
                    <span class="hero-in block" style="--d: 190ms"><span class="text-drift bg-linear-to-r from-warning via-primary-200 to-white bg-clip-text text-transparent">dari loket sampai laporan.</span></span>
                </h1>
                <p class="hero-in mt-5 max-w-xl text-base leading-relaxed text-primary-100" style="--d: 300ms">
                    Praktikum administrasi rumah sakit, klinik, dan Puskesmas dalam satu aplikasi:
                    pendaftaran pasien, rekam medis, tagihan, hingga dasbor dan laporan, memakai data simulasi yang aman.
                </p>
                <div class="hero-in mt-8 flex flex-wrap gap-3" style="--d: 400ms">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-shine group inline-flex h-12 items-center gap-2 rounded-xl bg-white px-5 text-sm font-bold text-primary-800 shadow-lg shadow-primary-900/30 transition hover:-translate-y-0.5 hover:bg-primary-50 hover:shadow-xl" style="{{ $shine }}">Buka dasbor <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-0.5" /></a>
                    @else
                        <a href="{{ route('login') }}" class="btn-shine group inline-flex h-12 items-center gap-2 rounded-xl bg-white px-5 text-sm font-bold text-primary-800 shadow-lg shadow-primary-900/30 transition hover:-translate-y-0.5 hover:bg-primary-50 hover:shadow-xl" style="{{ $shine }}" wire:navigate>Masuk ke {{ config('app.name') }} <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-0.5" /></a>
                    @endauth
                    <a href="{{ route('public.schedule') }}" class="btn-shine inline-flex h-12 items-center gap-2 rounded-xl px-5 text-sm font-bold text-white ring-1 ring-white/40 transition hover:-translate-y-0.5 hover:bg-white/10 hover:ring-white/70" wire:navigate><flux:icon.calendar-days variant="micro" /> Lihat jadwal lab</a>
                </div>
                <ul class="hero-in mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-primary-100" style="--d: 500ms">
                    <li class="flex items-center gap-2"><flux:icon.shield-check variant="mini" class="text-warning" /> Data pasien fiktif</li>
                    <li class="flex items-center gap-2"><flux:icon.squares-2x2 variant="mini" class="text-warning" /> 6 unit praktik</li>
                    <li class="flex items-center gap-2"><flux:icon.identification variant="mini" class="text-warning" /> Masuk dengan NIM / NIDN</li>
                </ul>
            </div>

            <div class="hero-in relative" style="--d: 220ms">
                <div data-hero-scene data-scroll-out="0.14" class="relative mx-auto aspect-[5/4] w-full max-w-xl"
                     role="group" aria-label="Diorama 3D RSU Sehat Bersama, Puskesmas Sukamaju, dan papan dasbor laporan. Seret untuk memutar, klik gedung untuk membuka halaman unitnya.">
                    <div class="pointer-events-none absolute inset-x-10 bottom-6 h-20 rounded-[50%] bg-primary-900/60 blur-2xl" aria-hidden="true"></div>

                    {{-- Gambar pengganti: disembunyikan selama 3D dimuat (CSS .js), tampil hanya bila 3D tidak bisa
                         dimuat (kelas .no-3d dari app.js) atau JavaScript mati. Dimuat malas agar tidak diunduh percuma. --}}
                    <div data-scene-poster class="absolute inset-0 grid place-items-center">
                        @if ($rasterHero)
                            <div class="pointer-events-none absolute top-2 right-2 size-20 rotate-12 rounded-3xl bg-warning/90" aria-hidden="true"></div>
                            <div class="pointer-events-none absolute bottom-4 left-0 size-24 rounded-full border-[10px] border-teal/60" aria-hidden="true"></div>
                            <div class="relative w-[92%] rotate-1 overflow-hidden rounded-[2rem] bg-white p-2 shadow-2xl shadow-primary-900/50 ring-1 ring-white/40">
                                <x-ui.image name="hero-beranda" alt="Ilustrasi suasana lab: petugas loket, rekam medis, dan dasbor bekerja bersama" class="aspect-[4/3] w-full rounded-[1.6rem] object-cover" width="560" height="420" />
                            </div>
                        @else
                            <x-ui.image name="hero-beranda" alt="Ilustrasi alur praktik: loket pendaftaran, dasbor, rekam medis, dan kuitansi" class="relative w-full" width="560" height="440" />
                        @endif
                    </div>

                    <div data-scene-canvas class="absolute inset-0"></div>

                    <div data-scene-ui class="pointer-events-none absolute inset-0">
                        @foreach ($sceneLabels as $label)
                            <a data-scene-label="{{ $label['key'] }}" href="{{ $label['href'] }}" wire:navigate
                               class="pointer-events-auto flex flex-col items-center rounded-full focus:outline-hidden focus-visible:ring-2 focus-visible:ring-white">
                                <span class="scene-label-detail">
                                    <span class="overflow-hidden">
                                        <span class="mb-2 block w-48 rounded-2xl sm:w-56 bg-white p-3 text-left text-xs leading-relaxed text-ink-2 shadow-xl ring-1 ring-line">
                                            {{ $label['detail'] }}
                                            <span class="mt-1.5 flex items-center gap-1 font-semibold text-primary">{{ $label['cta'] }} <flux:icon.arrow-right variant="micro" /></span>
                                        </span>
                                    </span>
                                </span>
                                <span class="scene-label-chip inline-flex items-center gap-1.5 rounded-full bg-white/90 px-3 py-1.5 text-xs font-bold whitespace-nowrap shadow-lg ring-1 ring-primary-200 backdrop-blur transition {{ $label['text'] }}">
                                    <span class="size-2 rounded-full {{ $label['dot'] }}"></span> {{ $label['title'] }}
                                </span>
                            </a>
                        @endforeach

                        <p data-scene-hint class="absolute bottom-1 left-1/2 inline-flex -translate-x-1/2 items-center gap-2 rounded-full bg-primary-900/70 px-3 py-1.5 text-xs whitespace-nowrap text-primary-100 ring-1 ring-white/15 backdrop-blur transition duration-500">
                            <flux:icon.cursor-arrow-rays variant="micro" class="text-warning" />
                            <span class="pointer-coarse:hidden">Seret untuk memutar, klik gedung untuk membuka unitnya</span>
                            <span class="hidden pointer-coarse:inline">Ketuk gedung untuk melihat unitnya</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
        <svg class="pointer-events-none absolute -bottom-px left-0 w-full text-white" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 48c180-30 400-44 640-22s520 46 800 4v50H0z" fill="currentColor"/>
        </svg>
    </section>

    {{-- Angka singkat: berhitung naik saat tampil --}}
    <section class="relative z-10 mx-auto -mt-16 max-w-6xl px-5">
        <div class="hero-in grid grid-cols-2 gap-4 rounded-3xl bg-white p-4 shadow-card ring-1 ring-line sm:p-6 lg:grid-cols-4" style="--d: 560ms">
            @foreach ([
                ['Unit praktik', $stats['units'], 'squares-2x2', 'bg-primary-50 text-primary'],
                ['Mata kuliah terkait', $stats['courses'], 'academic-cap', 'bg-teal-bg text-teal'],
                ['Jenis alat', $stats['items'], 'computer-desktop', 'bg-sky-bg text-sky'],
                ['Ruang lab', $stats['rooms'], 'building-office-2', 'bg-warning-bg text-warning-text'],
            ] as [$label, $value, $icon, $tone])
                <div class="group flex items-center gap-3 rounded-2xl p-2 transition hover:bg-surface">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl transition duration-300 group-hover:-rotate-6 group-hover:scale-110 {{ $tone }}"><flux:icon :name="$icon" /></span>
                    <span>
                        <span class="block font-display text-2xl font-extrabold text-ink tabular-nums" data-count-to="{{ $value }}" data-count-delay="750">{{ $value }}</span>
                        <span class="block text-xs text-muted">{{ $label }}</span>
                    </span>
                </div>
            @endforeach
        </div>
    </section>

    @include('livewire.public._reka-intro')

    {{-- Enam unit --}}
    <section id="unit" class="mx-auto max-w-6xl scroll-mt-20 px-5 pt-20">
        <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
            <div>
                <p class="text-sm font-bold tracking-wide text-primary">UNIT PRAKTIK</p>
                <h2 class="mt-1 font-display text-3xl font-extrabold text-primary-900">Enam unit, satu alur yang saling tersambung</h2>
                <p class="mt-2 max-w-2xl text-ink-2">Setiap unit mewakili satu bagian fasilitas kesehatan. Data dicatat sekali di sumbernya, lalu dipakai ulang unit lain.</p>
            </div>
            <a href="{{ route('public.units') }}" class="group inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700" wire:navigate>Semua unit <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-0.5" /></a>
        </div>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3" data-reveal-stagger="110">
            @foreach ($units as $unit)
                <div data-reveal class="flex">
                    @include('livewire.public._unit-card', ['unit' => $unit])
                </div>
            @endforeach
        </div>
    </section>

    {{-- Alur satu pasien: garis waktu terisi mengikuti scroll, langkah menyala saat garis sampai --}}
    <section class="mx-auto max-w-6xl px-5 pt-20">
        <div class="relative overflow-hidden rounded-3xl bg-surface px-6 py-10 ring-1 ring-line sm:px-10">
            <svg class="pointer-events-none absolute -top-20 -right-16 size-56 animate-[spin_60s_linear_infinite] text-primary-100 motion-reduce:animate-none" viewBox="0 0 200 200" aria-hidden="true"><circle cx="100" cy="100" r="96" fill="none" stroke="currentColor" stroke-width="14" stroke-dasharray="4 18" stroke-linecap="round"/></svg>
            <div data-reveal>
                <p class="text-sm font-bold tracking-wide text-primary">CONTOH ALUR</p>
                <h2 class="mt-1 font-display text-2xl font-extrabold text-primary-900 sm:text-3xl">Satu pasien, dari loket sampai laporan</h2>
            </div>
            <div class="relative mt-10" data-scrub>
                <div class="pointer-events-none absolute top-7 right-[10%] left-[10%] hidden h-1 overflow-hidden rounded-full bg-primary-100 md:block" aria-hidden="true">
                    <div data-scrub-line class="h-full w-full rounded-full bg-linear-to-r from-primary-300 via-primary to-warning"></div>
                </div>
                <div class="pointer-events-none absolute top-7 bottom-7 left-7 w-1 overflow-hidden rounded-full bg-primary-100 md:hidden" aria-hidden="true">
                    <div data-scrub-line="y" class="h-full w-full rounded-full bg-linear-to-b from-primary-300 via-primary to-warning"></div>
                </div>
                <ol class="relative grid gap-6 md:grid-cols-5 md:gap-4">
                    @foreach ([
                        ['ticket', 'Loket', 'Daftar pasien lama tanpa nomor RM baru, ambil antrean', 'U-01'],
                        ['user-group', 'Pelayanan', 'Panggil, layani, order lab, atau rawat inap', 'U-01'],
                        ['folder-open', 'Rekam medis', 'Lengkapi RME, beri kode, finalisasi', 'U-02'],
                        ['banknotes', 'Kasir', 'Tagihan dari layanan, bayar, cetak kuitansi', 'U-05'],
                        ['chart-bar', 'Laporan', 'Dasbor indikator dan laporan bulanan', 'U-03'],
                    ] as $i => [$icon, $title, $text, $code])
                        <li data-step-at="{{ [0.02, 0.25, 0.5, 0.75, 0.98][$i] }}" class="group flex gap-4 md:flex-col md:items-center md:text-center">
                            <span class="step-icon relative grid size-14 shrink-0 place-items-center rounded-2xl bg-white text-white shadow-lg ring-4 shadow-primary/30 ring-surface">
                                <span class="step-fill absolute inset-0 rounded-2xl bg-linear-to-br from-primary-500 to-primary transition group-hover:brightness-110" aria-hidden="true"></span>
                                <flux:icon :name="$icon" class="relative" />
                                <span class="absolute -top-2 -right-2 grid size-6 place-items-center rounded-full bg-white text-[11px] font-extrabold text-primary-800 shadow ring-1 ring-primary-200">{{ $i + 1 }}</span>
                            </span>
                            <span class="step-text md:mt-4">
                                <span class="flex items-center gap-2 md:justify-center">
                                    <span class="font-bold text-ink">{{ $title }}</span>
                                    <span class="rounded-md bg-white px-1.5 py-0.5 font-mono text-[10px] font-bold text-muted ring-1 ring-line">{{ $code }}</span>
                                </span>
                                <span class="mt-1 block text-sm text-ink-2">{{ $text }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- Galeri kegiatan: video latar di kotak tinggi, foto pilihan Kepala Lab; klik membuka lightbox --}}
    @if ($gallery->isNotEmpty())
        <section class="mx-auto max-w-6xl px-5 pt-20">
            <div class="flex flex-wrap items-end justify-between gap-4" data-reveal>
                <div>
                    <p class="text-sm font-bold tracking-wide text-primary">KEGIATAN DI LAB</p>
                    <h2 class="mt-1 font-display text-3xl font-extrabold text-primary-900">Begini suasana praktikumnya</h2>
                    <p class="mt-2 max-w-2xl text-ink-2">Mahasiswa memerankan petugas loket, rekam medis, pengolah data, sampai pengelola program Puskesmas.</p>
                </div>
                <a href="{{ route('public.gallery') }}" class="group inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700" wire:navigate>Lihat semua kegiatan ({{ $galleryCount }}) <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-0.5" /></a>
            </div>
            @php
                $bento = $gallery->values();
                $classFor = function (int $i, $item) use ($bento): string {
                    if ($item->isVideo()) {
                        return 'row-span-2';
                    }

                    return $i === 1 ? 'col-span-2 row-span-2' : '';
                };
            @endphp
            <div x-data="silakesGallery(@js($bento->map->toLightbox()))" class="mt-8 grid auto-rows-[150px] grid-cols-2 gap-4 sm:auto-rows-[190px] lg:grid-cols-4" data-reveal-stagger="90">
                @foreach ($bento as $i => $item)
                    <div data-reveal class="{{ $classFor($i, $item) }}">
                        @include('livewire.public._gallery-tile', ['item' => $item, 'index' => $i, 'class' => 'h-full'])
                    </div>
                @endforeach
                @include('livewire.public._gallery-lightbox')
            </div>
        </section>
    @endif

    {{-- Tiga pilar + jadwal terdekat --}}
    <section class="mx-auto grid max-w-6xl gap-8 px-5 pt-20 lg:grid-cols-[1fr_1.1fr]">
        <div>
            <div data-reveal>
                <p class="text-sm font-bold tracking-wide text-primary">TIGA PILAR</p>
                <h2 class="mt-1 font-display text-2xl font-extrabold text-primary-900 sm:text-3xl">Lebih dari aplikasi praktik</h2>
            </div>
            <ul class="mt-6 space-y-3" data-reveal-stagger="120">
                @foreach ([
                    ['computer-desktop', 'Simulasi praktik', 'Mini-SIMRS dan mini-SIMPUS dengan rumah sakit dan Puskesmas fiktif.', 'bg-primary-50 text-primary'],
                    ['academic-cap', 'Pembelajaran praktikum', 'Kelas, skenario, presensi, peran simulasi, rubrik, dan nilai.', 'bg-teal-bg text-teal'],
                    ['wrench-screwdriver', 'Pengelolaan lab', 'Jadwal ruang, inventaris, peminjaman, pemeliharaan, checklist, logbook.', 'bg-sky-bg text-sky'],
                ] as [$icon, $title, $text, $tone])
                    <li data-reveal="left" class="group flex gap-4 rounded-2xl p-3 transition duration-300 hover:bg-white hover:shadow-card">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl transition duration-300 group-hover:scale-110 group-hover:-rotate-6 {{ $tone }}"><flux:icon :name="$icon" /></span>
                        <span><span class="block font-bold text-ink">{{ $title }}</span><span class="block text-sm text-ink-2">{{ $text }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="card p-6" data-reveal="right">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-display text-lg font-extrabold text-primary-900">Pemakaian lab terdekat</h2>
                <a href="{{ route('public.schedule') }}" class="group inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700" wire:navigate>Jadwal lengkap <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-0.5" /></a>
            </div>
            @if ($upcoming->isEmpty())
                <x-ui.empty-state image="kosong-jadwal" title="Belum ada jadwal dalam dua minggu ke depan" description="Jadwal praktikum dan pemakaian ruang yang disetujui akan tampil di sini." />
            @else
                <ul class="mt-4 divide-y divide-line">
                    @foreach ($upcoming as $event)
                        <li class="flex items-center gap-4 rounded-xl py-3 transition hover:bg-surface">
                            <span class="grid w-14 shrink-0 place-items-center rounded-xl bg-primary-50 py-1.5 text-primary-700">
                                <span class="font-display text-lg leading-none font-extrabold">{{ $event['starts_at']->format('d') }}</span>
                                <span class="text-[10px] font-bold uppercase">{{ $event['starts_at']->translatedFormat('M') }}</span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-ink">{{ $event['title'] }}</span>
                                <span class="block truncate text-xs text-muted">{{ $event['subtitle'] }}, {{ $rooms[$event['room_id']] ?? 'Ruang' }}</span>
                            </span>
                            <span class="shrink-0 text-xs font-semibold text-ink-2">{{ $event['starts_at']->format('H:i') }}–{{ $event['ends_at']->format('H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- Ajakan: ilustrasi beranda mengintip dari kanan --}}
    <section class="mx-auto max-w-6xl px-5 py-20">
        <div class="relative overflow-hidden rounded-3xl bg-linear-to-br from-primary-800 to-primary text-white" data-reveal="zoom">
            <svg class="pointer-events-none absolute -top-6 right-0 h-full w-1/2 animate-[spin_90s_linear_infinite] opacity-30 motion-reduce:animate-none" style="transform-origin: 83% 20%" viewBox="0 0 300 200" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <circle cx="250" cy="40" r="70" fill="none" stroke="#fff" stroke-width="2"/><circle cx="250" cy="40" r="110" fill="none" stroke="#fff" stroke-width="1.5" stroke-dasharray="3 10"/><circle cx="250" cy="40" r="150" fill="none" stroke="#fff" stroke-width="1"/>
            </svg>
            <div class="relative grid items-center gap-8 px-6 py-10 sm:px-12 md:grid-cols-[1.15fr_1fr] md:py-12">
                <div>
                    <h2 class="font-display text-2xl font-extrabold sm:text-3xl">Siap praktik hari ini?</h2>
                    <p class="mt-2 max-w-lg text-primary-100">Mahasiswa masuk dengan NIM, dosen dengan NIDN. Akun dibuat oleh Kepala Lab.</p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn-shine group inline-flex h-12 items-center gap-2 rounded-xl bg-white px-5 text-sm font-bold text-primary-800 transition hover:-translate-y-0.5 hover:bg-primary-50 hover:shadow-xl" style="{{ $shine }}">{{ auth()->check() ? 'Buka dasbor' : 'Masuk sekarang' }} <flux:icon.arrow-right variant="micro" class="transition group-hover:translate-x-0.5" /></a>
                        <a href="{{ route('public.rules') }}" class="btn-shine inline-flex h-12 items-center gap-2 rounded-xl px-5 text-sm font-bold text-white ring-1 ring-white/40 transition hover:-translate-y-0.5 hover:bg-white/10 hover:ring-white/70" wire:navigate>Baca tata tertib</a>
                    </div>
                </div>
                <div class="relative hidden md:block">
                    <div class="-mb-24 rotate-3 overflow-hidden rounded-[1.75rem] bg-white p-2 shadow-2xl shadow-primary-900/40 ring-1 ring-white/40 transition duration-500 hover:-translate-y-2 hover:rotate-1" data-tilt="4">
                        <x-ui.image name="hero-beranda" alt="Ilustrasi suasana lab: petugas loket, rekam medis, dan dasbor bekerja bersama" class="aspect-[4/3] w-full rounded-[1.4rem] object-cover" width="480" height="360" />
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
