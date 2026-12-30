@props(['title', 'description' => null, 'image' => 'kosong-data'])

@php
    // REKA (maskot Adminkes) ikut mengintip di state kosong, kecuali di layar simulasi praktik yang tetap polos.
    $reka = ! request()->routeIs('sim.*');
@endphp

<div {{ $attributes->class('flex flex-col items-center justify-center px-6 py-10 text-center') }}>
    <div class="relative">
        <x-ui.image :name="$image" alt="" class="h-32 w-48 object-contain" width="192" height="128" />
        @if ($reka)
            <img src="{{ asset('images/reka/reka-wajah.webp') }}" alt="" class="absolute -right-4 -bottom-1 size-12 rounded-full bg-primary-50 shadow-card ring-4 ring-white" width="48" height="48" loading="lazy">
        @endif
    </div>
    <h3 class="mt-4 text-base font-bold text-ink">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-md text-sm text-muted">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
