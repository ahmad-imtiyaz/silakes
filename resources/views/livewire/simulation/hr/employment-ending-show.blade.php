<div>
    @php $E = \App\Enums\EmploymentEndingStatus::class; @endphp
    <x-ui.page-header :title="$ending->kind->label().' '.$ending->ending_number" :back="route('sim.hr.changes', [$workspace, 'tab' => 'akhir'])" back-label="Kembali ke Mutasi & Akhir Masa Kerja"
        :description="$employee->name.' · '.$employee->employee_number.' · '.$employee->profession.' · '.($employee->serviceUnit?->name ?? '–')">
        <x-slot:actions>
            @if ($ending->isEstablished())
                <flux:button icon="printer" :href="route('sim.hr.ending.print', [$workspace, $ending->id])" target="_blank">Cetak SK akhir masa kerja</flux:button>
            @endif
            @if ($ending->certificate_number)
                <flux:button icon="document-text" :href="route('sim.hr.ending.certificate', [$workspace, $ending->id])" target="_blank">Cetak surat keterangan kerja</flux:button>
            @endif
            @if ($canFinish)
                <flux:button variant="primary" icon="document-check" wire:click="finish" :disabled="! $allDone">Terbitkan surat keterangan kerja</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openDecision('reject-ending')">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openDecision('establish-ending')">Tetapkan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$ending->status->color()" dot>{{ $ending->status->label() }}</x-ui.chip>
        <span>{{ $nextStep }}</span>
    </div>

    @if ($shortNotice)
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.exclamation-triangle class="size-5 shrink-0" />
            <span><span class="font-semibold">Pemberitahuan mendadak:</span> pengunduran diri diberitahukan {{ $ending->noticeDays() }} hari sebelum hari kerja terakhir, kurang dari {{ $minimumNotice }} hari. Tidak menghalangi penetapan, tetapi perlu diperhatikan untuk pengisian jadwal.</span>
        </div>
    @endif
    @if ($ending->decision_note && $ending->status === $E::Rejected)
        <div class="mb-6 rounded-2xl border border-danger bg-danger-bg p-4 text-sm text-danger-text"><span class="font-semibold">Alasan penolakan Pimpinan:</span> {{ $ending->decision_note }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card>
                <dl class="grid gap-4 text-sm sm:grid-cols-3">
                    <div><dt class="text-xs text-muted">Tanggal pemberitahuan</dt><dd class="font-semibold text-ink">{{ $ending->notified_on->translatedFormat('d M Y') }}</dd></div>
                    <div><dt class="text-xs text-muted">Hari kerja terakhir</dt><dd class="font-semibold text-ink">{{ $ending->last_working_day->translatedFormat('d M Y') }}</dd></div>
                    <div><dt class="text-xs text-muted">Lama pemberitahuan</dt><dd class="font-semibold text-ink">{{ $ending->noticeDays() }} hari</dd></div>
                    <div class="sm:col-span-3"><dt class="text-xs text-muted">Alasan</dt><dd class="text-ink-2">{{ $ending->reason }}</dd></div>
                    @if ($ending->cancelled_leaves > 0)
                        <div class="sm:col-span-3"><dt class="text-xs text-muted">Cuti dibatalkan otomatis</dt><dd class="text-ink-2">{{ $ending->cancelled_leaves }} pengajuan cuti yang dimulai sesudah hari kerja terakhir.</dd></div>
                    @endif
                </dl>
            </x-ui.card>

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">Daftar periksa keluar</h2>
                    <p class="text-xs text-muted">{{ collect($checklist)->whereNotNull('done_at')->count() }} dari {{ count($checklist) }} butir selesai. Dikerjakan setelah akhir masa kerja ditetapkan.</p>
                </div>
                <ul class="divide-y divide-line">
                    @foreach ($checklist as $item)
                        <li wire:key="exit-{{ $item['key'] }}" class="px-5 py-3 text-sm">
                            <div class="flex flex-wrap items-start gap-3">
                                <span @class(['mt-0.5 grid size-6 shrink-0 place-items-center rounded-full', 'bg-success-bg text-success-text' => $item['done_at'], 'bg-surface text-muted' => ! $item['done_at']])>
                                    @if ($item['done_at'])<flux:icon.check class="size-4" />@else<flux:icon.minus class="size-4" />@endif
                                </span>
                                <div class="min-w-56 flex-1">
                                    <div class="font-semibold text-ink">{{ $item['title'] }}</div>
                                    <div class="text-xs text-muted">Oleh {{ $item['role'] === 'unit_head' ? 'Kepala Unit' : 'Bagian SDM' }}@if ($item['done_at']) · selesai {{ \Illuminate\Support\Carbon::parse($item['done_at'])->translatedFormat('d M Y H:i') }} · {{ $doers[$item['done_by']] ?? '–' }}@endif</div>
                                    @if ($item['note'])<div class="mt-1 text-xs text-ink-2">{{ $item['note'] }}</div>@endif
                                    @if ($item['key'] === 'settlement' && ! $item['done_at'] && $pendingOvertime->isNotEmpty())
                                        <div class="mt-2 rounded-lg bg-warning-bg px-3 py-2 text-xs text-warning-text">
                                            Lembur disetujui belum masuk rekap: {{ $pendingOvertime->pluck('overtime_number')->join(', ') }}. Teruskan rekap lembur bulan itu ke keuangan dulu.
                                            @if ($canOpenAttendance)<a href="{{ route('sim.hr.attendance', [$workspace, 'tab' => 'rekap']) }}" wire:navigate class="font-semibold underline">Buka rekap lembur</a>@endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                            @if ($item['can'])
                                <div class="mt-3 flex flex-wrap items-end gap-2 pl-9">
                                    @if ($item['key'] === 'handover')
                                        <div class="w-72">
                                            <flux:select wire:model="handoverEmployee" label="Penerima serah terima" size="sm">
                                                <flux:select.option value="">Pilih pegawai di unit yang sama</flux:select.option>
                                                @foreach ($receivers as $option)
                                                    <flux:select.option value="{{ $option->id }}">{{ $option->employee_number }} · {{ $option->name }}</flux:select.option>
                                                @endforeach
                                            </flux:select>
                                        </div>
                                    @endif
                                    <div class="min-w-56 flex-1"><flux:input wire:model="notes.{{ $item['key'] }}" size="sm" placeholder="Catatan (opsional)" aria-label="Catatan {{ $item['title'] }}" /></div>
                                    <flux:button size="sm" variant="primary" icon="check" wire:click="completeItem('{{ $item['key'] }}')">Tandai selesai</flux:button>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>

            @if ($ending->isEstablished())
                @include('livewire.simulation.hr.partials.released-shifts', [
                    'shifts' => $ending->releasedShifts,
                    'unitId' => $employee->sim_service_unit_id,
                    'emptyText' => 'Tidak ada penugasan sesudah hari kerja terakhir.',
                ])
            @endif
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-base font-extrabold text-primary-900">Penyelesaian hak</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Sisa cuti tahunan {{ $ending->last_working_day->year }}</dt><dd class="font-semibold text-ink">{{ angka($leaveRemaining, 1) }} hari</dd></div>
                    <div class="text-xs text-muted">{{ $leaveFrozen ? 'Dibekukan saat penyelesaian hak dicentang.' : 'Dihitung langsung; dibekukan saat penyelesaian hak dicentang.' }}</div>
                    <div class="flex justify-between gap-3 border-t border-line pt-2"><dt class="text-muted">Lembur disetujui belum direkap</dt><dd @class(['font-semibold', 'text-warning-text' => $pendingOvertime->isNotEmpty(), 'text-ink' => $pendingOvertime->isEmpty()])>{{ $pendingOvertime->count() }}</dd></div>
                    @foreach ($pendingOvertime as $overtime)
                        <div class="text-xs text-ink-2"><span class="font-mono">{{ $overtime->overtime_number }}</span> · {{ $overtime->work_date->translatedFormat('d M Y') }} · {{ angka($overtime->hours) }} jam</div>
                    @endforeach
                    @if ($ending->certificate_number)
                        <div class="flex justify-between gap-3 border-t border-line pt-2"><dt class="text-muted">Surat keterangan kerja</dt><dd class="font-mono font-semibold text-ink">{{ $ending->certificate_number }}</dd></div>
                    @endif
                </dl>
                <p class="mt-3 text-xs text-muted">Gaji dan pesangon tidak dihitung di latihan ini.</p>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-extrabold text-primary-900">Jejak</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-muted">Diajukan</dt><dd class="text-right text-ink-2">{{ $ending->preparer?->name ?? '–' }}<br><span class="text-xs text-muted">{{ $ending->submitted_at?->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @if ($ending->decided_at)
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ $ending->status === $E::Rejected ? 'Ditolak' : 'Ditetapkan' }}</dt><dd class="text-right text-ink-2">{{ $ending->decider?->name }}<br><span class="text-xs text-muted">{{ $ending->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @endif
                    @if ($ending->completed_at)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Selesai</dt><dd class="text-right text-ink-2">{{ $ending->completer?->name }}<br><span class="text-xs text-muted">{{ $ending->completed_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @endif
                    @if ($ending->applied_at)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Pegawai dinonaktifkan</dt><dd class="text-right text-xs text-muted">{{ $ending->applied_at->translatedFormat('d M Y H:i') }}</dd></div>
                    @endif
                </dl>
                <a href="{{ route('sim.hr.employee', [$workspace, $employee->id]) }}" wire:navigate class="mt-4 inline-block text-sm font-semibold text-primary hover:text-primary-700">Buka detail pegawai</a>
            </x-ui.card>
        </div>
    </div>

    @php
        $decisionModals = array_filter([
            'establish-ending' => $canDecide ? ['Tetapkan akhir masa kerja', 'Penugasan sesudah hari kerja terakhir menjadi perlu pengganti dan cuti yang dimulai sesudahnya dibatalkan. Pegawai nonaktif mulai hari berikutnya.', 'establish', 'Catatan (opsional)', 'primary', 'Tetapkan'] : null,
            'reject-ending' => $canDecide ? ['Tolak akhir masa kerja', 'Pengajuan yang ditolak tidak bisa diajukan lagi; ajukan yang baru bila perlu.', 'reject', 'Alasan penolakan', 'danger', 'Tolak'] : null,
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
