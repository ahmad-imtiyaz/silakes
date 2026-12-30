<div>
    <a href="{{ route('sim.quality.fmeas', $workspace) }}" wire:navigate class="mb-3 inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:underline"><flux:icon.arrow-left class="size-4" /> FMEA</a>

    <x-ui.page-header :title="$fmea->fmea_number.' · '.$fmea->process" :description="($fmea->change_effective_on ? 'Perubahan berlaku '.$fmea->change_effective_on->translatedFormat('d M Y').' · ' : '').'Prioritas: RPN ≥ '.$threshold.' atau S ≥ '.$severityThreshold">
        <x-slot:actions>
            <flux:button icon="printer" href="{{ route('sim.quality.fmea.print', [$workspace, $fmea->id]) }}" target="_blank">Cetak lembar</flux:button>
            @if ($canManage && $isDraft)
                <flux:button icon="pencil-square" wire:click="editSheet">Ubah lembar</flux:button>
                <flux:button variant="primary" icon="lock-closed" wire:click="finalize" wire:confirm="Finalkan lembar FMEA? Mode dan skor awal dibekukan.">Finalkan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap gap-2"><x-ui.chip :tone="$fmea->status->color()" dot>{{ $fmea->status->label() }}</x-ui.chip>@if ($fmea->team)<x-ui.chip tone="gray">Tim: {{ $fmea->team }}</x-ui.chip>@endif</div>

    @if ($fmea->scope)
        <p class="mb-4 text-sm text-ink-2">{{ $fmea->scope }}</p>
    @endif

    <div class="space-y-4">
        @foreach ($fmea->steps ?? [] as $i => $step)
            @php($stepModes = $modes->where('process_step', $step))
            <x-ui.card padding="p-0" class="overflow-hidden" wire:key="step-{{ $i }}">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-surface px-5 py-3">
                    <h2 class="text-sm font-extrabold text-primary-900"><span class="mr-1 text-muted">Langkah {{ $i + 1 }}.</span>{{ $step }}</h2>
                    @if ($canManage && $isDraft)
                        <flux:button size="sm" icon="plus" wire:click="addMode({{ $i }})">Mode kegagalan</flux:button>
                    @endif
                </div>
                @forelse ($stepModes as $mode)
                    @php($prio = \App\Simulation\Quality\FmeaPriority::requiresAction($mode->severity, $mode->rpn))
                    <div class="border-b border-line px-5 py-3 last:border-0" wire:key="mode-{{ $mode->id }}">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 flex-1 text-sm">
                                <div class="font-semibold text-ink"><span class="text-xs text-muted">#{{ $mode->position }}</span> {{ $mode->failure_mode }}</div>
                                <div class="mt-0.5 grid gap-x-6 text-xs text-ink-2 md:grid-cols-3">
                                    <div><span class="text-muted">Dampak:</span> {{ $mode->effect }}</div>
                                    <div><span class="text-muted">Sebab:</span> {{ $mode->cause }}</div>
                                    <div><span class="text-muted">Kontrol:</span> {{ $mode->controls ?: '–' }}</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 text-center text-xs">
                                <div><div class="text-muted">S·O·D</div><div class="font-mono font-semibold">{{ $mode->severity }}·{{ $mode->occurrence }}·{{ $mode->detection }}</div></div>
                                <div @class(['rounded-lg px-2.5 py-1', 'bg-danger-bg text-danger-text' => $prio, 'bg-surface text-ink' => ! $prio])><div class="text-[10px]">RPN</div><div class="text-base font-extrabold">{{ $mode->rpn }}</div></div>
                                @if ($mode->after_rpn !== null)
                                    <flux:icon.arrow-right class="size-4 text-muted" />
                                    <div class="rounded-lg bg-success-bg px-2.5 py-1 text-success-text"><div class="text-[10px]">Sesudah</div><div class="text-base font-extrabold">{{ $mode->after_rpn }}</div></div>
                                @endif
                            </div>
                        </div>
                        <div class="mt-2 flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                @if ($prio)<x-ui.chip tone="danger">Prioritas{{ $mode->severity >= $severityThreshold ? ' (S ≥ '.$severityThreshold.')' : '' }}</x-ui.chip>@endif
                                @if (isset($actionsByMode[$mode->id]))
                                    <div class="mt-1">@include('livewire.simulation.quality._action-list', ['actions' => $actionsByMode[$mode->id]])</div>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-1">
                                @if ($canAct && $isDraft)
                                    <flux:button size="sm" icon="plus" wire:click="actionForMode({{ $mode->id }})">Tindakan mitigasi</flux:button>
                                @endif
                                @if ($canManage && $isDraft)
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editMode({{ $mode->id }})">Ubah</flux:button>
                                    <flux:button size="sm" variant="ghost" icon="trash" wire:click="deleteMode({{ $mode->id }})" wire:confirm="Hapus mode kegagalan ini?">Hapus</flux:button>
                                @endif
                                @if ($canManage && $rescorable[$mode->id])
                                    <flux:button size="sm" variant="primary" icon="arrow-path" wire:click="openRescore({{ $mode->id }})">Skor ulang</flux:button>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-3 text-sm text-muted">Belum ada mode kegagalan.</p>
                @endforelse
            </x-ui.card>
        @endforeach
    </div>

    @if ($canManage)
        @include('livewire.simulation.quality._fmea-sheet-modal')

        <flux:modal name="fmea-mode" class="w-full max-w-2xl">
            <form wire:submit="saveMode" class="space-y-4">
                <flux:heading size="lg">{{ $modeId ? 'Ubah mode kegagalan' : 'Mode kegagalan baru' }}</flux:heading>
                <flux:select wire:model="mode.process_step" label="Langkah proses">
                    @foreach ($fmea->steps ?? [] as $step)
                        <flux:select.option value="{{ $step }}">{{ $step }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:textarea wire:model="mode.failure_mode" label="Mode kegagalan (apa yang bisa salah)" rows="2" />
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:textarea wire:model="mode.effect" label="Dampak" rows="2" />
                    <flux:textarea wire:model="mode.cause" label="Sebab" rows="2" />
                </div>
                <flux:input wire:model="mode.controls" label="Kontrol yang sudah ada" />
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach (['severity' => 'Keparahan (S)', 'occurrence' => 'Kemungkinan (O)', 'detection' => 'Deteksi (D)'] as $key => $label)
                        <flux:select wire:model="mode.{{ $key }}" :label="$label">
                            <flux:select.option value="">Pilih</flux:select.option>
                            @foreach (range(1, 10) as $v)
                                <flux:select.option value="{{ $v }}">{{ $v }}{{ isset($scales[$key][$v]) ? ' · '.$scales[$key][$v] : '' }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    @endforeach
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="fmea-rescore" class="w-full max-w-lg">
            <form wire:submit="saveRescore" class="space-y-4">
                <div>
                    <flux:heading size="lg">Skor ulang setelah tindakan</flux:heading>
                    <flux:text class="mt-1">Semua tindakan mode ini sudah ditutup efektif. Nilai kembali S, O, dan D sesudah perubahan.</flux:text>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach (['severity' => 'S', 'occurrence' => 'O', 'detection' => 'D'] as $key => $label)
                        <flux:select wire:model="rescore.{{ $key }}" :label="$label">
                            <flux:select.option value="">Pilih</flux:select.option>
                            @foreach (range(1, 10) as $v)
                                <flux:select.option value="{{ $v }}">{{ $v }}</flux:select.option>
                            @endforeach
                        </flux:select>
                    @endforeach
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan skor ulang</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canAct)
        @include('livewire.simulation.quality._action-modal')
    @endif
</div>
