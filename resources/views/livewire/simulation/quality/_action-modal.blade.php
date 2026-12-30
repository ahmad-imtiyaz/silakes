{{-- Modal "Buat tindak lanjut" U-04 (trait CreatesQualityActions). --}}
<flux:modal name="quality-action-form" class="w-full max-w-lg">
    <form wire:submit="saveAction" class="space-y-4">
        <div>
            <flux:heading size="lg">Buat tindak lanjut perbaikan</flux:heading>
            <flux:text class="mt-1">Sumber: {{ $actionSource?->label() ?? '–' }}. Tetapkan penanggung jawab dan tenggat; bukti pelaksanaan dicatat Kepala Unit, lalu efektivitasnya dinilai sebelum ditutup.</flux:text>
        </div>
        <flux:radio.group wire:model="aKind" label="Jenis tindakan" variant="segmented">
            @foreach ($actionKinds as $kind)
                <flux:radio value="{{ $kind->value }}" label="{{ $kind->label() }}" />
            @endforeach
        </flux:radio.group>
        <flux:input wire:model="aTitle" label="Uraian tindakan" placeholder="mis. Label berkas memuat nama, No. RM, dan tanggal lahir" />
        <flux:textarea wire:model="aDescription" label="Rincian (opsional)" rows="2" />
        <div class="grid gap-3 sm:grid-cols-2">
            <flux:select wire:model="aUnit" label="Unit pelaksana">
                <flux:select.option value="">Pilih unit</flux:select.option>
                @foreach ($actionUnits as $u)
                    <flux:select.option value="{{ $u->id }}">{{ $u->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model="aPic" label="Penanggung jawab">
                <flux:select.option value="">Pilih pegawai</flux:select.option>
                @foreach ($actionEmployees as $e)
                    <flux:select.option value="{{ $e->id }}">{{ $e->name }}{{ $e->position ? ' · '.$e->position : '' }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <flux:input type="date" wire:model="aDue" label="Tenggat" min="{{ today()->toDateString() }}" />
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
            <flux:button type="submit" variant="primary">Simpan tindak lanjut</flux:button>
        </div>
    </form>
</flux:modal>
