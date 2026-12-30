<!DOCTYPE html>
<html lang="id">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white">
        <div class="grid min-h-svh lg:grid-cols-2">
            {{-- Panel foto kegiatan (slot login-foto); bila tidak ada, ilustrasi login di atas gradasi ungu --}}
            @php($loginPhoto = \App\Support\SiteImages::available('login-foto'))
            <div class="relative isolate hidden overflow-hidden bg-linear-to-br from-primary-900 via-primary-800 to-primary lg:flex lg:flex-col lg:justify-between lg:p-12">
                @if ($loginPhoto)
                    <img src="{{ site_image('login-foto') }}" alt="" class="absolute inset-0 -z-20 size-full object-cover" width="900" height="1200">
                    <div class="absolute inset-0 -z-10 bg-linear-to-b from-primary-900/80 via-primary-900/60 to-primary-900/95" aria-hidden="true"></div>
                @else
                    <div class="pointer-events-none absolute -top-24 -right-24 size-80 rounded-full bg-white/10" aria-hidden="true"></div>
                    <div class="pointer-events-none absolute bottom-10 -left-16 size-56 rounded-full bg-primary-500/30" aria-hidden="true"></div>
                @endif

                <a href="{{ route('home') }}" class="relative inline-flex self-start" wire:navigate>
                    <x-brand tone="dark" size="lg" />
                </a>

                <div class="relative">
                    @unless ($loginPhoto)
                        <x-ui.image name="login" alt="Ilustrasi petugas administrasi kesehatan bekerja di depan komputer" eager class="mx-auto mb-8 w-full max-w-md" width="480" height="400" />
                    @endunless
                    <div class="mb-6 inline-flex items-center gap-4 rounded-2xl bg-white/95 px-4 py-2.5 shadow-lg">
                        <img src="{{ site_image('logo-prodi') }}" alt="{{ \App\Support\SiteImages::alt('logo-prodi', 'Logo Prodi Administrasi Kesehatan Universitas Ivet') }}" class="h-8 w-auto" height="32">
                        <span class="h-8 w-px bg-line" aria-hidden="true"></span>
                        <img src="{{ site_image('logo-fakultas') }}" alt="{{ \App\Support\SiteImages::alt('logo-fakultas', 'Logo Fakultas Ilmu Kesehatan') }}" class="h-10 w-auto" height="40">
                    </div>
                    <h2 class="max-w-md text-3xl font-extrabold leading-tight text-white">Belajar mengelola fasilitas kesehatan lewat simulasi.</h2>
                    <p class="mt-3 max-w-md text-sm text-primary-100">Praktik pendaftaran pasien, rekam medis, tagihan, sampai laporan, dengan data fiktif yang aman.</p>
                </div>

                <p class="relative text-xs text-primary-200">Prodi S1 Administrasi Kesehatan · Fakultas Ilmu Kesehatan</p>

                {{-- REKA, maskot Adminkes, menyapa di pojok panel --}}
                <div class="pointer-events-none absolute right-6 bottom-0 hidden flex-col items-end xl:flex" aria-hidden="true">
                    <x-reka.bubble tail="bottom" class="mr-16 mb-3 w-52 text-[13px]" style="--tail-x: 150px">
                        <span class="font-bold text-ink">Hai, aku REKA!</span> Masuk pakai NIM, NIDN, atau email, ya.
                    </x-reka.bubble>
                    <img src="{{ asset('images/reka/reka.webp') }}" alt="" class="reka-bob -mb-4 h-60 w-auto drop-shadow-[0_18px_24px_rgba(0,0,0,0.35)]" width="212" height="240">
                </div>
            </div>

            {{-- Panel formulir --}}
            <div class="flex flex-col items-center justify-center bg-surface px-6 py-10 sm:px-10">
                <a href="{{ route('home') }}" class="mb-8 lg:hidden" wire:navigate>
                    <x-brand />
                </a>
                <div class="mb-4 flex w-full max-w-md items-center gap-3 xl:hidden">
                    <img src="{{ asset('images/reka/reka-wajah.webp') }}" alt="" class="size-12 shrink-0 rounded-full bg-primary-50 shadow-card ring-4 ring-white" width="48" height="48">
                    <x-reka.bubble tail="left" class="flex-1 py-2 text-[13px]" style="--tail-y: 14px">
                        <span class="font-bold text-ink">Hai, aku REKA!</span> Masuk pakai NIM, NIDN, atau email, ya.
                    </x-reka.bubble>
                </div>
                <div class="card w-full max-w-md p-8">
                    {{ $slot }}
                </div>
                <a href="{{ route('home') }}" class="mt-6 inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700" wire:navigate>
                    <flux:icon.arrow-left variant="micro" /> Kembali ke beranda
                </a>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
