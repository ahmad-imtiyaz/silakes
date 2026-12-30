<div>
    <x-ui.page-header title="Galeri Kegiatan" description="Foto dan video kegiatan lab yang tampil di beranda, halaman Galeri, dan halaman setiap unit. Bintang = tampil di beranda.">
        <x-slot:actions>
            <flux:button variant="primary" icon="photo" wire:click="create('photo')">Tambah foto</flux:button>
            <flux:button icon="film" wire:click="create('video')">Tambah video</flux:button>
            <flux:button variant="ghost" icon="arrow-top-right-on-square" :href="route('public.gallery')" target="_blank">Lihat galeri</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-ui.stat label="Isi galeri" :value="$stats['total']" icon="photo" />
        <x-ui.stat label="Tampil" :value="$stats['published']" icon="eye" tone="success" />
        <x-ui.stat label="Di beranda" :value="$stats['featured']" icon="star" tone="warning" />
        <x-ui.stat label="Video" :value="$stats['videos']" icon="film" tone="sky" />
    </div>

    <div class="mb-4 flex flex-wrap gap-2" role="group" aria-label="Saring per unit">
        @foreach (['' => 'Semua', 'umum' => 'Kegiatan umum'] + $units->mapWithKeys(fn ($unit) => [(string) $unit->id => $unit->code])->all() as $value => $label)
            <button type="button" wire:click="$set('unitFilter', '{{ $value }}')" @class([
                'h-9 rounded-full px-4 text-sm font-semibold ring-1 transition',
                'bg-primary text-white ring-primary' => $unitFilter === (string) $value,
                'bg-white text-ink-2 ring-line hover:bg-surface' => $unitFilter !== (string) $value,
            ])>{{ $label }}</button>
        @endforeach
    </div>

    @if ($items->isEmpty())
        <div class="card"><x-ui.empty-state image="kosong-data" title="Belum ada foto di bagian ini" description="Tambahkan foto atau video kegiatan, lalu pilih unitnya." /></div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" wire:loading.class="opacity-60">
            @foreach ($items as $item)
                <div wire:key="gallery-{{ $item->id }}" @class(['card flex flex-col overflow-hidden', 'opacity-60' => ! $item->is_published])>
                    <div class="relative aspect-[4/3] overflow-hidden bg-surface">
                        <img src="{{ $item->thumbUrl() }}" alt="{{ $item->title }}" loading="lazy" class="size-full object-cover" width="320" height="240">
                        @if ($item->isVideo())
                            <span class="absolute inset-0 grid place-items-center" aria-hidden="true"><span class="grid size-12 place-items-center rounded-full bg-primary-900/70 text-white"><flux:icon.play variant="solid" /></span></span>
                        @endif
                        <span class="absolute top-2 left-2 flex gap-1">
                            <x-ui.chip :tone="$item->kind->color()" class="bg-white/95">{{ $item->kind->label() }}</x-ui.chip>
                            @unless ($item->is_published)<x-ui.chip class="bg-white/95">Disembunyikan</x-ui.chip>@endunless
                        </span>
                        <button type="button" wire:click="toggle({{ $item->id }}, 'is_featured')"
                            class="absolute top-2 right-2 grid size-9 place-items-center rounded-full bg-white/95 shadow transition hover:scale-110 {{ $item->is_featured ? 'text-warning' : 'text-muted' }}"
                            title="{{ $item->is_featured ? 'Tampil di beranda, klik untuk melepas' : 'Tampilkan di beranda' }}" aria-label="{{ $item->is_featured ? 'Lepas dari beranda' : 'Tampilkan di beranda' }}" aria-pressed="{{ $item->is_featured ? 'true' : 'false' }}">
                            <flux:icon.star :variant="$item->is_featured ? 'solid' : 'outline'" class="size-5" />
                        </button>
                    </div>
                    <div class="flex flex-1 flex-col p-4">
                        <p class="flex-1 text-sm font-semibold text-ink">{{ $item->title }}</p>
                        <p class="mt-1 text-xs text-muted">{{ $item->unit ? $item->unit->code.' '.$item->unit->name : 'Kegiatan umum' }} · urutan {{ $item->position }}{{ $item->source === \App\Models\GalleryItem::BUNDLED ? ' · bawaan' : '' }}</p>
                        <div class="mt-3 flex flex-wrap gap-1">
                            <flux:button size="sm" variant="primary" icon="pencil-square" wire:click="edit({{ $item->id }})">Ubah</flux:button>
                            <flux:button size="sm" variant="ghost" :icon="$item->is_published ? 'eye-slash' : 'eye'" wire:click="toggle({{ $item->id }}, 'is_published')">{{ $item->is_published ? 'Sembunyikan' : 'Tampilkan' }}</flux:button>
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete({{ $item->id }})" wire:confirm="Hapus &quot;{{ $item->title }}&quot; dari galeri?">Hapus</flux:button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <flux:modal name="gallery-form" class="w-full max-w-lg">
        <form wire:submit="save" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ $editingId ? 'Ubah' : 'Tambah' }} {{ $kind === 'video' ? 'video' : 'foto' }} kegiatan</flux:heading>
                <flux:text class="mt-1">{{ $kind === 'video' ? 'Video MP4 pendek (maks. 20 MB) diputar berulang tanpa suara. Sampul dipakai sebelum video diputar.' : 'Foto diperkecil otomatis ke sisi terpanjang 1400px dan dibuat versi kecil untuk kisi galeri.' }}</flux:text>
            </div>

            @php($preview = $this->previewUrl())
            @if ($preview || ($editing && ! $editing->isVideo()))
                <div class="grid aspect-[4/3] place-items-center overflow-hidden rounded-xl bg-surface ring-1 ring-line">
                    <img src="{{ $preview ?? $editing->thumbUrl() }}" alt="Pratinjau" class="size-full object-contain">
                </div>
            @endif

            <div>
                <label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-primary-200 bg-primary-50/50 px-4 py-3 text-sm font-semibold text-primary-700 hover:bg-primary-50">
                    <flux:icon.arrow-up-tray variant="micro" />
                    <span wire:loading.remove wire:target="file">{{ $file ? 'Pilih berkas lain' : ($kind === 'video' ? 'Pilih video MP4' : 'Pilih foto') }}</span>
                    <span wire:loading wire:target="file">Mengunggah…</span>
                    <input type="file" wire:model="file" accept="{{ $kind === 'video' ? 'video/mp4' : 'image/jpeg,image/png,image/webp' }}" class="sr-only">
                </label>
                @if ($file)<p class="mt-1 text-xs text-success-text">Berkas dipilih: {{ $file->getClientOriginalName() }}</p>@endif
                <p class="mt-1 text-xs text-muted">{{ $kind === 'video' ? 'MP4, maks. 20 MB.' : 'JPG, PNG, atau WebP, maks. 8 MB.' }}{{ $editingId ? ' Kosongkan bila tidak mengganti berkas.' : '' }}</p>
                <flux:error name="file" />
            </div>

            @if ($kind === 'video')
                <div>
                    <label class="flex min-h-10 cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-line px-4 py-2 text-sm font-semibold text-ink-2 hover:bg-surface">
                        <flux:icon.photo variant="micro" /> {{ $poster ? 'Sampul dipilih: '.$poster->getClientOriginalName() : 'Pilih gambar sampul (opsional)' }}
                        <input type="file" wire:model="poster" accept="image/jpeg,image/png,image/webp" class="sr-only">
                    </label>
                    <flux:error name="poster" />
                </div>
            @endif

            <flux:input wire:model="title" label="Judul kegiatan" placeholder="mis. Praktik pendaftaran pasien di meja loket" maxlength="150" required />

            <div class="grid gap-4 sm:grid-cols-2">
                <flux:select wire:model="unitId" label="Unit">
                    <flux:select.option value="">Kegiatan umum</flux:select.option>
                    @foreach ($units as $unit)
                        <flux:select.option value="{{ $unit->id }}">{{ $unit->code }} {{ $unit->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="position" type="number" min="0" label="Urutan" placeholder="Otomatis di akhir" />
            </div>

            <div class="space-y-2">
                <flux:checkbox wire:model="isFeatured" label="Tampilkan di beranda" />
                <flux:checkbox wire:model="isPublished" label="Tampilkan di halaman publik" />
            </div>

            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="file,poster,save">Simpan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
