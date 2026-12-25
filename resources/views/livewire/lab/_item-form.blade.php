{{-- Formulir tambah/ubah alat (trait InventoryForm). Kolom mengikuti Lampiran 2 Panduan. --}}
<flux:modal name="item-form" class="w-full max-w-2xl">
    <form wire:submit="saveItem" class="space-y-4">
        <div>
            <flux:heading size="lg">{{ $formItemId ? 'Ubah data alat' : 'Tambah alat' }}</flux:heading>
            <flux:text class="mt-1">Kolom mengikuti formulir inventaris Lampiran 2 Panduan Standar Minimal Lab.</flux:text>
        </div>
        <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_160px]">
            <flux:input wire:model="itemName" label="Nama alat" placeholder="mis. Komputer" required maxlength="150" />
            <flux:input wire:model="itemCode" label="Kode (opsional)" placeholder="otomatis" maxlength="20" description="Kosongkan agar dibuat otomatis, mis. U03-011." />
        </div>
        <flux:textarea wire:model="itemSpecification" label="Spesifikasi / fungsi" rows="2" placeholder="mis. Core i5, RAM 8 GB · input data simulasi" />
        <div class="grid gap-4 sm:grid-cols-3">
            <flux:input wire:model="itemBrand" label="Merek (opsional)" maxlength="100" />
            <flux:input type="number" wire:model="itemQuantity" label="Jumlah" min="1" max="9999" required />
            <flux:select wire:model="itemCondition" label="Kondisi">
                @foreach ($conditions as $option)
                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <flux:select wire:model="itemUnitId" label="Unit praktik" placeholder="Tanpa unit">
                <flux:select.option value="">Tanpa unit</flux:select.option>
                @foreach ($units as $unit)
                    <flux:select.option value="{{ $unit->id }}">{{ $unit->code }} · {{ \Illuminate\Support\Str::limit($unit->name, 28) }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model="itemRoomId" label="Lokasi (ruang)" placeholder="Belum ditentukan">
                <flux:select.option value="">Belum ditentukan</flux:select.option>
                @foreach ($rooms as $room)
                    <flux:select.option value="{{ $room->id }}">{{ $room->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model="itemPicId" label="Penanggung jawab" placeholder="Belum ditentukan">
                <flux:select.option value="">Belum ditentukan</flux:select.option>
                @foreach ($pics as $pic)
                    <flux:select.option value="{{ $pic->id }}">{{ $pic->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <flux:input type="date" wire:model="itemAcquiredOn" label="Tanggal perolehan (opsional)" :max="now()->toDateString()" />
            <flux:input wire:model="itemFundingSource" label="Sumber dana (opsional)" placeholder="mis. Hibah Prodi 2026" maxlength="150" />
        </div>
        <flux:checkbox wire:model="itemLoanable" label="Boleh dipinjam (tampil di menu Pinjam Alat)" description="Matikan untuk perabot, bahan habis pakai, atau alat yang tidak boleh keluar lab." />
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Simpan</flux:button>
        </div>
    </form>
</flux:modal>
