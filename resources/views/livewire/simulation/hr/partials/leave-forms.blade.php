{{-- Ajukan cuti (Pegawai) serta setujui/tolak (Kepala Unit). Modal hanya dirender untuk peran yang berhak. --}}
@if ($canRequestLeave)
    <flux:modal name="leave-form" class="w-full max-w-xl">
        <form wire:submit="submitLeave" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Ajukan cuti</h2>
                <p class="text-sm text-muted">Pilih pegawai fiktif yang kamu wakili. Pengajuan diputuskan Kepala Unit.</p>
            </div>
            <flux:select wire:model.live="leaveEmployee" label="Pegawai">
                <flux:select.option value="">— pilih pegawai —</flux:select.option>
                @foreach ($leaveEmployees as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->employee_number }} · {{ $option->name }} ({{ $option->profession }})</flux:select.option>
                @endforeach
            </flux:select>
            <div class="grid gap-4 sm:grid-cols-3">
                <flux:select wire:model.live="leaveType" label="Jenis cuti">
                    @foreach ($leaveTypes as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input type="date" wire:model.live="leaveStart" label="Mulai" />
                <flux:input type="date" wire:model="leaveEnd" label="Selesai" />
            </div>
            @if ($leaveRemaining && $leaveType === 'annual')
                <p class="rounded-xl bg-primary-50 px-4 py-2.5 text-sm text-primary-800">Sisa cuti tahunan {{ $leaveRemaining['year'] }}: <strong>{{ $leaveRemaining['days'] }} dari {{ $leaveRemaining['quota'] }} hari</strong>.</p>
            @endif
            <flux:textarea wire:model="leaveReason" label="Alasan" rows="2" placeholder="mis. Acara keluarga (fiktif)" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Ajukan</flux:button>
            </div>
        </form>
    </flux:modal>
@endif

@if ($canDecideLeave)
    <flux:modal name="approve-leave" class="w-full max-w-lg">
        <form wire:submit="approveLeave" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Setujui cuti</h2>
                @if ($decidingLeave)
                    <p class="text-sm text-muted">{{ $decidingLeave->leave_number }} · {{ $decidingLeave->employee?->name }} · {{ $decidingLeave->leave_type->label() }} {{ $decidingLeave->start_date->translatedFormat('d M Y') }}@if (! $decidingLeave->start_date->isSameDay($decidingLeave->end_date)) – {{ $decidingLeave->end_date->translatedFormat('d M Y') }}@endif ({{ $decidingLeave->days }} hari).</p>
                    <p class="mt-1 text-sm text-ink-2">Alasan: {{ $decidingLeave->reason }}</p>
                    @if ($decidingLeaveRemaining !== null)
                        <p class="mt-1 text-sm text-ink-2">Sisa cuti tahunan sebelum pengajuan ini: <strong>{{ $decidingLeaveRemaining }} hari</strong>.</p>
                    @endif
                @endif
            </div>
            @if ($decidingLeaveShifts->isNotEmpty())
                <div class="rounded-xl border border-warning/50 bg-warning-bg px-4 py-3 text-sm text-warning-text">
                    <p class="font-semibold">{{ $decidingLeaveShifts->count() }} penugasan akan menjadi "perlu pengganti":</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($decidingLeaveShifts as $shift)
                            <li>{{ $shift->shift_date->translatedFormat('D, d M Y') }} · {{ $shift->serviceUnit?->name }} · shift {{ $shift->shiftType?->name }} {{ $shift->shiftType?->timeRange() }}</li>
                        @endforeach
                    </ul>
                </div>
            @elseif ($decidingLeave)
                <p class="text-sm text-muted">Tidak ada penugasan pegawai ini pada tanggal cuti.</p>
            @endif
            <flux:input wire:model="leaveDecisionNote" label="Catatan (opsional)" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Setujui</flux:button>
            </div>
        </form>
    </flux:modal>

    <flux:modal name="reject-leave" class="w-full max-w-md">
        <form wire:submit="rejectLeave" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Tolak cuti</h2>
                @if ($decidingLeave)
                    <p class="text-sm text-muted">{{ $decidingLeave->leave_number }} · {{ $decidingLeave->employee?->name }} ({{ $decidingLeave->days }} hari).</p>
                @endif
            </div>
            <flux:textarea wire:model="leaveDecisionNote" label="Alasan penolakan" rows="3" placeholder="mis. Bertepatan dengan kegiatan akreditasi (fiktif)" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Tolak</flux:button>
            </div>
        </form>
    </flux:modal>
@endif
