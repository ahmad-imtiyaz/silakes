<div>
    <x-ui.page-header title="Indeks pasien & berkas" description="Cari pasien dengan nama, No. RM, atau NIK fiktif. Berkas fisik disimpan dengan sistem angka akhir (dua digit terakhir No. RM)." />

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach ($filters as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $filter === $key ? 'true' : 'false' }}" wire:click="$set('filter', '{{ $key }}')" @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $filter === $key, 'text-ink-2 hover:text-primary-700' => $filter !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        <div class="w-full sm:w-72">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Nama, No. RM, atau NIK" aria-label="Cari pasien" />
        </div>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-5">
        <x-ui.card padding="p-0" class="overflow-hidden lg:col-span-3">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($patients->isEmpty())
                <x-ui.empty-state title="Tidak ada pasien yang cocok" description="Periksa ejaan nama atau No. RM, atau pilih filter lain." />
            @else
                <ul class="divide-y divide-line">
                    @foreach ($patients as $patient)
                        @php
                            $file = $patient->recordFile;
                            $loan = $file?->activeLoan;
                        @endphp
                        <li wire:key="p-{{ $patient->id }}">
                            <button type="button" wire:click="selectPatient({{ $patient->id }})" @class(['flex w-full items-center gap-4 px-5 py-3 text-left transition hover:bg-surface/70', 'bg-primary-50' => (string) $patient->id === $patientId])>
                                <x-sim.patient :patient="$patient" class="flex-1" />
                                <div class="hidden text-right sm:block">
                                    <div class="font-mono text-xs font-semibold text-ink">{{ $file?->shelf_code ?? '–' }}</div>
                                    <div class="text-xs text-muted">{{ $patient->visits_count }} kunjungan</div>
                                </div>
                                @if ($loan)
                                    <x-ui.chip :tone="$loan->isOverdue() ? 'danger' : 'warning'" dot>{{ $loan->isOverdue() ? 'Terlambat' : 'Dipinjam' }}</x-ui.chip>
                                @elseif ($file?->status === \App\Enums\RecordFileStatus::Inactive)
                                    <x-ui.chip tone="gray">Inaktif</x-ui.chip>
                                @else
                                    <x-ui.chip tone="success" dot>Di rak</x-ui.chip>
                                @endif
                            </button>
                        </li>
                    @endforeach
                </ul>
                @if ($patients->hasPages())
                    <div class="border-t border-line px-5 py-3">{{ $patients->links() }}</div>
                @endif
            @endif
        </x-ui.card>

        <div class="space-y-6 lg:col-span-2">
            @php($selected = $this->selected)
            @if (! $selected)
                <x-ui.card>
                    <x-ui.empty-state image="kosong-data" title="Pilih pasien" description="Klik salah satu pasien untuk melihat lokasi berkas, tracer, dan riwayat kunjungannya." />
                </x-ui.card>
            @else
                @php($file = $selected->recordFile)
                <x-ui.card>
                    <x-sim.patient :patient="$selected" />
                    <dl class="mt-4 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                        <div><dt class="text-xs text-muted">NIK (fiktif)</dt><dd class="font-mono text-ink">{{ $selected->nik ?? '–' }}</dd></div>
                        <div><dt class="text-xs text-muted">Tanggal lahir</dt><dd class="text-ink">{{ $selected->birth_date->translatedFormat('d M Y') }}</dd></div>
                        <div class="col-span-2"><dt class="text-xs text-muted">Alamat</dt><dd class="text-ink">{{ $selected->address ?? '–' }}</dd></div>
                    </dl>
                </x-ui.card>

                <x-ui.card>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="font-bold text-ink">Berkas fisik</h2>
                            <p class="text-xs text-muted">Rak <span class="font-mono font-semibold text-primary-700">{{ $file?->shelf_code ?? '–' }}</span>{{ $file?->last_activity_at ? ' · aktivitas terakhir '.$file->last_activity_at->translatedFormat('d M Y') : '' }}</p>
                        </div>
                        @if ($file?->activeLoan === null && $canManageFiles && $file)
                            <flux:button size="sm" variant="primary" icon="arrow-up-tray" wire:click="openLend">Pinjamkan</flux:button>
                        @endif
                    </div>

                    @if ($loan = $file?->activeLoan)
                        <div @class(['mt-4 rounded-xl border-2 border-dashed p-4', 'border-danger/40 bg-danger-bg' => $loan->isOverdue(), 'border-warning/50 bg-warning-bg' => ! $loan->isOverdue()])>
                            <div class="text-xs font-bold tracking-widest text-ink-2 uppercase">Tracer</div>
                            <div class="mt-1 text-sm font-semibold text-ink">Dipinjam {{ $loan->borrowerUnit->name }} · {{ $loan->borrower_name }}</div>
                            <div class="text-xs text-ink-2">Keluar {{ $loan->out_at->translatedFormat('d M Y H:i') }} · harus kembali {{ $loan->due_at->translatedFormat('d M Y') }}{{ $loan->purpose ? ' · '.$loan->purpose : '' }}</div>
                            @if ($loan->isOverdue())
                                <div class="mt-1 text-xs font-semibold text-danger-text">Terlambat dikembalikan.</div>
                            @endif
                            @if ($canManageFiles)
                                <flux:button size="sm" variant="outline" icon="arrow-down-tray" class="mt-3" wire:click="returnFile({{ $loan->id }})">Catat kembali ke rak</flux:button>
                            @endif
                        </div>
                    @else
                        <p class="mt-3 flex items-center gap-2 text-sm text-success-text"><flux:icon.check-circle variant="mini" /> Berkas ada di rak.</p>
                    @endif

                    @if ($file && $file->loans->isNotEmpty())
                        <h3 class="mt-5 text-xs font-semibold tracking-wide text-muted uppercase">Riwayat peminjaman</h3>
                        <ul class="mt-2 space-y-1.5 text-xs">
                            @foreach ($file->loans as $history)
                                <li class="flex justify-between gap-2" wire:key="loan-{{ $history->id }}">
                                    <span class="text-ink-2">{{ $history->borrowerUnit->name }} · {{ $history->out_at->translatedFormat('d M H:i') }}</span>
                                    <span class="text-muted">{{ $history->returned_at ? 'kembali '.$history->returned_at->translatedFormat('d M H:i') : 'belum kembali' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>

                <x-ui.card>
                    <h2 class="font-bold text-ink">Riwayat kunjungan</h2>
                    @if ($selected->visits->isEmpty())
                        <p class="mt-2 text-sm text-muted">Belum ada kunjungan di fasilitas ini.</p>
                    @else
                        <ul class="mt-3 space-y-2">
                            @foreach ($selected->visits as $visit)
                                <li class="flex items-center justify-between gap-3 rounded-xl border border-line p-3" wire:key="sv-{{ $visit->id }}">
                                    <div class="min-w-0">
                                        <div class="font-mono text-xs font-semibold text-ink">{{ $visit->visit_number }}</div>
                                        <div class="text-xs text-muted">{{ $visit->serviceUnit->name }} · {{ $visit->registered_at->translatedFormat('d M Y') }} · {{ $visit->visit_type->label() }}</div>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-2">
                                        @if ($visit->medicalRecord)
                                            <x-ui.chip :tone="$visit->medicalRecord->status->color()">{{ $visit->medicalRecord->status->label() }}</x-ui.chip>
                                        @endif
                                        @if ($canOpenRecord)
                                            <flux:button size="sm" variant="ghost" icon="document-text" :href="route('sim.records.show', [$workspace, $visit->id])" wire:navigate aria-label="Buka RME {{ $visit->visit_number }}" />
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @endif
        </div>
    </div>

    <flux:modal name="lend" class="w-full max-w-md">
        <form wire:submit="lend" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Pinjamkan berkas</h2>
                <p class="text-sm text-muted">Catatan ini menjadi tracer: penanda di rak bahwa berkas sedang dipinjam.</p>
            </div>
            <flux:select wire:model="lendUnitId" label="Unit peminjam" placeholder="Pilih unit">
                @foreach ($this->units as $unit)
                    <flux:select.option :value="$unit->id">{{ $unit->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model="borrowerName" label="Nama peminjam (fiktif)" placeholder="mis. Sinta Maharani" />
            <flux:input wire:model="purpose" label="Keperluan (opsional)" placeholder="mis. Kontrol poli" />
            <flux:input wire:model="dueAt" type="date" label="Harus kembali tanggal" />
            <div class="flex justify-end gap-2"><flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close><flux:button type="submit" variant="primary">Pinjamkan</flux:button></div>
        </form>
    </flux:modal>
</div>
