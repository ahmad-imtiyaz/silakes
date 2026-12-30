{{-- Modal rencana audit (baru / ubah). --}}
<flux:modal name="audit-plan" class="w-full max-w-2xl">
    <form wire:submit="savePlan" class="space-y-4">
        <div>
            <flux:heading size="lg">Rencana audit mutu internal</flux:heading>
            <flux:text class="mt-1">Tulis satu kriteria atau satu sampel per baris. Sampel yang memuat nomor kunjungan <span class="font-mono">KJ-…</span> otomatis ditautkan ke kunjungan di ruang ini.</flux:text>
        </div>
        <div class="grid gap-3 sm:grid-cols-[1fr_14rem]">
            <flux:input wire:model="plan.title" label="Judul audit" placeholder="mis. Audit kelengkapan ringkasan pemeriksaan rawat jalan" />
            <flux:input type="date" wire:model="plan.scheduled_on" label="Jadwal" />
        </div>
        <flux:select wire:model="plan.unit_id" label="Unit yang diaudit">
            <flux:select.option value="">Pilih unit</flux:select.option>
            @foreach ($units as $u)
                <flux:select.option value="{{ $u->id }}">{{ $u->name }}</flux:select.option>
            @endforeach
        </flux:select>
        <flux:textarea wire:model="plan.scope" label="Ruang lingkup" rows="2" />
        <div class="grid gap-3 md:grid-cols-2">
            <flux:textarea wire:model="plan.criteria" label="Daftar periksa (kriteria)" rows="6" placeholder="Identitas pasien lengkap di setiap lembar&#10;Ringkasan pemeriksaan ditandatangani" />
            <flux:textarea wire:model="plan.samples" label="Sampel" rows="6" placeholder="Berkas KJ-…&#10;Berkas KJ-…" />
        </div>
        <flux:input wire:model="plan.sample_note" label="Cara memilih sampel (opsional)" placeholder="mis. 5 kunjungan rawat jalan selesai, diambil acak dari Data Sumber" />
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Simpan rencana</flux:button>
        </div>
    </form>
</flux:modal>
