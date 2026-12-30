{{-- Modal pengukuran U-04 (trait ManagesMeasurements): isi manual + buka validasi. --}}
<flux:modal name="measurement-form" class="w-full max-w-lg">
    @if ($formIndicator && $formPeriod)
        <form wire:submit="saveMeasurement" class="space-y-4">
            <div>
                <flux:heading size="lg">Isi pengukuran {{ $formIndicator->code }}</flux:heading>
                <flux:text class="mt-1">{{ $formIndicator->name }} · {{ $formPeriod->label() }} · target {{ $formIndicator->targetText() }}</flux:text>
            </div>
            <div class="rounded-xl bg-surface p-3 text-xs text-ink-2">
                <div><span class="font-semibold">A (pembilang):</span> {{ $formIndicator->numerator_definition }}</div>
                <div class="mt-1"><span class="font-semibold">B (penyebut):</span> {{ $formIndicator->denominator_definition }}</div>
                <div class="mt-1"><span class="font-semibold">Rumus:</span> {{ $formIndicator->formula_text }}</div>
            </div>
            <flux:select wire:model="mUnit" label="Unit sumber data" description="Indikator lintas unit diisi per unit; rekap RS = jumlah A ÷ jumlah B yang sudah divalidasi.">
                @foreach ($formUnits as $u)
                    <flux:select.option value="{{ $u->id }}">{{ $u->name }}{{ $u->id === $formIndicator->sim_quality_unit_id ? ' (unit pengelola)' : '' }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="grid grid-cols-2 gap-3">
                <flux:input wire:model="mNumerator" label="A (pembilang)" inputmode="decimal" />
                <flux:input wire:model="mDenominator" label="B (penyebut)" inputmode="decimal" />
            </div>
            <flux:checkbox wire:model="mComplete" label="Data periode ini sudah lengkap" description="Bila penyebut 0 dan data sudah lengkap, status menjadi Tidak Berlaku (bukan 0%). Bila belum lengkap, statusnya Belum Ada Data dan belum bisa divalidasi." />
            <flux:textarea wire:model="mNote" label="Catatan (opsional)" rows="2" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan</flux:button>
            </div>
        </form>
    @endif
</flux:modal>

<flux:modal name="measurement-unvalidate" class="w-full max-w-md">
    <form wire:submit="unvalidateMeasurement" class="space-y-4">
        <div>
            <flux:heading size="lg">Buka validasi</flux:heading>
            <flux:text class="mt-1">Pengukuran kembali menjadi draf dan tidak dihitung di rekap RS sampai divalidasi lagi.</flux:text>
        </div>
        <flux:textarea wire:model="uReason" label="Alasan" rows="3" placeholder="mis. Penyebut perlu dicocokkan ulang dengan register unit." />
        <div class="flex justify-end gap-2">
            <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
            <flux:button type="submit" variant="danger">Buka validasi</flux:button>
        </div>
    </form>
</flux:modal>
