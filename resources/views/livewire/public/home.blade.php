@php
    $hasPhoto = \App\Support\SiteImages::available('hero-foto');
    $rasterHero = \App\Support\SiteImages::isRaster('hero-beranda');
@endphp
<div>
    {{-- Hero: foto latar opsional + gradasi ungu + ornamen SVG --}}
    <section class="relative isolate overflow-hidden bg-primary-900 text-white">
        @if ($hasPhoto)
            <img src="{{ \App\Support\SiteImages::url('hero-foto') }}" alt="" class="absolute inset-0 -z-20 size-full object-cover" width="1500" height="640">
            <div class="absolute inset-0 -z-10 bg-linear-to-r from-primary-900 via-primary-900/90 to-primary-800/65" aria-hidden="true"></div>
        @else
            <div class="absolute inset-0 -z-10 bg-linear-to-br from-primary-900 via-primary-800 to-primary" aria-hidden="true"></div>
        @endif
        <svg class="pointer-events-none absolute inset-0 -z-10 size-full opacity-[.15]" aria-hidden="true">
            <defs><pattern id="titik" width="22" height="22" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.4" fill="#fff"/></pattern></defs>
            <rect width="100%" height="100%" fill="url(#titik)"/>
        </svg>
        <div class="pointer-events-none absolute -top-32 -right-24 -z-10 size-[28rem] rounded-full bg-primary-500/30 blur-2xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-40 -left-20 -z-10 size-96 rounded-full bg-teal/25 blur-2xl" aria-hidden="true"></div>

        <div class="mx-auto grid max-w-6xl items-center gap-10 px-5 pt-14 pb-28 lg:grid-cols-[1.05fr_1fr] lg:pt-20 lg:pb-36">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-primary-100 ring-1 ring-white/20 backdrop-blur">
                    <span class="size-1.5 rounded-full bg-warning"></span> LABORATORIUM SIMULASI TERPADU
                </span>
                <h1 class="mt-5 font-display text-4xl leading-[1.12] font-extrabold sm:text-5xl">
                    Berlatih mengelola fasilitas kesehatan,
                    <span class="bg-linear-to-r from-warning via-primary-200 to-white bg-clip-text text-transparent">dari loket sampai laporan.</span>
                </h1>
                <p class="mt-5 max-w-xl text-base leading-relaxed text-primary-100">
                    Praktikum administrasi rumah sakit, klinik, dan Puskesmas dalam satu aplikasi:
                    pendaftaran pasien, rekam medis, tagihan, hingga dasbor dan laporan, memakai data simulasi yang aman.
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('dashboard') }}" class="inline-flex h-12 items-center gap-2 rounded-xl bg-white px-5 text-sm font-bold text-primary-800 shadow-lg shadow-primary-900/30 transition hover:-translate-y-0.5 hover:bg-primary-50">Buka dasbor <flux:icon.arrow-right variant="micro" /></a>
                    @else
                        <a href="{{ route('login') }}" class="inline-flex h-12 items-center gap-2 rounded-xl bg-white px-5 text-sm font-bold text-primary-800 shadow-lg shadow-primary-900/30 transition hover:-translate-y-0.5 hover:bg-primary-50" wire:navigate>Masuk ke {{ config('app.name') }} <flux:icon.arrow-right variant="micro" /></a>
                    @endauth
                    <a href="{{ route('public.schedule') }}" class="inline-flex h-12 items-center gap-2 rounded-xl px-5 text-sm font-bold text-white ring-1 ring-white/40 transition hover:bg-white/10" wire:navigate><flux:icon.calendar-days variant="micro" /> Lihat jadwal lab</a>
                </div>
                <ul class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm text-primary-100">
                    <li class="flex items-center gap-2"><flux:icon.shield-check variant="mini" class="text-warning" /> Data pasien fiktif</li>
                    <li class="flex items-center gap-2"><flux:icon.squares-2x2 variant="mini" class="text-warning" /> 6 unit praktik</li>
                    <li class="flex items-center gap-2"><flux:icon.identification variant="mini" class="text-warning" /> Masuk dengan NIM / NIDN</li>
                </ul>
            </div>
            <div class="relative">
                @if ($rasterHero)
                    {{-- Ilustrasi raster berlatar terang: tampil sebagai kartu miring dengan ornamen. --}}
                    <div class="pointer-events-none absolute -top-5 -right-3 size-24 rounded-3xl bg-warning/90 rotate-12" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute -bottom-6 -left-5 size-28 rounded-full border-[10px] border-teal/60" aria-hidden="true"></div>
                    <div class="relative mx-auto max-w-lg rotate-1 overflow-hidden rounded-[2rem] bg-white p-2 shadow-2xl shadow-primary-900/50 ring-1 ring-white/40 transition duration-300 hover:rotate-0 motion-reduce:transition-none">
                        <x-ui.image name="hero-beranda" alt="Ilustrasi suasana lab: petugas loket, rekam medis, dan dasbor bekerja bersama" eager class="aspect-[4/3] w-full rounded-[1.6rem] object-cover" width="560" height="420" />
                    </div>
                    <div class="absolute -bottom-5 left-6 flex items-center gap-2 rounded-2xl bg-white px-3 py-2 text-xs font-semibold text-ink shadow-lg">
                        <span class="grid size-7 place-items-center rounded-lg bg-success-bg text-success-text"><flux:icon.shield-check variant="micro" /></span> Data simulasi, aman untuk latihan
                    </div>
                @else
                    <div class="pointer-events-none absolute inset-6 rounded-[2.5rem] bg-white/5 ring-1 ring-white/10" aria-hidden="true"></div>
                    <x-ui.image name="hero-beranda" alt="Ilustrasi alur praktik: loket pendaftaran, dasbor, rekam medis, dan kuitansi" eager class="relative mx-auto w-full max-w-lg" width="560" height="440" />
                @endif
            </div>
        </div>
        <svg class="pointer-events-none absolute -bottom-px left-0 w-full text-white" viewBox="0 0 1440 80" preserveAspectRatio="none" aria-hidden="true">
            <path d="M0 48c180-30 400-44 640-22s520 46 800 4v50H0z" fill="currentColor"/>
        </svg>
    </section>

    {{-- Angka singkat --}}
    <section class="relative z-10 mx-auto -mt-16 max-w-6xl px-5">
        <div class="grid grid-cols-2 gap-4 rounded-3xl bg-white p-4 shadow-card ring-1 ring-line sm:p-6 lg:grid-cols-4">
            @foreach ([
                ['Unit praktik', $stats['units'], 'squares-2x2', 'bg-primary-50 text-primary'],
                ['Mata kuliah terkait', $stats['courses'], 'academic-cap', 'bg-teal-bg text-teal'],
                ['Jenis alat', $stats['items'], 'computer-desktop', 'bg-sky-bg text-sky'],
                ['Ruang lab', $stats['rooms'], 'building-office-2', 'bg-warning-bg text-warning-text'],
            ] as [$label, $value, $icon, $tone])
                <div class="flex items-center gap-3 rounded-2xl p-2">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl {{ $tone }}"><flux:icon :name="$icon" /></span>
                    <span><span class="block font-display text-2xl font-extrabold text-ink">{{ $value }}</span><span class="block text-xs text-muted">{{ $label }}</span></span>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Enam unit --}}
    <section id="unit" class="mx-auto max-w-6xl scroll-mt-20 px-5 pt-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold tracking-wide text-primary">UNIT PRAKTIK</p>
                <h2 class="mt-1 font-display text-3xl font-extrabold text-primary-900">Enam unit, satu alur yang saling tersambung</h2>
                <p class="mt-2 max-w-2xl text-ink-2">Setiap unit mewakili satu bagian fasilitas kesehatan. Data dicatat sekali di sumbernya, lalu dipakai ulang unit lain.</p>
            </div>
            <a href="{{ route('public.units') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700" wire:navigate>Semua unit <flux:icon.arrow-right variant="micro" /></a>
        </div>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($units as $unit)
                @include('livewire.public._unit-card', ['unit' => $unit])
            @endforeach
        </div>
    </section>

    {{-- Alur satu pasien --}}
    <section class="mx-auto max-w-6xl px-5 pt-20">
        <div class="relative overflow-hidden rounded-3xl bg-surface px-6 py-10 ring-1 ring-line sm:px-10">
            <svg class="pointer-events-none absolute -right-10 -bottom-10 size-56 text-primary-100" viewBox="0 0 200 200" aria-hidden="true"><circle cx="100" cy="100" r="96" fill="none" stroke="currentColor" stroke-width="14" stroke-dasharray="4 18" stroke-linecap="round"/></svg>
            <p class="text-sm font-bold tracking-wide text-primary">CONTOH ALUR</p>
            <h2 class="mt-1 font-display text-2xl font-extrabold text-primary-900 sm:text-3xl">Satu pasien, dari loket sampai laporan</h2>
            <ol class="relative mt-8 grid gap-4 md:grid-cols-5">
                @foreach ([
                    ['ticket', 'Loket', 'Daftar pasien lama tanpa nomor RM baru, ambil antrean', 'U-01'],
                    ['user-group', 'Pelayanan', 'Panggil, layani, order lab, atau rawat inap', 'U-01'],
                    ['folder-open', 'Rekam medis', 'Lengkapi RME, beri kode, finalisasi', 'U-02'],
                    ['banknotes', 'Kasir', 'Tagihan dari layanan, bayar, cetak kuitansi', 'U-05'],
                    ['chart-bar', 'Laporan', 'Dasbor indikator dan laporan bulanan', 'U-03'],
                ] as $i => [$icon, $title, $text, $code])
                    <li class="relative rounded-2xl bg-white p-5 ring-1 ring-line">
                        <div class="flex items-center justify-between">
                            <span class="grid size-11 place-items-center rounded-xl bg-linear-to-br from-primary-500 to-primary text-white shadow-md shadow-primary/30"><flux:icon :name="$icon" variant="mini" /></span>
                            <span class="font-mono text-[11px] font-bold text-muted">{{ $code }}</span>
                        </div>
                        <h3 class="mt-4 font-bold text-ink"><span class="text-primary">{{ $i + 1 }}.</span> {{ $title }}</h3>
                        <p class="mt-1 text-sm text-ink-2">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Tiga pilar + jadwal terdekat --}}
    <section class="mx-auto grid max-w-6xl gap-8 px-5 pt-20 lg:grid-cols-[1fr_1.1fr]">
        <div>
            <p class="text-sm font-bold tracking-wide text-primary">TIGA PILAR</p>
            <h2 class="mt-1 font-display text-2xl font-extrabold text-primary-900 sm:text-3xl">Lebih dari aplikasi praktik</h2>
            <ul class="mt-6 space-y-4">
                @foreach ([
                    ['computer-desktop', 'Simulasi praktik', 'Mini-SIMRS dan mini-SIMPUS dengan rumah sakit dan Puskesmas fiktif.', 'bg-primary-50 text-primary'],
                    ['academic-cap', 'Pembelajaran praktikum', 'Kelas, skenario, presensi, peran simulasi, rubrik, dan nilai.', 'bg-teal-bg text-teal'],
                    ['wrench-screwdriver', 'Pengelolaan lab', 'Jadwal ruang, inventaris, peminjaman, pemeliharaan, checklist, logbook.', 'bg-sky-bg text-sky'],
                ] as [$icon, $title, $text, $tone])
                    <li class="flex gap-4 rounded-2xl p-1">
                        <span class="grid size-12 shrink-0 place-items-center rounded-2xl {{ $tone }}"><flux:icon :name="$icon" /></span>
                        <span><span class="block font-bold text-ink">{{ $title }}</span><span class="block text-sm text-ink-2">{{ $text }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="card p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-display text-lg font-extrabold text-primary-900">Pemakaian lab terdekat</h2>
                <a href="{{ route('public.schedule') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700" wire:navigate>Jadwal lengkap <flux:icon.arrow-right variant="micro" /></a>
            </div>
            @if ($upcoming->isEmpty())
                <x-ui.empty-state image="kosong-jadwal" title="Belum ada jadwal dalam dua minggu ke depan" description="Jadwal praktikum dan pemakaian ruang yang disetujui akan tampil di sini." />
            @else
                <ul class="mt-4 divide-y divide-line">
                    @foreach ($upcoming as $event)
                        <li class="flex items-center gap-4 py-3">
                            <span class="grid w-14 shrink-0 place-items-center rounded-xl bg-primary-50 py-1.5 text-primary-700">
                                <span class="font-display text-lg leading-none font-extrabold">{{ $event['starts_at']->format('d') }}</span>
                                <span class="text-[10px] font-bold uppercase">{{ $event['starts_at']->translatedFormat('M') }}</span>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-ink">{{ $event['title'] }}</span>
                                <span class="block truncate text-xs text-muted">{{ $event['subtitle'] }} · {{ $rooms[$event['room_id']] ?? 'Ruang' }}</span>
                            </span>
                            <span class="shrink-0 text-xs font-semibold text-ink-2">{{ $event['starts_at']->format('H:i') }}–{{ $event['ends_at']->format('H:i') }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    {{-- Ajakan --}}
    <section class="mx-auto max-w-6xl px-5 py-20">
        <div class="relative overflow-hidden rounded-3xl bg-linear-to-br from-primary-800 to-primary px-6 py-10 text-white sm:px-12">
            <svg class="pointer-events-none absolute -top-6 right-0 h-full w-1/2 opacity-30" viewBox="0 0 300 200" preserveAspectRatio="xMaxYMid slice" aria-hidden="true">
                <circle cx="250" cy="40" r="70" fill="none" stroke="#fff" stroke-width="2"/><circle cx="250" cy="40" r="110" fill="none" stroke="#fff" stroke-width="1.5"/><circle cx="250" cy="40" r="150" fill="none" stroke="#fff" stroke-width="1"/>
            </svg>
            <div class="relative flex flex-col items-start gap-6 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="font-display text-2xl font-extrabold sm:text-3xl">Siap praktik hari ini?</h2>
                    <p class="mt-2 max-w-lg text-primary-100">Mahasiswa masuk dengan NIM, dosen dengan NIDN. Akun dibuat oleh Kepala Lab.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="inline-flex h-12 items-center gap-2 rounded-xl bg-white px-5 text-sm font-bold text-primary-800 transition hover:bg-primary-50">{{ auth()->check() ? 'Buka dasbor' : 'Masuk sekarang' }} <flux:icon.arrow-right variant="micro" /></a>
                    <a href="{{ route('public.rules') }}" class="inline-flex h-12 items-center gap-2 rounded-xl px-5 text-sm font-bold text-white ring-1 ring-white/40 transition hover:bg-white/10" wire:navigate>Baca tata tertib</a>
                </div>
            </div>
        </div>
    </section>
</div>
