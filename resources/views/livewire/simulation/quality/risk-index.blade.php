<div>
    <x-ui.page-header title="Register Risiko" description="Mengidentifikasi risiko per proses, memberi skor kemungkinan × dampak, menetapkan mitigasi, lalu menilai risiko residual. Skor 1–4 rendah, 5–9 sedang, 10–14 tinggi, 15–25 sangat tinggi.">
        <x-slot:actions>
            <flux:button icon="printer" href="{{ route('sim.quality.risks.print', $workspace) }}" target="_blank">Cetak register</flux:button>
            @if ($canManage)
                <flux:button variant="primary" icon="plus" wire:click="create">Tambah risiko</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Risiko terdaftar" :value="angka($counts['all'])" icon="shield-exclamation" />
        <x-ui.stat label="Tinggi & sangat tinggi" :value="angka($counts['high'])" icon="fire" tone="danger" hint="Skor awal ≥ 10" />
        <x-ui.stat label="Sudah ada residual" :value="angka($counts['residual'])" icon="arrow-trending-down" tone="sky" />
        <x-ui.stat label="Residual masih tinggi" :value="angka($counts['residualHigh'])" icon="exclamation-triangle" :tone="$counts['residualHigh'] > 0 ? 'warning' : 'success'" />
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        <x-ui.card>@include('livewire.simulation.quality._risk-matrix', ['matrix' => $initialMatrix, 'title' => 'Peta risiko awal'])</x-ui.card>
        <x-ui.card>@include('livewire.simulation.quality._risk-matrix', ['matrix' => $residualMatrix, 'title' => 'Peta risiko residual'])</x-ui.card>
    </div>

    <x-ui.card class="mb-4">
        <div class="grid gap-3 md:grid-cols-3">
            <flux:select wire:model.live="unit" label="Unit">
                <flux:select.option value="">Semua unit</flux:select.option>
                @foreach ($units as $u)
                    <flux:select.option value="{{ $u->id }}">{{ $u->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="level" label="Tingkat awal">
                <flux:select.option value="">Semua tingkat</flux:select.option>
                @foreach ($levels as $l)
                    <flux:select.option value="{{ $l->value }}">{{ $l->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model.live.debounce.400ms="search" label="Cari" icon="magnifying-glass" placeholder="No. risiko, proses, atau uraian" />
        </div>
    </x-ui.card>

    <div class="space-y-3">
        @forelse ($risks as $risk)
            <x-ui.card padding="p-4" wire:key="risk-{{ $risk->id }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-sm font-bold text-primary-800">{{ $risk->risk_number }}</span>
                            <span class="text-xs text-muted">{{ $risk->unit->name }} · {{ $risk->process }}</span>
                        </div>
                        <div class="mt-1 font-semibold text-ink">{{ $risk->risk }}</div>
                        <div class="mt-1 grid gap-x-6 gap-y-1 text-xs text-ink-2 md:grid-cols-3">
                            <div><span class="text-muted">Sebab:</span> {{ $risk->cause }}</div>
                            <div><span class="text-muted">Dampak:</span> {{ $risk->impact_text }}</div>
                            <div><span class="text-muted">Pengendalian:</span> {{ $risk->existing_controls ?: '–' }}</div>
                        </div>
                        <div class="mt-1 text-xs text-muted">PJ {{ $risk->owner?->name ?? '–' }}</div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="text-center">
                            <div class="text-[11px] text-muted">Awal</div>
                            <span class="{{ $risk->level->cellClass() }} inline-block min-w-16 rounded-lg px-2 py-1 text-sm font-bold">{{ $risk->likelihood }}×{{ $risk->impact }} = {{ $risk->score }}</span>
                            <div class="text-[11px] font-semibold">{{ $risk->level->label() }}</div>
                        </div>
                        <flux:icon.arrow-right class="size-4 text-muted" />
                        <div class="text-center">
                            <div class="text-[11px] text-muted">Residual</div>
                            @if ($risk->residual_level)
                                <span class="{{ $risk->residual_level->cellClass() }} inline-block min-w-16 rounded-lg px-2 py-1 text-sm font-bold">{{ $risk->residual_likelihood }}×{{ $risk->residual_impact }} = {{ $risk->residual_score }}</span>
                                <div class="text-[11px] font-semibold">{{ $risk->residual_level->label() }} · {{ $risk->residual_status->label() }}</div>
                            @else
                                <span class="inline-block min-w-16 rounded-lg border border-dashed border-line px-2 py-1 text-sm text-muted">belum</span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="mt-3 flex flex-wrap items-start justify-between gap-3 border-t border-line pt-3">
                    <div class="min-w-0 flex-1">
                        @include('livewire.simulation.quality._action-list', ['actions' => $actionsByRisk[$risk->id] ?? collect()])
                    </div>
                    <div class="flex gap-1">
                        @if ($canAct)
                            <flux:button size="sm" icon="plus" wire:click="actionForRisk({{ $risk->id }})">Tindakan mitigasi</flux:button>
                        @endif
                        @if ($canManage)
                            <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="edit({{ $risk->id }})">Ubah / nilai residual</flux:button>
                        @endif
                    </div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state title="Belum ada risiko" description="Tambahkan risiko dari proses yang diamati di unit." /></x-ui.card>
        @endforelse
    </div>

    @if ($canManage)
        <flux:modal name="risk-form" class="w-full max-w-2xl">
            <form wire:submit="save" class="space-y-4">
                <flux:heading size="lg">{{ $editingId ? 'Ubah risiko' : 'Tambah risiko' }}</flux:heading>
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:select wire:model="form.unit_id" label="Unit">
                        <flux:select.option value="">Pilih unit</flux:select.option>
                        @foreach ($units as $u)
                            <flux:select.option value="{{ $u->id }}">{{ $u->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="form.process" label="Proses" placeholder="mis. Pendaftaran pasien lama" />
                </div>
                <flux:textarea wire:model="form.risk" label="Uraian risiko" rows="2" />
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:textarea wire:model="form.cause" label="Sebab" rows="2" />
                    <flux:textarea wire:model="form.impact_text" label="Dampak bila terjadi" rows="2" />
                </div>
                <flux:textarea wire:model="form.existing_controls" label="Pengendalian yang sudah ada" rows="2" />
                <div class="grid gap-3 sm:grid-cols-3">
                    <flux:select wire:model="form.likelihood" label="Kemungkinan (awal)">
                        <flux:select.option value="">Pilih</flux:select.option>
                        @foreach (\App\Enums\RiskLevel::LIKELIHOODS as $v => $label)
                            <flux:select.option value="{{ $v }}">{{ $v }} · {{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="form.impact" label="Dampak (awal)">
                        <flux:select.option value="">Pilih</flux:select.option>
                        @foreach (\App\Enums\RiskLevel::IMPACTS as $v => $label)
                            <flux:select.option value="{{ $v }}">{{ $v }} · {{ $label }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="form.owner_id" label="Penanggung jawab">
                        <flux:select.option value="">Pilih pegawai</flux:select.option>
                        @foreach ($actionEmployees as $e)
                            <flux:select.option value="{{ $e->id }}">{{ $e->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="rounded-xl bg-surface p-3">
                    <div class="mb-2 text-sm font-semibold">Risiko residual (opsional)</div>
                    <p class="mb-2 text-xs text-muted">Perkiraan bila mitigasi belum selesai; dinilai setelah semua tindakan mitigasi ditutup efektif.</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <flux:select wire:model="form.residual_likelihood" label="Kemungkinan residual">
                            <flux:select.option value="">–</flux:select.option>
                            @foreach (\App\Enums\RiskLevel::LIKELIHOODS as $v => $label)
                                <flux:select.option value="{{ $v }}">{{ $v }} · {{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="form.residual_impact" label="Dampak residual">
                            <flux:select.option value="">–</flux:select.option>
                            @foreach (\App\Enums\RiskLevel::IMPACTS as $v => $label)
                                <flux:select.option value="{{ $v }}">{{ $v }} · {{ $label }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:input wire:model="form.residual_note" label="Catatan residual" class="mt-3" />
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan risiko</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canAct)
        @include('livewire.simulation.quality._action-modal')
    @endif
</div>
