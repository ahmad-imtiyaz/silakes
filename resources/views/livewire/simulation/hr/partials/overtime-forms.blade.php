{{-- Ajukan lembur (Pegawai) serta setujui/tolak (Kepala Unit). Modal hanya dirender untuk peran yang berhak. --}}
@if ($canRequestOvertime)
    <flux:modal name="overtime-form" class="w-full max-w-xl">
        <form wire:submit="submitOvertime" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Ajukan lembur</h2>
                <p class="text-sm text-muted">Pilih pegawai fiktif yang kamu wakili. Jam lembur harus di luar jam dinasnya sendiri, kelipatan 30 menit.</p>
            </div>
            <flux:select wire:model="otEmployee" label="Pegawai">
                <flux:select.option value="">— pilih pegawai —</flux:select.option>
                @foreach ($overtimeEmployees as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->employee_number }} · {{ $option->name }} ({{ $option->profession }})</flux:select.option>
                @endforeach
            </flux:select>
            <div class="grid gap-4 sm:grid-cols-3">
                <flux:input type="date" wire:model="otDate" label="Tanggal" />
                <flux:input type="time" wire:model="otStart" label="Jam mulai" />
                <flux:input type="time" wire:model="otEnd" label="Jam selesai" description="Boleh lewat tengah malam." />
            </div>
            <flux:textarea wire:model="otReason" label="Alasan" rows="2" placeholder="mis. Membantu pasien rujukan (fiktif)" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Ajukan</flux:button>
            </div>
        </form>
    </flux:modal>
@endif

@if ($canDecideOvertime)
    <flux:modal name="approve-overtime" class="w-full max-w-md">
        <form wire:submit="approveOvertime" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Setujui lembur</h2>
                @if ($decidingOvertime)
                    <p class="text-sm text-muted">{{ $decidingOvertime->overtime_number }} · {{ $decidingOvertime->employee?->name }} · {{ $decidingOvertime->work_date->translatedFormat('d M Y') }} {{ $decidingOvertime->timeRange() }}.</p>
                    <p class="mt-1 text-sm text-ink-2">Alasan: {{ $decidingOvertime->reason }}</p>
                    <p class="mt-2 rounded-xl bg-primary-50 px-4 py-2.5 text-sm text-primary-800">{{ angka($decidingOvertime->hours) }} jam × tarif {{ rupiah($decidingOvertime->employee?->overtime_rate ?? 0) }}/jam = <strong>{{ rupiah((float) $decidingOvertime->hours * (float) ($decidingOvertime->employee?->overtime_rate ?? 0)) }}</strong>. Tarif dibekukan saat disetujui.</p>
                @endif
            </div>
            <flux:input wire:model="otDecisionNote" label="Catatan (opsional)" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Setujui</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="reject-overtime" class="w-full max-w-md">
        <form wire:submit="rejectOvertime" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Tolak lembur</h2>
                @if ($decidingOvertime)
                    <p class="text-sm text-muted">{{ $decidingOvertime->overtime_number }} · {{ $decidingOvertime->employee?->name }} · {{ angka($decidingOvertime->hours) }} jam.</p>
                @endif
            </div>
            <flux:textarea wire:model="otDecisionNote" label="Alasan penolakan" rows="3" placeholder="mis. Pekerjaan bisa diselesaikan shift berikutnya" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Tolak</flux:button>
            </div>
        </form>
    </flux:modal>
@endif
