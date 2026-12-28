<div>
    <a href="{{ route('sim.puskesmas.plans', [$workspace, 'tahun' => $plan->year]) }}" wire:navigate class="mb-2 inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700"><flux:icon.arrow-left class="size-4" /> Perencanaan Kegiatan</a>

    <x-ui.page-header :title="$plan->plan_number.' · '.$plan->type->label()" :description="$program->code.' '.$program->name.' · tahun '.$plan->year">
        <x-slot:actions>
            <x-ui.chip :tone="$plan->status->color()" dot>{{ $plan->status->label() }}</x-ui.chip>
            <flux:button icon="printer" :href="route('sim.puskesmas.plan.print', [$workspace, $plan->id])" target="_blank">Cetak {{ $plan->type->shortLabel() }}</flux:button>
            @if ($canManage && $editable)
                <flux:button icon="plus" wire:click="openLine">Tambah baris</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan {{ $plan->plan_number }} ke Kepala Puskesmas? Selama diajukan rencana tidak bisa diubah.">Ajukan</flux:button>
            @endif
            @if ($canApprove && $plan->status === \App\Enums\ActivityPlanStatus::Submitted)
                <flux:button icon="arrow-uturn-left" wire:click="openDecision(false)">Kembalikan</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openDecision(true)">Setujui</flux:button>
            @endif
            @if (! $isRpk && $plan->status === \App\Enums\ActivityPlanStatus::Approved)
                @if ($derived)
                    <flux:button icon="arrow-right" :href="route('sim.puskesmas.plan', [$workspace, $derived->id])" wire:navigate>Buka {{ $derived->plan_number }}</flux:button>
                @elseif ($canManage)
                    <flux:button variant="primary" icon="arrow-right-circle" wire:click="buildRpk" wire:confirm="Susun RPK dari {{ $plan->plan_number }}? Setiap baris menjadi satu baris RPK per bulan yang tersisa.">Susun RPK dari RUK</flux:button>
                @endif
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($plan->status === \App\Enums\ActivityPlanStatus::Returned)
        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-warning/40 bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.arrow-uturn-left class="mt-0.5 size-5 shrink-0" />
            <p>Dikembalikan Kepala Puskesmas {{ $plan->decided_at?->translatedFormat('d M Y H:i') }}: <strong>{{ $plan->decision_note }}</strong>. Perbaiki barisnya, lalu ajukan lagi.</p>
        </div>
    @elseif ($isRpk && $editable && $undated > 0)
        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-800">
            <flux:icon.calendar class="mt-0.5 size-5 shrink-0" />
            <p><strong>{{ $undated }} baris</strong> belum punya tanggal pelaksanaan. Semua baris RPK wajib bertanggal sebelum diajukan.</p>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-4">
        <div class="xl:col-span-3">
            <x-ui.card padding="p-0" class="overflow-hidden">
                @if ($lines->isEmpty())
                    <x-ui.empty-state title="Belum ada baris kegiatan" :description="$isRpk ? 'RPK disusun dari RUK yang disetujui.' : 'Tambahkan usulan kegiatan: jenis, tujuan, target, lokasi, bulan pelaksanaan, pelaksana, dan kebutuhan biaya.'" />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr>
                                    <th class="px-5 py-2.5">Kegiatan</th>
                                    <th class="px-4 py-2.5">Target</th>
                                    <th class="px-4 py-2.5">Lokasi</th>
                                    <th class="px-4 py-2.5">{{ $isRpk ? 'Tanggal' : 'Bulan' }}</th>
                                    <th class="px-4 py-2.5">Pelaksana</th>
                                    <th class="px-4 py-2.5 text-right">Biaya</th>
                                    @if ($isRpk)<th class="px-4 py-2.5">Realisasi</th>@endif
                                    @if ($canManage && $editable)<th class="px-5 py-2.5"></th>@endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($lines as $line)
                                    <tr wire:key="line-{{ $line->id }}" class="align-top hover:bg-surface/60">
                                        <td class="px-5 py-3">
                                            <div class="font-semibold text-ink">{{ $line->name }}</div>
                                            <div class="text-xs text-muted">{{ $program->activityKindName($line->activity_kind) }}@if ($line->objective) · {{ $line->objective }}@endif</div>
                                            @if ($isRpk)
                                                <div class="mt-1 text-xs {{ $line->rukLine ? 'text-muted' : 'text-warning-text' }}">{{ $line->rukLine ? 'dari baris RUK: '.$line->rukLine->name : 'di luar RUK'.($line->notes ? ' · '.$line->notes : '') }}</div>
                                            @elseif ($line->notes)
                                                <div class="mt-1 text-xs text-muted">{{ $line->notes }}</div>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ angka($line->target_value) }} {{ $line->target_unit }}</td>
                                        <td class="px-4 py-3 text-ink-2">{{ $line->networkUnit?->name ?? $line->location ?? '–' }}@if ($line->region)<div class="text-xs text-muted">{{ $line->region->name }}</div>@endif</td>
                                        <td class="px-4 py-3 text-ink-2">
                                            @if ($isRpk)
                                                @if ($line->planned_on)
                                                    <span class="whitespace-nowrap">{{ $line->planned_on->translatedFormat('d M Y') }}</span>
                                                @else
                                                    <x-ui.chip tone="warning">belum bertanggal</x-ui.chip>
                                                @endif
                                            @else
                                                <div class="flex max-w-48 flex-wrap gap-1">
                                                    @foreach ($line->planned_months ?? [] as $m)
                                                        <span class="rounded bg-primary-50 px-1.5 py-0.5 text-xs text-primary-700">{{ \Carbon\Carbon::create(null, (int) $m, 1)->translatedFormat('M') }}</span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-ink-2">{{ $line->executor?->name ?? '–' }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">{{ rupiah((float) $line->cost_estimate) }}</td>
                                        @if ($isRpk)
                                            <td class="px-4 py-3">
                                                @php($done = $realized->get($line->id))
                                                @if ($done)
                                                    <a href="{{ route('sim.puskesmas.activity', [$workspace, $done->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $done->activity_number }}</a>
                                                    <div class="text-xs text-muted">{{ $done->held_on->translatedFormat('d M Y') }}</div>
                                                @elseif ($line->planned_on && $line->planned_on->isPast() && $plan->status === \App\Enums\ActivityPlanStatus::Approved)
                                                    <x-ui.chip tone="danger">terlewat</x-ui.chip>
                                                @else
                                                    <span class="text-xs text-muted">belum</span>
                                                @endif
                                            </td>
                                        @endif
                                        @if ($canManage && $editable)
                                            <td class="whitespace-nowrap px-5 py-3 text-right">
                                                <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="openLine({{ $line->id }})" aria-label="Ubah baris {{ $line->name }}" />
                                                <flux:button size="xs" variant="ghost" icon="trash" wire:click="deleteLine({{ $line->id }})" wire:confirm="Hapus baris “{{ $line->name }}”?" aria-label="Hapus baris {{ $line->name }}" />
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-line bg-surface/60 font-semibold">
                                <tr>
                                    <td class="px-5 py-3 text-ink" colspan="5">Jumlah {{ $lines->count() }} baris kegiatan</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">{{ rupiah((float) $lines->sum('cost_estimate')) }}</td>
                                    @if ($isRpk)<td class="px-4 py-3 text-xs font-normal text-muted">{{ $realized->count() }} terlaksana</td>@endif
                                    @if ($canManage && $editable)<td></td>@endif
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-base font-bold text-ink">Keterangan</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="text-xs text-muted">Program</dt><dd class="text-ink"><a href="{{ route('sim.puskesmas.program', [$workspace, $program->id]) }}" wire:navigate class="text-primary hover:text-primary-700">{{ $program->code }} {{ $program->name }}</a></dd></div>
                    <div><dt class="text-xs text-muted">Wilayah program</dt><dd class="text-ink">{{ $program->regionIds() === [] ? 'Semua desa wilayah kerja' : collect($program->regionIds())->map(fn ($id) => $regions[$id] ?? '?')->implode(', ') }}</dd></div>
                    @if ($isRpk && $plan->sourcePlan)
                        <div><dt class="text-xs text-muted">Disusun dari</dt><dd><a href="{{ route('sim.puskesmas.plan', [$workspace, $plan->sourcePlan->id]) }}" wire:navigate class="font-mono text-primary hover:text-primary-700">{{ $plan->sourcePlan->plan_number }}</a></dd></div>
                    @endif
                    <div><dt class="text-xs text-muted">Disusun</dt><dd class="text-ink">{{ $plan->created_at->translatedFormat('d M Y') }} · {{ $plan->preparer?->name ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Diajukan</dt><dd class="text-ink">{{ $plan->submitted_at?->translatedFormat('d M Y H:i') ?? 'Belum' }}</dd></div>
                    <div><dt class="text-xs text-muted">Putusan Kepala Puskesmas</dt><dd class="text-ink">{{ $plan->decided_at ? $plan->status->label().' · '.$plan->decided_at->translatedFormat('d M Y H:i').' · '.($plan->decider?->name ?? '–') : 'Belum' }}</dd></div>
                    @if ($plan->decision_note && $plan->status !== \App\Enums\ActivityPlanStatus::Returned)
                        <div><dt class="text-xs text-muted">Catatan putusan</dt><dd class="text-ink">{{ $plan->decision_note }}</dd></div>
                    @endif
                </dl>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-bold text-ink">Catatan rencana</h2>
                @if ($canManage && $editable)
                    <form wire:submit="saveNotes" class="mt-3 space-y-3">
                        <flux:textarea wire:model="notes" rows="5" placeholder="Dasar penyusunan, mis. capaian tahun lalu dan masalah prioritas." aria-label="Catatan rencana" />
                        <flux:button type="submit" size="sm" variant="primary">Simpan catatan</flux:button>
                    </form>
                @else
                    <p class="mt-3 whitespace-pre-line text-sm text-ink-2">{{ $plan->notes ?: 'Tidak ada catatan.' }}</p>
                @endif
            </x-ui.card>
        </div>
    </div>

    @if ($canManage && $editable)
        <flux:modal name="plan-line" class="w-full max-w-2xl">
            <form wire:submit="saveLine" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $lineId ? 'Ubah baris kegiatan' : 'Tambah baris kegiatan' }}</h2>
                    <p class="text-sm text-muted">{{ $isRpk ? 'Baris RPK memakai satu tanggal pelaksanaan. Baris di luar RUK wajib diberi keterangan.' : 'Centang bulan-bulan pelaksanaan yang diusulkan.' }}</p>
                </div>
                @if ($isRpk && $rukLines->isNotEmpty())
                    <flux:select wire:model.live="lRukLine" label="Baris RUK asal">
                        <flux:select.option value="">— di luar RUK (kegiatan tambahan) —</flux:select.option>
                        @foreach ($rukLines as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endif
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="lKind" label="Jenis kegiatan">
                        @foreach ($program->activity_kinds as $kind)
                            <flux:select.option value="{{ $kind['code'] }}">{{ $kind['name'] }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="lName" label="Nama kegiatan" placeholder="mis. Penimbangan balita Posyandu Melati" />
                    <div class="sm:col-span-2"><flux:input wire:model="lObjective" label="Tujuan (opsional)" placeholder="mis. memantau pertumbuhan balita setiap bulan" /></div>
                    <div class="grid grid-cols-2 gap-2">
                        <flux:input wire:model="lTargetValue" label="Target" inputmode="decimal" placeholder="50" />
                        <flux:input wire:model="lTargetUnit" label="Satuan" placeholder="balita" />
                    </div>
                    <flux:input wire:model="lCost" label="Kebutuhan biaya (Rp)" inputmode="numeric" placeholder="mis. 400.000" />
                    <flux:select wire:model.live="lRegion" label="Desa/kelurahan">
                        <flux:select.option value="">— tidak terikat desa —</flux:select.option>
                        @foreach ($formRegions as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="lNetwork" label="Jejaring (Posyandu/Pustu)" :disabled="$formNetworks->isEmpty()">
                        <flux:select.option value="">— tanpa jejaring —</flux:select.option>
                        @foreach ($formNetworks as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="lLocation" label="Tempat lain (opsional)" placeholder="mis. Aula Puskesmas" />
                    <flux:select wire:model="lExecutor" label="Pelaksana">
                        <flux:select.option value="">— pilih pegawai —</flux:select.option>
                        @foreach ($formEmployees as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->name }} · {{ $option->position ?? $option->profession }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                @if ($isRpk)
                    <flux:input type="date" wire:model="lDate" label="Tanggal pelaksanaan" class="max-w-52" />
                @else
                    <div>
                        <div class="mb-2 text-sm font-medium text-ink">Bulan pelaksanaan</div>
                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-6">
                            @foreach (range(1, 12) as $m)
                                <flux:checkbox wire:model="lMonths" value="{{ $m }}" label="{{ \Carbon\Carbon::create(null, $m, 1)->translatedFormat('M') }}" />
                            @endforeach
                        </div>
                    </div>
                @endif
                <flux:textarea wire:model="lNotes" :label="$isRpk ? 'Keterangan (wajib bila di luar RUK)' : 'Keterangan (opsional)'" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan baris</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canApprove && $plan->status === \App\Enums\ActivityPlanStatus::Submitted)
        <flux:modal name="plan-decision" class="w-full max-w-lg">
            <form wire:submit="decide" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $decisionApprove ? 'Setujui '.$plan->plan_number : 'Kembalikan '.$plan->plan_number }}</h2>
                    <p class="text-sm text-muted">{{ $decisionApprove ? ($isRpk ? 'Setelah disetujui, baris RPK masuk kalender dan bisa dicatat pelaksanaannya.' : 'Setelah disetujui, Penanggung Jawab Program bisa menyusun RPK dari RUK ini.') : 'Tuliskan alasan agar Penanggung Jawab Program tahu apa yang perlu diperbaiki.' }}</p>
                </div>
                <flux:textarea wire:model="decisionNote" :label="$decisionApprove ? 'Catatan (opsional)' : 'Alasan dikembalikan'" rows="3" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" :variant="$decisionApprove ? 'primary' : 'danger'">{{ $decisionApprove ? 'Setujui' : 'Kembalikan' }}</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
