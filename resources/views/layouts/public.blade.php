{{-- Layout halaman publik (AGENT.md §8.2): navbar putih, konten, footer. Bisa dibuka tanpa masuk akun. --}}
@php
    $links = [
        ['label' => 'Beranda', 'route' => 'home', 'active' => 'home'],
        ['label' => 'Unit Praktik', 'route' => 'public.units', 'active' => 'public.unit*'],
        ['label' => 'Jadwal Lab', 'route' => 'public.schedule', 'active' => 'public.schedule'],
        ['label' => 'Galeri', 'route' => 'public.gallery', 'active' => 'public.gallery'],
        ['label' => 'Tata Tertib', 'route' => 'public.rules', 'active' => 'public.rules'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
    <head>
        @include('partials.head')
        {{-- Efek gerak (resources/js/motion.js): sembunyikan konten [data-reveal] sejak awal agar tidak berkedip.
             .motion-ok = gerak penuh; .motion-soft = pengguna memilih "kurangi gerakan" (mis. Efek animasi Windows
             dimatikan): konten hanya memudar masuk, tanpa geser, miring, atau paralaks. Bila skrip gagal dimuat,
             semua konten ditampilkan setelah 2,5 detik. --}}
        <script>
            (function () {
                var root = document.documentElement;
                var mode = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'motion-soft' : 'motion-ok';
                root.classList.add('js', mode);
                setTimeout(function () { if (!window.__silakesMotionReady) root.classList.remove(mode); }, 2500);
            })();
        </script>
    </head>
    <body class="min-h-screen bg-white text-ink" x-data="{ menuOpen: false }">
        <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2">Lewati ke konten</a>

        <header data-header class="sticky top-0 z-40 border-b border-line/80 bg-white/85 backdrop-blur">
            <nav class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-5" aria-label="Menu utama">
                <a href="{{ route('home') }}" class="flex items-center gap-3" wire:navigate>
                    <img src="{{ asset('images/logo-silakes.svg') }}" alt="" class="size-9" width="36" height="36">
                    <span class="leading-tight">
                        <span class="block font-display text-lg font-extrabold text-primary-900">{{ config('app.name') }}</span>
                        <span class="block text-[11px] text-muted">Lab Administrasi Kesehatan</span>
                    </span>
                    @if (\App\Support\SiteImages::available('logo-prodi'))
                        <span class="hidden h-8 w-px bg-line lg:block" aria-hidden="true"></span>
                        <img src="{{ site_image('logo-prodi') }}" alt="{{ \App\Support\SiteImages::alt('logo-prodi', 'Logo Prodi Administrasi Kesehatan Universitas Ivet') }}" class="hidden h-8 w-auto lg:block" height="32">
                    @endif
                </a>

                <div class="hidden items-center gap-1 md:flex">
                    @foreach ($links as $link)
                        <a href="{{ route($link['route']) }}" wire:navigate
                            @class([
                                'rounded-lg px-3 py-2 text-sm font-semibold transition duration-150',
                                'bg-primary-50 text-primary-700' => request()->routeIs($link['active']),
                                'text-ink-2 hover:bg-surface hover:text-ink' => ! request()->routeIs($link['active']),
                            ])
                            @if (request()->routeIs($link['active'])) aria-current="page" @endif>{{ $link['label'] }}</a>
                    @endforeach
                </div>

                <div class="flex items-center gap-2">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn-shine hidden h-10 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-semibold text-white transition hover:bg-primary-700 sm:inline-flex">
                            Buka dasbor <flux:icon.arrow-right variant="micro" />
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn-shine hidden h-10 items-center gap-2 rounded-xl bg-primary px-4 text-sm font-semibold text-white transition hover:bg-primary-700 sm:inline-flex" wire:navigate>
                            <flux:icon.arrow-right-end-on-rectangle variant="micro" /> Masuk
                        </a>
                    @endauth
                    <button type="button" class="grid size-10 place-items-center rounded-lg text-ink-2 hover:bg-surface md:hidden" @click="menuOpen = ! menuOpen" :aria-expanded="menuOpen" aria-controls="menu-publik" aria-label="Buka menu">
                        <flux:icon.bars-3 />
                    </button>
                </div>
            </nav>

            <div class="pointer-events-none absolute inset-x-0 -bottom-px h-0.5 overflow-hidden" aria-hidden="true">
                <div data-scroll-progress class="h-full bg-linear-to-r from-primary to-warning"></div>
            </div>

            <div id="menu-publik" x-show="menuOpen" x-transition.opacity x-cloak class="border-t border-line bg-white px-5 py-3 md:hidden">
                @foreach ($links as $link)
                    <a href="{{ route($link['route']) }}" wire:navigate @class(['block rounded-lg px-3 py-2.5 text-sm font-semibold', 'bg-primary-50 text-primary-700' => request()->routeIs($link['active']), 'text-ink-2' => ! request()->routeIs($link['active'])])>{{ $link['label'] }}</a>
                @endforeach
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="mt-2 block rounded-xl bg-primary px-3 py-2.5 text-center text-sm font-semibold text-white">{{ auth()->check() ? 'Buka dasbor' : 'Masuk' }}</a>
            </div>
        </header>

        {{-- overflow-x-clip: efek muncul dari kiri/kanan tidak membuat halaman bisa digeser ke samping di HP. --}}
        <main id="konten" class="overflow-x-clip">
            {{ $slot }}
        </main>

        <footer class="relative overflow-hidden bg-primary-900 text-primary-100">
            <svg class="pointer-events-none absolute -top-px left-0 w-full text-white" viewBox="0 0 1440 48" preserveAspectRatio="none" aria-hidden="true">
                <path d="M0 0h1440v14c-160 22-360 34-600 18S220 10 0 30z" fill="currentColor"/>
            </svg>
            <div class="pointer-events-none absolute -right-20 -bottom-24 size-72 rounded-full bg-primary/30" aria-hidden="true"></div>
            <div class="relative mx-auto grid max-w-6xl gap-10 px-5 pt-20 pb-10 md:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <div class="flex items-center gap-3">
                        <img src="{{ asset('images/logo-silakes.svg') }}" alt="" class="size-10" width="40" height="40">
                        <span class="font-display text-xl font-extrabold text-white">{{ config('app.name') }}</span>
                    </div>
                    <div class="mt-5 inline-flex flex-wrap items-center gap-4 rounded-2xl bg-white px-4 py-3 shadow-lg shadow-primary-900/40">
                        <img src="{{ site_image('logo-prodi') }}" alt="{{ \App\Support\SiteImages::alt('logo-prodi', 'Logo Prodi Administrasi Kesehatan Universitas Ivet') }}" class="h-9 w-auto" height="36" loading="lazy">
                        <span class="h-9 w-px bg-line" aria-hidden="true"></span>
                        <img src="{{ site_image('logo-fakultas') }}" alt="{{ \App\Support\SiteImages::alt('logo-fakultas', 'Logo Fakultas Ilmu Kesehatan') }}" class="h-11 w-auto" height="44" loading="lazy">
                    </div>
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-primary-200">
                        Sistem Informasi Laboratorium Administrasi Kesehatan. Laboratorium simulasi Prodi S1 Administrasi Kesehatan,
                        bukan klinik: tidak ada pelayanan atau tindakan medis nyata.
                    </p>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-white">Halaman</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($links as $link)
                            <li><a href="{{ route($link['route']) }}" class="text-primary-200 hover:text-white" wire:navigate>{{ $link['label'] }}</a></li>
                        @endforeach
                        <li><a href="{{ route('login') }}" class="text-primary-200 hover:text-white">Masuk</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-white">Data aman</h2>
                    <p class="mt-3 text-sm leading-relaxed text-primary-200">
                        Semua pasien, pegawai, dan fasilitas di dalam aplikasi praktik adalah <strong class="text-white">data fiktif</strong>.
                        Jangan memasukkan data pasien sungguhan.
                    </p>
                </div>
            </div>
            <div class="relative border-t border-white/10">
                <p class="mx-auto max-w-6xl px-5 py-5 text-xs text-primary-300">© {{ now()->year }} {{ config('app.name') }} · Prodi S1 Administrasi Kesehatan · Fakultas Ilmu Kesehatan</p>
            </div>
        </footer>

        @fluxScripts
    </body>
</html>
