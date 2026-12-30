<div>
    <x-ui.page-header title="Pengaturan Tampilan" description="Ganti ilustrasi bawaan dengan gambar atau foto pilihan Prodi. Perubahan langsung dipakai di semua halaman, tanpa mengubah kode." />

    <div class="mb-6 grid gap-4 lg:grid-cols-[1fr_340px]">
        <div class="relative overflow-hidden rounded-2xl bg-linear-to-br from-primary-900 to-primary p-6 text-white">
            <div class="pointer-events-none absolute -top-10 -right-10 size-40 rounded-full bg-white/10" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 right-24 size-32 rounded-full bg-primary-500/30" aria-hidden="true"></div>
            <h2 class="relative font-display text-lg font-extrabold">Cara mengganti gambar</h2>
            <ol class="relative mt-3 grid gap-2 text-sm text-primary-100 sm:grid-cols-3">
                <li class="rounded-xl bg-white/10 p-3"><strong class="block text-white">1. Pilih slot</strong> Klik <em>Ganti</em> pada gambar yang ingin diubah.</li>
                <li class="rounded-xl bg-white/10 p-3"><strong class="block text-white">2. Unggah berkas</strong> JPG, PNG, atau WebP, maks. 5 MB. Diperkecil otomatis ke lebar 1600px.</li>
                <li class="rounded-xl bg-white/10 p-3"><strong class="block text-white">3. Tulis keterangan</strong> Teks singkat untuk pembaca layar, mis. "Meja loket di lab".</li>
            </ol>
        </div>
        <div class="card p-5 text-sm">
            <h2 class="flex items-center gap-2 font-bold text-ink"><flux:icon.shield-exclamation variant="mini" class="text-warning" /> Sebelum mengunggah</h2>
            <ul class="mt-3 space-y-2 text-ink-2">
                <li>• Pakai foto milik sendiri atau berlisensi jelas.</li>
                <li>• Jangan menampilkan wajah orang tanpa izin, data pribadi, atau layar berisi data.</li>
                <li>• Logo Prodi &amp; Fakultas sudah disetujui; logo BPJS, Kemenkes, dan SATUSEHAT tetap jangan dipakai.</li>
                <li>• Foto kegiatan lain dikelola di menu <a href="{{ route('admin.gallery') }}" class="font-semibold text-primary hover:underline" wire:navigate>Galeri</a>.</li>
            </ul>
        </div>
    </div>

    <div class="space-y-8">
        @foreach ($groups as $group => $slots)
            <section>
                <h2 class="mb-3 text-sm font-bold tracking-wide text-muted uppercase">{{ $group }}</h2>
                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach ($slots as $meta)
                        @php
                            $upload = $uploads->get($meta['slot']);
                            $url = $this->imageUrl($meta['slot']);
                        @endphp
                        <div wire:key="slot-{{ $meta['slot'] }}" class="card flex flex-col overflow-hidden">
                            <div class="relative grid aspect-[16/10] place-items-center overflow-hidden bg-surface">
                                @if ($url)
                                    <img src="{{ $url }}" alt="{{ $upload?->alt_text ?? 'Pratinjau '.$meta['label'] }}" loading="lazy" @class(['size-full', 'object-cover' => $upload && $meta['photo'], 'object-contain p-3' => ! ($upload && $meta['photo'])]) width="320" height="200">
                                @else
                                    <div class="flex size-full flex-col items-center justify-center gap-2 bg-linear-to-br from-primary-900 to-primary px-4 text-center text-xs text-primary-100">
                                        <flux:icon.photo class="text-primary-200" />
                                        Belum ada foto, memakai gradasi ungu polos
                                    </div>
                                @endif
                                <span class="absolute top-2 left-2">
                                    @if ($upload)
                                        <x-ui.chip tone="success" dot class="bg-white/95">Unggahan</x-ui.chip>
                                    @else
                                        <x-ui.chip class="bg-white/95">Bawaan</x-ui.chip>
                                    @endif
                                </span>
                            </div>
                            <div class="flex flex-1 flex-col p-4">
                                <h3 class="font-bold text-ink">{{ $meta['label'] }}</h3>
                                <p class="mt-1 flex-1 text-xs text-ink-2">{{ $meta['used'] }}</p>
                                <p class="mt-2 text-[11px] text-muted">Saran ukuran: {{ $meta['size'] }}</p>
                                @if ($upload)
                                    <p class="mt-1 text-[11px] text-muted">Diganti {{ $upload->updated_at?->translatedFormat('d M Y H:i') }}{{ $upload->updatedBy ? ' oleh '.$upload->updatedBy->name : '' }}</p>
                                @endif
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <flux:button size="sm" variant="primary" icon="arrow-up-tray" wire:click="edit('{{ $meta['slot'] }}')">{{ $upload ? 'Ganti' : 'Unggah' }}</flux:button>
                                    @if ($upload)
                                        <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="restore('{{ $meta['slot'] }}')" wire:confirm="Kembalikan &quot;{{ $meta['label'] }}&quot; ke gambar bawaan? Berkas unggahan akan dihapus.">Bawaan</flux:button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>

    <flux:modal name="image-form" class="w-full max-w-lg">
        @if ($current)
            <form wire:submit="save" class="space-y-4">
                <div>
                    <flux:heading size="lg">{{ $currentUpload ? 'Ganti' : 'Unggah' }} gambar: {{ $current['label'] }}</flux:heading>
                    <flux:text class="mt-1">{{ $current['used'] }}. Saran ukuran {{ $current['size'] }}.</flux:text>
                </div>

                @php($preview = $this->previewUrl())
                <div class="grid aspect-[16/10] place-items-center overflow-hidden rounded-xl bg-surface ring-1 ring-line">
                    @if ($preview)
                        <img src="{{ $preview }}" alt="Pratinjau berkas yang dipilih" class="size-full object-contain">
                    @elseif ($this->imageUrl($current['slot']))
                        <img src="{{ $this->imageUrl($current['slot']) }}" alt="Gambar saat ini" class="size-full object-contain p-3">
                    @else
                        <span class="text-sm text-muted">Belum ada gambar</span>
                    @endif
                </div>

                <div>
                    <label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border-2 border-dashed border-primary-200 bg-primary-50/50 px-4 py-3 text-sm font-semibold text-primary-700 hover:bg-primary-50">
                        <flux:icon.arrow-up-tray variant="micro" />
                        <span wire:loading.remove wire:target="file">{{ $file ? 'Pilih berkas lain' : 'Pilih berkas gambar' }}</span>
                        <span wire:loading wire:target="file">Mengunggah…</span>
                        <input type="file" wire:model="file" accept="image/jpeg,image/png,image/webp" class="sr-only">
                    </label>
                    <p class="mt-1 text-xs text-muted">JPG, PNG, atau WebP, maks. 5 MB.{{ $current['photo'] ? '' : ' Latar transparan PNG tetap dipertahankan.' }}{{ $currentUpload ? ' Kosongkan bila hanya ingin mengubah keterangan.' : '' }}</p>
                    <flux:error name="file" />
                </div>

                <flux:input wire:model="altText" label="Keterangan gambar (teks alternatif)" placeholder="mis. Meja loket pendaftaran di ruang praktik" maxlength="150" required />

                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="file,save">Simpan</flux:button>
                </div>
            </form>
        @endif
    </flux:modal>
</div>
