{{-- Satu tile galeri yang membuka lightbox. Variabel: $item (GalleryItem), $index (urutan di lightbox), $class,
     $fit ('cover' = mengisi kotak, 'natural' = tinggi mengikuti gambar untuk kisi masonry), $ambient (video diputar di tile). --}}
@php
    $fit ??= 'cover';
    $ambient ??= true;
    $size = $fit === 'natural' ? \App\Support\GalleryImageSize::of($item) : null;
@endphp
<button type="button" @click="open({{ $index }})"
    class="group relative block w-full overflow-hidden rounded-2xl bg-primary-100 text-left shadow-card ring-1 ring-line/60 transition duration-300 hover:-translate-y-1 hover:shadow-xl focus:outline-hidden focus-visible:ring-2 focus-visible:ring-primary-500 motion-reduce:hover:translate-y-0 {{ $class ?? '' }}"
    aria-label="Buka {{ $item->isVideo() ? 'video' : 'foto' }}: {{ $item->title }}">
    @if ($item->isVideo() && $ambient)
        <span x-data="ambientVideo" x-intersect:enter="enter()" x-intersect:leave="leave()" class="block size-full">
            <video src="{{ $item->url() }}" poster="{{ $item->posterUrl() }}" muted loop playsinline preload="none"
                class="{{ $fit === 'natural' ? 'h-auto w-full' : 'size-full' }} object-cover transition duration-700 group-hover:scale-105 motion-reduce:group-hover:scale-100" aria-hidden="true"></video>
            <span x-show="! playing" class="absolute inset-0 grid place-items-center" aria-hidden="true"><span class="grid size-14 place-items-center rounded-full bg-white/90 text-primary-800 shadow-lg"><flux:icon.play variant="solid" /></span></span>
        </span>
    @else
        <img src="{{ $item->thumbUrl() }}" alt="" loading="lazy" @if ($size) width="{{ $size[0] }}" height="{{ $size[1] }}" @endif
            class="{{ $fit === 'natural' ? 'h-auto w-full' : 'size-full' }} object-cover transition duration-700 group-hover:scale-105 motion-reduce:group-hover:scale-100">
        @if ($item->isVideo())
            <span class="absolute inset-0 grid place-items-center" aria-hidden="true"><span class="grid size-14 place-items-center rounded-full bg-white/90 text-primary-800 shadow-lg"><flux:icon.play variant="solid" /></span></span>
        @endif
    @endif
    <span class="pointer-events-none absolute inset-x-0 bottom-0 bg-linear-to-t from-primary-900/85 via-primary-900/40 to-transparent px-4 pt-10 pb-3 text-white" aria-hidden="true">
        @if ($item->unit)<span class="mb-1 inline-block rounded-md bg-white/90 px-1.5 py-0.5 font-mono text-[10px] font-bold text-primary-800">{{ $item->unit->code }}</span>@endif
        <span class="block text-sm leading-snug font-semibold">{{ $item->title }}</span>
    </span>
</button>
