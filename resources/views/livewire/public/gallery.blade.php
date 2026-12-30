<div>
    @include('livewire.public._page-hero', [
        'eyebrow' => 'GALERI KEGIATAN',
        'title' => 'Suasana praktikum di laboratorium',
        'lead' => 'Foto dan video kegiatan mahasiswa Administrasi Kesehatan: praktik pelayanan, rekam medis, pengolahan data, kunjungan Puskesmas, dan kegiatan bersama masyarakat.',
        'image' => 'hero-foto',
        'imageAlt' => 'Mahasiswa berdiskusi dalam kelompok',
    ])

    <section class="mx-auto max-w-6xl px-5 pt-8 pb-20">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Saring galeri per unit">
            @foreach ($chips as $chip)
                <button type="button" wire:click="$set('unit', '{{ $chip['value'] }}')" title="{{ $chip['title'] ?? $chip['label'] }}"
                    @class([
                        'inline-flex h-10 items-center gap-2 rounded-full px-4 text-sm font-semibold ring-1 transition duration-150',
                        'bg-primary text-white shadow-md shadow-primary/30 ring-primary' => $active === $chip['value'],
                        'bg-white text-ink-2 ring-line hover:bg-surface hover:text-ink' => $active !== $chip['value'],
                    ])
                    aria-pressed="{{ $active === $chip['value'] ? 'true' : 'false' }}">
                    {{ $chip['label'] }}
                    <span @class(['rounded-full px-1.5 text-[11px] tabular-nums', 'bg-white/20' => $active === $chip['value'], 'bg-surface text-muted' => $active !== $chip['value']])>{{ $chip['count'] }}</span>
                </button>
            @endforeach
        </div>

        @if ($activeUnit)
            <p class="mt-4 text-sm text-ink-2">Kegiatan unit <strong class="text-ink">{{ $activeUnit->code }} {{ $activeUnit->name }}</strong> · <a href="{{ route('public.unit', strtolower($activeUnit->code)) }}" class="font-semibold text-primary hover:text-primary-700" wire:navigate>Lihat halaman unit</a></p>
        @endif

        @if ($items->isEmpty())
            <div class="card mt-8"><x-ui.empty-state image="kosong-data" title="Belum ada foto di bagian ini" description="Foto kegiatan akan tampil setelah ditambahkan Kepala Lab." /></div>
        @else
            <div wire:key="gallery-{{ $active }}" x-data="silakesGallery(@js($items->map->toLightbox()->values()))" class="mt-8 columns-2 gap-4 md:columns-3 lg:columns-4" wire:loading.class="opacity-60">
                @foreach ($items as $i => $item)
                    <div class="mb-4 break-inside-avoid" wire:key="g-{{ $item->id }}">
                        @include('livewire.public._gallery-tile', ['item' => $item, 'index' => $i, 'fit' => 'natural'])
                    </div>
                @endforeach
                @include('livewire.public._gallery-lightbox')
            </div>
        @endif
    </section>
</div>
