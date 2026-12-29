<div>
    @php $T = \App\Enums\TransferStatus::class; @endphp
    <x-ui.page-header :title="'Mutasi '.$transfer->transfer_number" :back="route('sim.hr.changes', $workspace)" back-label="Kembali ke Mutasi & Akhir Masa Kerja"
        :description="$employee->name.' · '.$employee->employee_number.' · '.$employee->profession.' · '.$transfer->kind->label()">
        <x-slot:actions>
            @if (in_array($transfer->status, [$T::Established, $T::Applied], true))
                <flux:button icon="printer" :href="route('sim.hr.transfer.print', [$workspace, $transfer->id])" target="_blank">Cetak SK mutasi</flux:button>
            @endif
            @if ($canEdit)
                <flux:button variant="ghost" icon="trash" wire:click="delete" wire:confirm="Hapus draf mutasi ini?">Hapus draf</flux:button>
                <flux:button icon="check" wire:click="save">Simpan draf</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan mutasi ini ke Pimpinan? Selama diajukan, isinya tidak bisa diubah.">Ajukan ke Pimpinan</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openDecision('reject-transfer')">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openDecision('establish-transfer')">Tetapkan mutasi</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$transfer->status->color()" dot>{{ $transfer->status->label() }}</x-ui.chip>
        <span>{{ $nextStep }}</span>
    </div>

    @if ($transfer->decision_note && $transfer->status === $T::Rejected)
        <div class="mb-6 rounded-2xl border border-danger bg-danger-bg p-4 text-sm text-danger-text"><span class="font-semibold">Alasan penolakan Pimpinan:</span> {{ $transfer->decision_note }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card>
                <div class="grid gap-6 sm:grid-cols-[1fr_auto_1fr] sm:items-start">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wide text-muted">Asal (dibekukan)</div>
                        <dl class="mt-2 space-y-1 text-sm">
                            <div><dt class="sr-only">Unit</dt><dd class="font-semibold text-ink">{{ $transfer->fromUnit?->name ?? '–' }}</dd></div>
                            <div><dt class="sr-only">Jabatan</dt><dd class="text-ink-2">{{ $transfer->from_position }}</dd></div>
                            <div><dt class="sr-only">Pusat biaya</dt><dd class="text-xs text-muted">Pusat biaya: {{ $transfer->fromCostCenter?->label() ?? '–' }}</dd></div>
                        </dl>
                    </div>
                    <div class="hidden pt-6 text-primary sm:block" aria-hidden="true"><flux:icon.arrow-right class="size-6" /></div>
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wide text-muted">Tujuan</div>
                        @if ($canEdit)
                            <div class="mt-2 grid gap-3">
                                <flux:select wire:model="kind" label="Jenis mutasi">
                                    @foreach ($kinds as $option)
                                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:select wire:model="toUnit" label="Unit tujuan">
                                    @foreach ($units as $option)
                                        <flux:select.option value="{{ $option->id }}">{{ $option->code }} · {{ $option->name }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                                <flux:input wire:model="toPosition" label="Jabatan tujuan" />
                                <flux:select wire:model="toCostCenter" label="Pusat biaya tujuan">
                                    <flux:select.option value="">Ikuti unit tujuan</flux:select.option>
                                    @foreach ($costCenters as $option)
                                        <flux:select.option value="{{ $option->id }}">{{ $option->label() }}</flux:select.option>
                                    @endforeach
                                </flux:select>
                            </div>
                        @else
                            <dl class="mt-2 space-y-1 text-sm">
                                <div><dt class="sr-only">Unit</dt><dd class="font-semibold text-primary-800">{{ $transfer->toUnit?->name ?? '–' }}</dd></div>
                                <div><dt class="sr-only">Jabatan</dt><dd class="text-ink-2">{{ $transfer->to_position }}</dd></div>
                                <div><dt class="sr-only">Pusat biaya</dt><dd class="text-xs text-muted">Pusat biaya: {{ $transfer->toCostCenter?->label() ?? '–' }}</dd></div>
                            </dl>
                        @endif
                    </div>
                </div>
                <div class="mt-6 grid gap-4 border-t border-line pt-4 sm:grid-cols-2">
                    @if ($canEdit)
                        <flux:input wire:model="effectiveOn" type="date" label="Tanggal efektif" description="Hari ini sampai 180 hari ke depan." />
                        <div class="sm:col-span-2"><flux:textarea wire:model="reason" label="Alasan mutasi" rows="2" /></div>
                    @else
                        <div><div class="text-xs text-muted">Tanggal efektif</div><div class="font-semibold text-ink">{{ $transfer->effective_on->translatedFormat('d M Y') }}</div></div>
                        <div><div class="text-xs text-muted">Unit berubah</div><div class="font-semibold text-ink">{{ $transfer->changesUnit() ? 'Ya, penugasan unit asal dilepas' : 'Tidak, shift tetap' }}</div></div>
                        <div class="sm:col-span-2"><div class="text-xs text-muted">Alasan</div><div class="text-ink-2">{{ $transfer->reason }}</div></div>
                    @endif
                </div>
            </x-ui.card>

            @if (in_array($transfer->status, [$T::Established, $T::Applied], true))
                @include('livewire.simulation.hr.partials.released-shifts', [
                    'shifts' => $transfer->releasedShifts,
                    'unitId' => $transfer->from_unit_id,
                    'emptyText' => $transfer->changesUnit() ? 'Tidak ada penugasan di unit asal sejak tanggal efektif.' : 'Mutasi tanpa pindah unit tidak melepas penugasan.',
                ])
            @endif
        </div>

        <x-ui.card>
            <h2 class="text-base font-extrabold text-primary-900">Jejak mutasi</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-muted">Disusun</dt><dd class="text-right text-ink-2">{{ $transfer->preparer?->name ?? '–' }}<br><span class="text-xs text-muted">{{ $transfer->created_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                @if ($transfer->submitted_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Diajukan</dt><dd class="text-right text-xs text-muted">{{ $transfer->submitted_at->translatedFormat('d M Y H:i') }}</dd></div>
                @endif
                @if ($transfer->decided_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ $transfer->status === $T::Rejected ? 'Ditolak' : 'Ditetapkan' }}</dt><dd class="text-right text-ink-2">{{ $transfer->decider?->name }}<br><span class="text-xs text-muted">{{ $transfer->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                @endif
                @if ($transfer->applied_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Berlaku</dt><dd class="text-right text-xs text-muted">{{ $transfer->applied_at->translatedFormat('d M Y H:i') }}</dd></div>
                @endif
            </dl>
            <div class="mt-4 rounded-lg bg-surface p-3 text-xs text-ink-2">
                Rotasi wajib ke unit lain; promosi dan penyesuaian jabatan wajib mengubah jabatan. Pegawai hanya boleh punya satu perubahan yang belum berlaku.
            </div>
            <a href="{{ route('sim.hr.employee', [$workspace, $employee->id]) }}" wire:navigate class="mt-4 inline-block text-sm font-semibold text-primary hover:text-primary-700">Buka detail pegawai</a>
        </x-ui.card>
    </div>

    @php
        $decisionModals = array_filter([
            'establish-transfer' => $canDecide ? ['Tetapkan mutasi', 'Penugasan di unit asal sejak tanggal efektif menjadi perlu pengganti. Unit, jabatan, dan pusat biaya pegawai berubah pada tanggal efektif.', 'establish', 'Catatan (opsional)', 'primary', 'Tetapkan'] : null,
            'reject-transfer' => $canDecide ? ['Tolak mutasi', 'Mutasi yang ditolak tidak bisa diajukan lagi; Bagian SDM menyusun mutasi baru bila perlu.', 'reject', 'Alasan penolakan', 'danger', 'Tolak'] : null,
        ]);
    @endphp
    @foreach ($decisionModals as $name => [$heading, $text, $method, $label, $variant, $button])
        <flux:modal :name="$name" class="w-full max-w-md">
            <form wire:submit="{{ $method }}" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $heading }}</h2>
                    <p class="text-sm text-muted">{{ $text }}</p>
                </div>
                <flux:textarea wire:model="decisionNote" :label="$label" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" :variant="$variant">{{ $button }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endforeach
</div>
