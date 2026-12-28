<div>
    <x-ui.page-header :title="$budget ? 'Usulan Anggaran '.$budget->budget_number : 'Susun Usulan Anggaran'" :back="route('sim.finance.budgets', [$workspace, 'tab' => 'usulan'])" back-label="Kembali ke Rencana Anggaran"
        :description="$budget ? $budget->costCenter->name.' · tahun anggaran '.$budget->fiscal_year : 'Usulan per pusat biaya dan tahun anggaran (dokumen Bu Arum: volume, harga satuan, sumber dana, serta persetujuan).'">
        <x-slot:actions>
            @if ($budget)
                <flux:button icon="printer" :href="route('sim.finance.budget.print', [$workspace, $budget->id])" target="_blank">Cetak usulan</flux:button>
            @endif
            @if ($canEdit)
                @if ($budget)
                    <flux:button variant="ghost" icon="trash" wire:click="delete" wire:confirm="Hapus draf {{ $budget->budget_number }}?">Hapus draf</flux:button>
                @endif
                <flux:button icon="check" wire:click="save">Simpan draf</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan usulan ini ke Pemberi Persetujuan? Setelah diajukan, usulan tidak bisa diubah.">Ajukan</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openReject">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openApprove">Setujui</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        @if ($budget)
            <x-ui.chip :tone="$budget->status->color()" dot>{{ $budget->status->label() }}</x-ui.chip>
        @else
            <x-ui.chip tone="gray" dot>Baru</x-ui.chip>
        @endif
        <span>{{ $nextStep }}</span>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            @if ($canEdit)
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="costCenter" label="Pusat biaya">
                        <flux:select.option value="">— pilih pusat biaya —</flux:select.option>
                        @foreach ($centers as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="fiscalYear" label="Tahun anggaran">
                        @foreach ($yearOptions as $option)
                            <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <div class="mt-4"><flux:textarea wire:model="notes" label="Catatan / dasar usulan (opsional)" rows="2" /></div>
            @else
                <dl class="grid gap-4 text-sm sm:grid-cols-3">
                    <div><dt class="text-xs text-muted">Pusat biaya</dt><dd class="font-semibold text-ink">{{ $budget->costCenter->label() }}</dd></div>
                    <div><dt class="text-xs text-muted">Tahun anggaran</dt><dd class="font-semibold text-ink">{{ $budget->fiscal_year }}</dd></div>
                    <div><dt class="text-xs text-muted">Jumlah usulan</dt><dd class="font-semibold text-primary-800">{{ rupiah($budget->total()) }}</dd></div>
                </dl>
                @if ($budget->notes)<p class="mt-3 text-sm text-ink-2">Catatan: {{ $budget->notes }}</p>@endif
            @endif
        </x-ui.card>
        <x-ui.card>
            <dl class="space-y-2 text-sm">
                @if ($budget)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Disusun</dt><dd class="text-right text-ink-2">{{ $budget->proposer?->name ?? 'Paket data' }}@if ($proposerRole)<br><span class="text-xs text-muted">{{ $proposerRole }}</span>@endif</dd></div>
                    @if ($budget->submitted_at)
                        <div class="flex justify-between gap-3"><dt class="text-muted">Diajukan</dt><dd class="text-ink-2">{{ $budget->submitted_at->translatedFormat('d M Y H:i') }}</dd></div>
                    @endif
                    @if ($budget->decided_at)
                        <div class="flex justify-between gap-3"><dt class="text-muted">{{ $budget->status === \App\Enums\BudgetStatus::Rejected ? 'Ditolak' : 'Disetujui' }}</dt><dd class="text-right text-ink-2">{{ $budget->decider?->name ?? 'Paket data' }}<br><span class="text-xs text-muted">{{ $budget->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                        @if ($budget->decision_note)<div class="rounded-lg bg-surface p-2 text-xs text-ink-2">Catatan keputusan: {{ $budget->decision_note }}</div>@endif
                    @endif
                @else
                    <div class="flex justify-between gap-3"><dt class="text-muted">Perkiraan jumlah</dt><dd class="font-semibold text-primary-800">{{ rupiah($draftTotal) }}</dd></div>
                    <p class="text-xs text-muted">Jumlah tiap baris = volume × harga satuan. Baris memakai akun belanja/beban.</p>
                @endif
            </dl>
        </x-ui.card>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
            <h2 class="text-base font-extrabold text-primary-900">Baris usulan</h2>
            @if ($canEdit)
                <flux:button size="sm" icon="plus" wire:click="addLine">Tambah baris</flux:button>
            @endif
        </div>
        @if ($canEdit)
            <div class="divide-y divide-line">
                @foreach ($lines as $index => $line)
                    <div wire:key="budget-line-{{ $index }}" class="grid gap-3 px-5 py-4 md:grid-cols-12">
                        <div class="md:col-span-4">
                            <flux:select wire:model="lines.{{ $index }}.sim_account_id" size="sm" label="Akun belanja (baris {{ $index + 1 }})">
                                <flux:select.option value="">— pilih akun —</flux:select.option>
                                @foreach ($accounts as $option)
                                    <flux:select.option value="{{ $option->id }}">{{ $option->label() }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <div class="md:col-span-5"><flux:input wire:model="lines.{{ $index }}.description" size="sm" label="Uraian" placeholder="mis. Belanja BMHP rutin" /></div>
                        <div class="md:col-span-3">
                            <flux:select wire:model="lines.{{ $index }}.funding_source" size="sm" label="Sumber dana">
                                @foreach ($fundingSources as $option)
                                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                                @endforeach
                            </flux:select>
                        </div>
                        <div class="md:col-span-2"><flux:input wire:model.live.debounce.500ms="lines.{{ $index }}.volume" type="number" min="0" step="0.01" size="sm" label="Volume" /></div>
                        <div class="md:col-span-2"><flux:input wire:model="lines.{{ $index }}.unit" size="sm" label="Satuan" /></div>
                        <div class="md:col-span-3"><flux:input wire:model.live.debounce.500ms="lines.{{ $index }}.unit_price" type="number" min="0" step="0.01" size="sm" label="Harga satuan (Rp)" /></div>
                        <div class="flex items-end justify-between gap-3 md:col-span-5">
                            <div>
                                <div class="text-xs text-muted">Jumlah = volume × harga satuan</div>
                                <div class="text-base font-semibold tabular-nums text-ink">{{ rupiah((float) ($line['volume'] ?: 0) * (float) ($line['unit_price'] ?: 0)) }}</div>
                            </div>
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="removeLine({{ $index }})">Hapus baris</flux:button>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="flex items-center justify-end gap-6 border-t-2 border-line bg-surface px-5 py-3 text-sm font-semibold">
                <span>Jumlah usulan</span>
                <span class="tabular-nums">{{ rupiah($draftTotal) }}</span>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">Akun</th><th class="px-4 py-2.5">Uraian</th><th class="px-4 py-2.5 text-right">Volume</th><th class="px-4 py-2.5 text-right">Harga satuan</th><th class="px-4 py-2.5">Sumber dana</th><th class="px-5 py-2.5 text-right">Jumlah</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($budget->lines as $line)
                            <tr wire:key="budget-line-ro-{{ $line->id }}">
                                <td class="px-5 py-3"><div class="text-ink">{{ $line->account->name }}</div><div class="font-mono text-xs text-muted">{{ $line->account->code }}</div></td>
                                <td class="px-4 py-3 text-ink-2">{{ $line->description }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink-2">{{ number_format((float) $line->volume, (float) $line->volume == (int) $line->volume ? 0 : 2, ',', '.') }} {{ $line->unit }}</td>
                                <td class="px-4 py-3 text-right tabular-nums text-ink-2">{{ rupiah($line->unit_price) }}</td>
                                <td class="px-4 py-3 text-ink-2">{{ $line->funding_source->label() }}</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-ink">{{ rupiah($line->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-line bg-surface font-semibold">
                        <tr><td colspan="5" class="px-5 py-2.5 text-right">Jumlah usulan</td><td class="px-5 py-2.5 text-right tabular-nums">{{ rupiah($budget->total()) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-ui.card>

    @if ($context !== null)
        <x-ui.card padding="p-0" class="mt-6 overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Posisi anggaran {{ $budget->costCenter->name }} tahun {{ $budget->fiscal_year }}</h2>
                <p class="text-xs text-muted">Pagu hanya menghitung usulan yang sudah disetujui.</p>
            </div>
            @if ($context === [])
                <p class="px-5 py-4 text-sm text-muted">Belum ada pagu, komitmen, atau realisasi untuk pusat biaya ini pada tahun tersebut.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Akun</th><th class="px-4 py-2.5 text-right">Pagu</th><th class="px-4 py-2.5 text-right">Komitmen</th><th class="px-4 py-2.5 text-right">Realisasi</th><th class="px-5 py-2.5 text-right">Sisa</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($context as $row)
                                <tr wire:key="context-{{ $row->account?->id ?? 0 }}">
                                    <td class="px-5 py-2.5 text-ink">{{ $row->account?->label() ?? 'Akun belum dipasang' }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah($row->ceiling) }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah($row->commitment) }}</td>
                                    <td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah($row->realization) }}</td>
                                    <td @class(['px-5 py-2.5 text-right tabular-nums font-semibold', 'text-danger-text' => $row->isOverCeiling()])>{{ rupiah($row->remaining()) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @endif

    @if ($canDecide)
        <flux:modal name="approve-budget" class="w-full max-w-md">
            <form wire:submit="approve" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Setujui usulan {{ $budget->budget_number }}</h2>
                    <p class="text-sm text-muted">Baris usulan senilai {{ rupiah($budget->total()) }} menjadi pagu {{ $budget->costCenter->name }} tahun {{ $budget->fiscal_year }}.</p>
                </div>
                <flux:textarea wire:model="decisionNote" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Setujui</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="reject-budget" class="w-full max-w-md">
            <form wire:submit="reject" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Tolak usulan {{ $budget->budget_number }}</h2>
                <flux:textarea wire:model="decisionNote" label="Alasan penolakan" rows="3" placeholder="mis. Volume belum didukung data pemakaian" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Tolak usulan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
