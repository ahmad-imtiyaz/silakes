{{-- Modal lembar FMEA (baru / ubah). --}}
<flux:modal name="fmea-sheet" class="w-full max-w-2xl">
    <form wire:submit="saveSheet" class="space-y-4">
        <div>
            <flux:heading size="lg">Lembar FMEA</flux:heading>
            <flux:text class="mt-1">FMEA dilakukan sebelum perubahan alur diterapkan. Tulis satu langkah proses per baris; mode kegagalan dicatat per langkah.</flux:text>
        </div>
        <flux:input wire:model="sheet.process" label="Proses yang dianalisis" />
        <flux:textarea wire:model="sheet.scope" label="Ruang lingkup" rows="2" />
        <flux:input wire:model="sheet.team" label="Tim FMEA" placeholder="Peran yang terlibat" />
        <div class="grid gap-3 md:grid-cols-[1fr_14rem]">
            <flux:textarea wire:model="sheet.steps" label="Langkah proses" rows="6" />
            <flux:input type="date" wire:model="sheet.change_effective_on" label="Perubahan mulai berlaku" min="{{ today()->toDateString() }}" />
        </div>
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Simpan lembar</flux:button>
        </div>
    </form>
</flux:modal>
