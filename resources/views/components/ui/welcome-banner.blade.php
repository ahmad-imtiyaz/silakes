{{-- Banner sambutan beranda tiap peran: ilustrasi + nama + ringkasan hari ini. --}}
@props(['role', 'name'])

<div {{ $attributes->class('relative mb-8 overflow-hidden rounded-3xl bg-linear-to-br from-primary-900 to-primary px-6 py-7 text-white shadow-card sm:px-8') }}>
    <div class="pointer-events-none absolute -top-16 -right-10 size-56 rounded-full bg-white/10" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-20 left-1/3 size-48 rounded-full bg-primary-500/30" aria-hidden="true"></div>
    <div class="relative flex flex-col items-start gap-6 sm:flex-row sm:items-center sm:justify-between">
        <div class="max-w-xl">
            <p class="text-sm font-medium text-primary-200">{{ now()->translatedFormat('l, d M Y') }}</p>
            <h1 class="mt-1 text-2xl font-extrabold sm:text-3xl">Selamat datang, {{ $name }}</h1>
            <div class="mt-2 text-sm text-primary-100">{{ $slot }}</div>
        </div>
        <x-ui.image :name="'sambutan-'.$role" alt="" eager class="hidden h-36 w-auto shrink-0 sm:block" width="216" height="144" />
    </div>
</div>
