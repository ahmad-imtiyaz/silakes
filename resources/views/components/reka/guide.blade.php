{{--
    Pemandu mengambang REKA di halaman publik (Langkah 26): tombol wajah REKA di pojok kanan bawah,
    balon sapaan sekali per sesi browser, panel tautan cepat sesuai halaman yang sedang dibuka.
--}}
@php
    $tips = [
        'home' => 'Mau mulai dari mana? Lihat unit praktik, cek jadwal lab, atau langsung masuk kalau sudah punya akun.',
        'public.units' => 'Ada enam unit praktik. Pilih satu untuk melihat apa saja yang bisa dipraktikkan di sana.',
        'public.unit' => 'Di bawah ada kegiatan di unit ini dan daftar yang bisa dipraktikkan. Unit lain ada di samping, ya.',
        'public.schedule' => 'Ini jadwal pemakaian lab. Pakai tombol panah untuk pindah minggu.',
        'public.gallery' => 'Klik foto atau video untuk melihat lebih besar. Saring per unit pakai tombol di atas.',
        'public.rules' => 'Baca tata tertib sebelum praktik, ya. Ingat: semua pasien di aplikasi praktik itu fiktif.',
    ];
    $current = collect(array_keys($tips))->first(fn ($name) => request()->routeIs($name)) ?? 'home';
    $links = collect([
        ['route' => 'home', 'label' => 'Beranda', 'icon' => 'home'],
        ['route' => 'public.units', 'label' => 'Unit praktik', 'icon' => 'squares-2x2'],
        ['route' => 'public.schedule', 'label' => 'Jadwal lab', 'icon' => 'calendar-days'],
        ['route' => 'public.gallery', 'label' => 'Galeri kegiatan', 'icon' => 'photo'],
        ['route' => 'public.rules', 'label' => 'Tata tertib', 'icon' => 'clipboard-document-check'],
    ])->reject(fn ($link) => request()->routeIs($link['route']));
@endphp

<div x-data="rekaGuide" class="fixed right-4 bottom-4 z-40 flex flex-col items-end gap-3 print:hidden sm:right-6 sm:bottom-6"
     @keydown.escape.window="open = false" @click.outside="open = false">
    {{-- Panel pemandu --}}
    <div x-show="open" x-cloak x-ref="panel"
         x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-2 scale-95 opacity-0"
         x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="translate-y-2 scale-95 opacity-0"
         class="w-[min(20rem,calc(100vw-2rem))] origin-bottom-right overflow-hidden rounded-3xl border border-line bg-white shadow-card-hover"
         role="dialog" aria-label="Pemandu REKA">
        <div class="relative overflow-hidden bg-linear-to-br from-primary-900 to-primary px-5 pt-5 pb-4 text-white">
            <img src="{{ asset('images/reka/reka-kecil.webp') }}" alt="" class="pointer-events-none absolute -right-2 -bottom-3 h-28 w-auto" width="99" height="112" loading="lazy">
            <p class="text-xs font-bold tracking-wide text-primary-200">PEMANDU SILAKES</p>
            <p class="mt-0.5 font-display text-lg font-extrabold">Hai, aku REKA!</p>
            <p class="mt-1 max-w-[12.5rem] text-xs leading-relaxed text-primary-100">Maskot Adminkes yang siap menemanimu keliling lab.</p>
        </div>
        <div class="px-5 py-4">
            <p class="text-sm leading-relaxed text-ink-2">{{ $tips[$current] }}</p>
            <ul class="mt-3 grid gap-1">
                @foreach ($links as $link)
                    <li>
                        <a href="{{ route($link['route']) }}" wire:navigate
                           class="group flex min-h-10 items-center gap-3 rounded-xl px-2 text-sm font-semibold text-ink hover:bg-primary-50 hover:text-primary-700">
                            <span class="grid size-8 place-items-center rounded-lg bg-surface text-primary group-hover:bg-white"><flux:icon :name="$link['icon']" variant="micro" /></span>
                            {{ $link['label'] }}
                            <flux:icon.arrow-right variant="micro" class="ml-auto text-muted transition group-hover:translate-x-0.5 group-hover:text-primary" />
                        </a>
                    </li>
                @endforeach
            </ul>
            @auth
                <a href="{{ route('dashboard') }}" class="mt-3 flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-semibold text-white hover:bg-primary-700" wire:navigate>
                    Ke beranda akunku <flux:icon.arrow-right variant="micro" />
                </a>
            @else
                <a href="{{ route('login') }}" class="mt-3 flex min-h-10 items-center justify-center gap-2 rounded-xl bg-primary px-4 text-sm font-semibold text-white hover:bg-primary-700">
                    <flux:icon.arrow-right-end-on-rectangle variant="micro" /> Masuk ke SILAKES
                </a>
            @endauth
        </div>
    </div>

    <div class="flex items-end gap-3">
        {{-- Balon sapaan (sekali per sesi) --}}
        <div x-show="teaser && !open" x-cloak
             x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-x-2 opacity-0"
             x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0"
             class="mb-3 hidden sm:block">
            <x-reka.bubble tail="right" class="max-w-56 pr-8" style="--tail-y: 18px">
                <button type="button" class="absolute top-1.5 right-1.5 grid size-7 place-items-center rounded-full text-muted hover:bg-surface hover:text-ink" @click="dismissTeaser()" aria-label="Tutup sapaan REKA">
                    <flux:icon.x-mark variant="micro" />
                </button>
                <span class="font-bold text-ink">Hai, aku REKA!</span> Butuh petunjuk? Klik aku, ya.
            </x-reka.bubble>
        </div>

        {{-- Tombol wajah REKA --}}
        <button type="button" @click="toggle()" :aria-expanded="open"
                class="group relative grid size-14 shrink-0 place-items-center rounded-full bg-white shadow-card-hover ring-4 ring-white transition hover:-translate-y-0.5 sm:size-16 hover:ring-primary-200 focus-visible:ring-primary-300"
                aria-label="Buka pemandu REKA">
            <span class="absolute inset-0 animate-ping rounded-full bg-primary-300/40 motion-reduce:hidden" x-show="teaser && !open" x-cloak aria-hidden="true"></span>
            <img src="{{ asset('images/reka/reka-wajah.webp') }}" alt="" class="relative size-14 rounded-full bg-primary-50 object-cover sm:size-16" width="64" height="64">
            <span class="absolute -bottom-1.5 left-1/2 -translate-x-1/2 rounded-full bg-primary px-2 py-0.5 text-[10px] font-bold tracking-wide text-white shadow">REKA</span>
        </button>
    </div>
</div>
