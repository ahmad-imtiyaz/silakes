{{-- Kepala halaman publik: gradasi ungu lembut + ornamen. Variabel: $eyebrow, $title, $lead, $image (slot, opsional), $imageAlt
     Efek (resources/js/motion.js): isi masuk berurutan, ornamen bergeser lebih lambat dari halaman, isi memudar saat
     ditinggalkan (layar lebar), gambar miring mengikuti kursor. wire:ignore.self menjaga posisi yang diatur skrip saat
     komponen Livewire (mis. Jadwal Lab) memperbarui isinya. --}}
<section class="relative isolate overflow-hidden bg-linear-to-br from-primary-900 via-primary-800 to-primary text-white">
    <svg data-parallax="0.12" wire:ignore.self class="pointer-events-none absolute inset-0 -z-10 size-full opacity-[.12]" aria-hidden="true">
        <defs><pattern id="titik-kecil" width="22" height="22" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.4" fill="#fff"/></pattern></defs>
        <rect width="100%" height="100%" fill="url(#titik-kecil)"/>
    </svg>
    <div data-parallax="0.3" wire:ignore.self class="pointer-events-none absolute -top-24 -right-16 -z-10 size-80 rounded-full bg-primary-500/30 blur-2xl" aria-hidden="true"></div>
    <div data-parallax="-0.08" wire:ignore.self class="pointer-events-none absolute -bottom-20 left-1/3 -z-10 size-56 rounded-full bg-primary-300/20 blur-2xl" aria-hidden="true"></div>
    <div data-scroll-out="0.22" wire:ignore.self class="mx-auto flex max-w-6xl items-center justify-between gap-8 px-5 pt-12 pb-20">
        <div class="max-w-2xl">
            @isset($back)
                <a href="{{ $back[0] }}" class="hero-in mb-4 inline-flex items-center gap-1 text-sm font-semibold text-primary-100 hover:text-white" wire:navigate><flux:icon.arrow-left variant="micro" /> {{ $back[1] }}</a>
            @endisset
            <p class="hero-in text-xs font-bold tracking-wider text-primary-200" style="--d: 60ms">{{ $eyebrow }}</p>
            <h1 class="hero-in mt-2 font-display text-3xl font-extrabold leading-tight sm:text-4xl" style="--d: 140ms">{{ $title }}</h1>
            @if (! empty($lead))
                <p class="hero-in mt-3 text-primary-100" style="--d: 240ms">{{ $lead }}</p>
            @endif
        </div>
        @if (! empty($image))
            <div class="hero-in hidden shrink-0 md:block" style="--d: 200ms">
                <div data-tilt="7" wire:ignore.self class="relative overflow-hidden rounded-3xl bg-white/95 p-2 shadow-2xl shadow-primary-900/40 ring-1 ring-white/30">
                    <span class="tilt-glare pointer-events-none absolute inset-0 z-10 rounded-3xl" aria-hidden="true"></span>
                    <x-ui.image :name="$image" :alt="$imageAlt ?? ''" eager class="h-[180px] w-72 rounded-2xl object-cover" width="288" height="180" />
                </div>
            </div>
        @endif
    </div>
    <svg class="pointer-events-none absolute -bottom-px left-0 w-full text-white" viewBox="0 0 1440 40" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0 26c240-22 480-30 720-14s480 24 720 2v26H0z" fill="currentColor"/>
    </svg>
</section>
