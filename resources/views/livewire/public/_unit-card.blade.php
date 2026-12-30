{{-- Kartu satu unit praktik: gambar slot unit-u0X (foto kegiatan bawaan atau unggahan Kepala Lab) dengan gradasi di bagian bawah. --}}
@php
    $catalog = \App\Support\UnitCatalog::for($unit->code);
    $slot = \App\Support\UnitCatalog::slot($unit->code);
@endphp
<a href="{{ route('public.unit', strtolower($unit->code)) }}" wire:navigate data-tilt="5"
    class="group card card-hover relative flex w-full flex-col overflow-hidden focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500">
    <span class="tilt-glare pointer-events-none absolute inset-0 z-10 rounded-2xl" aria-hidden="true"></span>
    <div class="relative aspect-[16/10] overflow-hidden bg-surface">
        <div data-parallax-inner>
            <x-ui.image :name="$slot" :alt="'Foto kegiatan unit '.$unit->code.' '.$unit->name" class="size-full object-cover transition duration-500 group-hover:scale-105 motion-reduce:transition-none motion-reduce:group-hover:scale-100" width="400" height="250" />
        </div>
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-linear-to-t from-primary-900/45 to-transparent" aria-hidden="true"></div>
        <span class="absolute bottom-3 left-3 rounded-lg bg-white/95 px-2.5 py-1 font-mono text-xs font-bold text-primary-800 shadow-sm">{{ $unit->code }}</span>
        <span class="absolute top-3 right-3"><x-ui.chip :tone="$catalog['tone']" dot class="bg-white/95">{{ $catalog['status'] }}</x-ui.chip></span>
    </div>
    <div class="flex flex-1 flex-col p-5">
        <h3 class="font-display text-base font-extrabold leading-snug text-primary-900">{{ $unit->name }}</h3>
        <p class="mt-2 line-clamp-2 flex-1 text-sm text-ink-2">{{ $unit->focus }}</p>
        <span class="mt-4 inline-flex items-center gap-1 text-sm font-semibold text-primary group-hover:text-primary-700">
            Lihat unit <flux:icon.arrow-right variant="micro" class="transition duration-300 group-hover:translate-x-1" />
        </span>
    </div>
</a>
