{{--
    Banner sambutan beranda tiap peran: nama + ringkasan hari ini + REKA (maskot Adminkes) dengan tips harian.
    Bila Kepala Lab mengunggah gambar sambutan-{peran} di /admin/tampilan, gambar itu yang dipakai.
--}}
@props(['role', 'name'])

@php
    $custom = \App\Support\SiteImages::has('sambutan-'.$role);
    $tip = \App\Support\RekaTips::forToday($role);
@endphp

<div {{ $attributes->class('relative mb-8 overflow-hidden rounded-3xl bg-linear-to-br from-primary-900 to-primary px-6 py-7 text-white shadow-card sm:px-8') }}>
    <div class="pointer-events-none absolute -top-16 -right-10 size-56 rounded-full bg-white/10" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-20 left-1/3 size-48 rounded-full bg-primary-500/30" aria-hidden="true"></div>
    <div class="relative flex flex-col items-start gap-6 sm:flex-row sm:items-center sm:justify-between">
        <div class="max-w-xl">
            <p class="text-sm font-medium text-primary-200">{{ now()->translatedFormat('l, d M Y') }}</p>
            <h1 class="mt-1 text-2xl font-extrabold sm:text-3xl">Selamat datang, {{ $name }}</h1>
            <div class="mt-2 text-sm text-primary-100">{{ $slot }}</div>
            @if (! $custom && $tip)
                <p class="mt-4 flex items-start gap-2 rounded-2xl bg-white/10 px-3 py-2 text-sm text-primary-50 ring-1 ring-white/15 md:hidden">
                    <img src="{{ asset('images/reka/reka-wajah.webp') }}" alt="" class="size-8 shrink-0 rounded-full bg-white" width="32" height="32">
                    <span><span class="font-bold text-white">Tips dari REKA:</span> {{ $tip }}</span>
                </p>
            @endif
        </div>

        @if ($custom)
            <x-ui.image :name="'sambutan-'.$role" alt="" eager class="hidden h-36 w-auto shrink-0 sm:block" width="216" height="144" />
        @elseif ($tip)
            <div class="-my-7 hidden shrink-0 items-end gap-2 self-end md:flex">
                <x-reka.bubble tail="right" class="mb-9 w-60 text-[13px] lg:w-72" style="--tail-y: 26px">
                    <span class="block text-xs font-bold tracking-wide text-primary">TIPS DARI REKA</span>
                    <span class="mt-0.5 block text-ink-2">{{ $tip }}</span>
                </x-reka.bubble>
                <img src="{{ asset('images/reka/reka-kecil.webp') }}" alt="REKA, maskot Adminkes" class="reka-bob -mb-3 h-40 w-auto drop-shadow-[0_12px_18px_rgba(0,0,0,0.25)]" width="142" height="160">
            </div>
        @endif
    </div>
</div>
