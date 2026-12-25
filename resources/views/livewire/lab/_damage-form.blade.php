{{-- Modal lapor kerusakan (trait DamageForm). Butuh variabel $damageItem. --}}
<flux:modal name="damage-form" class="w-full max-w-lg">
    <form wire:submit="submitDamage" class="space-y-4">
        <div>
            <flux:heading size="lg">Laporkan kerusakan</flux:heading>
            @if ($damageItem)
                <flux:text class="mt-1"><span class="font-mono font-semibold text-ink-2">{{ $damageItem->code }}</span> · {{ $damageItem->name }} ({{ $damageItem->quantity }} unit, {{ $damageItem->room?->name ?? 'lokasi belum ditentukan' }})</flux:text>
            @endif
        </div>

        <fieldset>
            <legend class="mb-2 text-sm font-medium text-ink">Tingkat kerusakan</legend>
            <div class="grid gap-2 sm:grid-cols-2">
                @foreach (\App\Enums\DamageSeverity::cases() as $severity)
                    <label @class(['flex cursor-pointer items-start gap-2 rounded-xl border p-3 text-sm transition duration-150', 'border-primary bg-primary-50' => $damageSeverity === $severity->value, 'border-line hover:bg-surface' => $damageSeverity !== $severity->value])>
                        <input type="radio" wire:model.live="damageSeverity" value="{{ $severity->value }}" class="mt-0.5 accent-primary">
                        <span><span class="block font-semibold text-ink">{{ $severity === \App\Enums\DamageSeverity::Minor ? 'Rusak ringan' : 'Rusak berat' }}</span><span class="text-xs text-muted">{{ $severity === \App\Enums\DamageSeverity::Minor ? 'Masih bisa dipakai, tapi ada gangguan' : 'Tidak bisa dipakai sama sekali' }}</span></span>
                    </label>
                @endforeach
            </div>
            <flux:error name="damageSeverity" />
        </fieldset>

        <div class="grid items-start gap-4 sm:grid-cols-[120px_minmax(0,1fr)]">
            <flux:input type="number" wire:model="damageQuantity" label="Jumlah rusak" min="1" :max="$damageItem?->quantity" required />
            <flux:textarea wire:model="damageDescription" label="Apa yang rusak?" rows="3" placeholder="mis. Komputer nomor 3 tidak menyala walau kabel sudah dicek." required />
        </div>

        <div>
            <flux:label>Foto (opsional)</flux:label>
            <div class="mt-2 flex items-center gap-3">
                @if ($damagePhoto && method_exists($damagePhoto, 'isPreviewable') && $damagePhoto->isPreviewable())
                    <img src="{{ $damagePhoto->temporaryUrl() }}" alt="Pratinjau foto kerusakan" class="size-16 rounded-lg border border-line object-cover" width="64" height="64">
                @else
                    <span class="grid size-16 place-items-center rounded-lg border border-dashed border-line bg-surface text-muted"><flux:icon.camera /></span>
                @endif
                <label class="inline-flex min-h-9 cursor-pointer items-center gap-2 rounded-lg border border-line bg-white px-3 text-sm font-semibold text-ink-2 hover:bg-surface">
                    <flux:icon.arrow-up-tray variant="micro" /> {{ $damagePhoto ? 'Ganti foto' : 'Pilih foto' }}
                    <input type="file" wire:model="damagePhoto" accept="image/jpeg,image/png,image/webp" class="sr-only">
                </label>
                <span wire:loading wire:target="damagePhoto" class="text-xs text-muted">Mengunggah…</span>
            </div>
            <p class="mt-1 text-xs text-muted">JPG/PNG/WEBP maks. 5 MB, otomatis diperkecil. Jangan memotret wajah orang atau data pribadi.</p>
            <flux:error name="damagePhoto" />
        </div>

        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary" icon="paper-airplane" wire:loading.attr="disabled" wire:target="damagePhoto, submitDamage">Kirim laporan</flux:button>
        </div>
    </form>
</flux:modal>
