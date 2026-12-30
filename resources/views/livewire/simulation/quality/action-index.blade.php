<div>
    <x-ui.page-header title="Tindak Lanjut Perbaikan" description="Menetapkan penanggung jawab dan tenggat, mencatat bukti pelaksanaan, lalu menilai efektivitas tindakan. Tindakan dari temuan audit dinilai Auditor; lainnya oleh Tim Mutu.">
        <x-slot:actions>
            <flux:button icon="printer" href="{{ route('sim.quality.actions.print', $workspace) }}?status={{ $status }}&sumber={{ $source }}" target="_blank">Cetak daftar</flux:button>
            @if ($canCreateManual)
                <flux:button variant="primary" icon="plus" wire:click="createManual">Tindakan manual</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.stat label="Semua" :value="angka($counts['all'])" icon="clipboard-document-check" />
        <x-ui.stat label="Dikerjakan" :value="angka($counts['open'])" icon="wrench-screwdriver" tone="sky" />
        <x-ui.stat label="Perlu dinilai" :value="angka($counts['awaiting'])" icon="clock" tone="warning" hint="Bukti sudah dicatat" />
        <x-ui.stat label="Lewat tenggat" :value="angka($counts['overdue'])" icon="exclamation-triangle" :tone="$counts['overdue'] > 0 ? 'danger' : 'success'" />
        <x-ui.stat label="Ditutup efektif" :value="angka($counts['closed'])" icon="check-badge" tone="success" />
    </div>

    <x-ui.card class="mb-4">
        <div class="grid gap-3 md:grid-cols-4">
            <flux:select wire:model.live="status" label="Status">
                @foreach (\App\Livewire\Simulation\Quality\ActionIndex::STATUS_FILTERS as $key => $label)
                    <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="source" label="Sumber">
                <flux:select.option value="">Semua sumber</flux:select.option>
                @foreach ($sources as $s)
                    <flux:select.option value="{{ $s->value }}">{{ $s->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="unit" label="Unit pelaksana">
                <flux:select.option value="">Semua unit</flux:select.option>
                @foreach ($units as $u)
                    <flux:select.option value="{{ $u->id }}">{{ $u->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model.live.debounce.400ms="search" label="Cari" icon="magnifying-glass" placeholder="No. tindakan, uraian, atau sumber" />
        </div>
    </x-ui.card>

    <div class="space-y-3" wire:loading.class="opacity-60" wire:target="status,source,unit,search">
        @forelse ($actions as $action)
            <x-ui.card wire:key="action-{{ $action->id }}" padding="p-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-sm font-bold text-primary-800">{{ $action->action_number }}</span>
                            <x-ui.chip :tone="$action->source_type->color()">{{ $action->source_type->label() }}</x-ui.chip>
                            <x-ui.chip tone="gray">{{ $action->kind->label() }}</x-ui.chip>
                            @if ($action->source_label)
                                @if ($sourceUrls[$action->id])
                                    <a href="{{ $sourceUrls[$action->id] }}" wire:navigate class="text-xs font-semibold text-primary-700 hover:underline">{{ $action->source_label }}</a>
                                @else
                                    <span class="text-xs text-muted">{{ $action->source_label }}</span>
                                @endif
                            @endif
                        </div>
                        <div class="mt-1 font-semibold text-ink">{{ $action->title }}</div>
                        @if ($action->description)<div class="text-sm text-ink-2">{{ $action->description }}</div>@endif
                        <div class="mt-1 text-xs text-muted">PJ {{ $action->pic?->name ?? '–' }} · {{ $action->unit?->name ?? '–' }} · tenggat <span @class(['font-semibold text-danger-text' => $action->isOverdue()])>{{ $action->due_on->translatedFormat('d M Y') }}</span>{{ $action->due_on->ne($action->original_due_on) ? ' (awal '.$action->original_due_on->translatedFormat('d M Y').')' : '' }}</div>
                        @if ($action->evidence)
                            <div class="mt-2 rounded-lg bg-surface px-3 py-2 text-xs text-ink-2"><span class="font-semibold">Bukti:</span> {{ $action->evidence }}{{ $action->evidence_doc_number ? ' · dok. '.$action->evidence_doc_number : '' }} <span class="text-muted">({{ $action->evidence_at?->translatedFormat('d M Y H.i') }})</span></div>
                        @endif
                        @if ($action->status === \App\Enums\QualityActionStatus::Closed && $action->effectiveness_note)
                            <div class="mt-2 rounded-lg bg-success-bg px-3 py-2 text-xs text-success-text"><span class="font-semibold">Efektif:</span> {{ $action->effectiveness_note }} ({{ $action->closed_on?->translatedFormat('d M Y') }})</div>
                        @endif
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        <div class="flex flex-wrap justify-end gap-1">
                            <x-ui.chip :tone="$action->status->color()" dot>{{ $action->status->label() }}</x-ui.chip>
                            @if ($action->isOverdue())<x-ui.chip tone="danger">Lewat tenggat</x-ui.chip>@endif
                        </div>
                        <div class="flex flex-wrap justify-end gap-1">
                            @if ($canEvidence && $action->status === \App\Enums\QualityActionStatus::Open)
                                <flux:button size="sm" variant="primary" icon="document-check" wire:click="openEvidence({{ $action->id }})">Catat bukti</flux:button>
                            @endif
                            @if ($canVerify[$action->id] && $action->status === \App\Enums\QualityActionStatus::AwaitingVerification)
                                <flux:button size="sm" variant="primary" icon="scale" wire:click="openVerify({{ $action->id }})">Nilai efektivitas</flux:button>
                            @endif
                            <flux:button size="sm" variant="ghost" icon="clock" wire:click="openHistory({{ $action->id }})">Riwayat</flux:button>
                        </div>
                    </div>
                </div>
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state title="Tidak ada tindak lanjut" description="Ubah saringan, atau buat tindak lanjut dari insiden, temuan audit, risiko, FMEA, atau indikator yang tidak tercapai." /></x-ui.card>
        @endforelse
    </div>
    @if ($actions->hasPages())
        <div class="mt-4">{{ $actions->links() }}</div>
    @endif

    @if ($canEvidence)
    <flux:modal name="action-evidence" class="w-full max-w-md">
        <form wire:submit="saveEvidence" class="space-y-4">
            <div>
                <flux:heading size="lg">Catat bukti pelaksanaan {{ $selected?->action_number }}</flux:heading>
                <flux:text class="mt-1">{{ $selected?->title }}</flux:text>
            </div>
            <flux:textarea wire:model="evidence" label="Bukti pelaksanaan" rows="3" placeholder="Apa yang sudah dilakukan, kapan, dan hasilnya." />
            <flux:input wire:model="evidenceDoc" label="Nomor dokumen pendukung (opsional)" placeholder="mis. SOP-RM-05 rev.1" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan bukti</flux:button>
            </div>
        </form>
    </flux:modal>
    @endif

    @if ($canVerifyAny)
    <flux:modal name="action-verify" class="w-full max-w-md">
        <form wire:submit="saveVerify" class="space-y-4">
            <div>
                <flux:heading size="lg">Nilai efektivitas {{ $selected?->action_number }}</flux:heading>
                <flux:text class="mt-1">Bukti: {{ $selected?->evidence }}</flux:text>
            </div>
            <flux:radio.group wire:model.live="verdict" label="Hasil penilaian" variant="segmented">
                <flux:radio value="1" label="Efektif, tutup" />
                <flux:radio value="0" label="Belum efektif" />
            </flux:radio.group>
            <flux:textarea wire:model="verifyNote" label="Catatan penilaian" rows="3" placeholder="Cara memeriksa efektivitas dan hasilnya." />
            @if ($verdict === '0')
                <flux:input type="date" wire:model="newDue" label="Tenggat baru" min="{{ today()->addDay()->toDateString() }}" />
            @endif
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan penilaian</flux:button>
            </div>
        </form>
    </flux:modal>
    @endif

    <flux:modal name="action-history" class="w-full max-w-lg">
        @if ($selected)
            <flux:heading size="lg">Riwayat {{ $selected->action_number }}</flux:heading>
            <flux:text class="mt-1">{{ $selected->title }}</flux:text>
            <ol class="mt-4 space-y-3 border-l border-line pl-4">
                @foreach ($selected->events->sortBy('occurred_at') as $event)
                    <li class="text-sm">
                        <div class="font-semibold">{{ ['created' => 'Dibuat', 'evidence' => 'Bukti dicatat', 'ineffective' => 'Dinilai belum efektif', 'effective' => 'Ditutup efektif'][$event->event] ?? $event->event }}
                            <span class="text-xs font-normal text-muted">· {{ $event->occurred_at->translatedFormat('d M Y H.i') }}{{ $event->user ? ' · '.$event->user->name : '' }}{{ $event->sim_role ? ' ('.(\App\Enums\SimRole::tryFrom($event->sim_role)?->label() ?? '').')' : '' }}</span></div>
                        @if ($event->note)<div class="text-ink-2">{{ $event->note }}</div>@endif
                        @if ($event->new_due_on)<div class="text-xs text-muted">Tenggat {{ $event->previous_due_on ? $event->previous_due_on->translatedFormat('d M Y').' → ' : '' }}{{ $event->new_due_on->translatedFormat('d M Y') }}</div>@endif
                    </li>
                @endforeach
            </ol>
        @endif
    </flux:modal>

    @if ($canCreateManual)
        @include('livewire.simulation.quality._action-modal')
    @endif
</div>
