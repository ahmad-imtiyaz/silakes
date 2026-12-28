<div>
    <x-ui.page-header title="Rencana Anggaran" description="Unit Pemakai atau Bagian Keuangan menyusun usulan per pusat biaya dan tahun → Pemberi Persetujuan memutuskan → baris yang disetujui menjadi pagu. Pesanan logistik otomatis tercatat sebagai komitmen, lalu menjadi realisasi saat tagihannya dibayar.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.finance.budgets.print', [$workspace, 'tahun' => $year, 'pusat' => $center])" target="_blank">Cetak ringkasan</flux:button>
            @if ($canPropose)
                <flux:button variant="primary" icon="plus" :href="route('sim.finance.budget.create', $workspace)" wire:navigate>Susun usulan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
        <x-ui.stat label="Pagu {{ $year }}" :value="rupiah($summary->ceiling())" icon="building-library" hint="Usulan yang disetujui" />
        <x-ui.stat label="Komitmen pesanan" :value="rupiah($summary->commitment())" icon="shopping-cart" tone="warning" hint="Pesanan yang belum dibayar" />
        <x-ui.stat label="Realisasi" :value="rupiah($summary->realization())" icon="banknotes" tone="success" hint="Tagihan pemasok yang sudah dibayar" />
        <x-ui.stat label="Sisa anggaran" :value="rupiah($summary->remaining())" icon="scale" :tone="$summary->remaining() < 0 ? 'danger' : 'teal'" hint="Pagu − komitmen − realisasi" />
    </div>

    @if ($waiting > 0 && $canApprove)
        <div class="mb-5 flex items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-800">
            <flux:icon.bell-alert class="size-5 shrink-0" />
            <span>{{ $waiting }} usulan anggaran menunggu keputusan Anda. Buka tab <strong>Usulan anggaran</strong> dengan status <strong>Diajukan</strong>.</span>
        </div>
    @endif

    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (\App\Livewire\Simulation\Finance\BudgetIndex::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                    {{ $label }}
                </button>
            @endforeach
        </div>
        <div class="w-32">
            <flux:select wire:model.live="year" aria-label="Tahun anggaran">
                @foreach ($years as $option)
                    <flux:select.option value="{{ $option }}">{{ $option }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        <div class="w-64">
            <flux:select wire:model.live="center" aria-label="Pusat biaya">
                <flux:select.option value="">Semua pusat biaya</flux:select.option>
                @foreach ($centers as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        @if ($tab === 'usulan')
            <div class="w-44">
                <flux:select wire:model.live="status" aria-label="Status usulan">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach ($statuses as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($tab === 'ringkasan')
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Pagu, komitmen, realisasi, dan sisa per pusat biaya dan akun ({{ $year }})</h2>
                <p class="text-xs text-muted">Komitmen dihitung dari tanggal pesanan; realisasi dari tanggal pembayaran (bukti kas keluar). Nomor dokumen di bawah angka menunjukkan asal angkanya.</p>
            </div>
            @if ($summary->rows === [])
                <x-ui.empty-state title="Belum ada anggaran atau pesanan" description="Belum ada usulan yang disetujui dan belum ada pesanan pada tahun ini untuk pusat biaya yang dipilih." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Pusat biaya</th>
                                <th class="px-4 py-2.5">Akun</th>
                                <th class="px-4 py-2.5 text-right">Pagu</th>
                                <th class="px-4 py-2.5 text-right">Komitmen</th>
                                <th class="px-4 py-2.5 text-right">Realisasi</th>
                                <th class="px-4 py-2.5 text-right">Sisa</th>
                                <th class="px-5 py-2.5">Terpakai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($summary->rows as $row)
                                <tr wire:key="budget-row-{{ $row->costCenter?->id ?? 0 }}-{{ $row->account?->id ?? 0 }}" @class(['align-top', 'bg-danger-bg/40' => $row->isOverCeiling()])>
                                    <td class="min-w-40 px-5 py-3">
                                        <div class="font-medium text-ink">{{ $row->costCenter?->name ?? 'Pusat biaya belum dipasang' }}</div>
                                        <div class="font-mono text-xs text-muted">{{ $row->costCenter?->code ?? '–' }}</div>
                                    </td>
                                    <td class="min-w-40 px-4 py-3">
                                        <div class="text-ink">{{ $row->account?->name ?? 'Akun belum dipasang' }}</div>
                                        <div class="font-mono text-xs text-muted">{{ $row->account?->code ?? '–' }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="tabular-nums font-semibold text-ink">{{ rupiah($row->ceiling) }}</div>
                                        <div class="whitespace-nowrap font-mono text-[11px] text-muted">{{ implode(', ', $row->budgetNumbers) }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="tabular-nums text-ink-2">{{ rupiah($row->commitment) }}</div>
                                        <div class="whitespace-nowrap font-mono text-[11px] text-muted">{{ implode(', ', $row->orderNumbers) }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="tabular-nums text-ink-2">{{ rupiah($row->realization) }}</div>
                                        <div class="whitespace-nowrap font-mono text-[11px] text-muted">{{ implode(', ', $row->paymentNumbers) }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div @class(['tabular-nums font-semibold', 'text-danger-text' => $row->isOverCeiling(), 'text-primary-800' => ! $row->isOverCeiling()])>{{ rupiah($row->remaining()) }}</div>
                                        @if ($row->isOverCeiling())
                                            <x-ui.chip tone="danger">Melebihi pagu</x-ui.chip>
                                        @endif
                                    </td>
                                    <td class="min-w-36 px-5 py-3">
                                        @php($used = $row->usedPercent())
                                        @if ($used === null)
                                            <span class="text-xs text-muted">Tanpa pagu</span>
                                        @else
                                            <div class="h-2 w-full overflow-hidden rounded-full bg-primary-50" role="img" aria-label="Terpakai {{ $used }} persen">
                                                <div @class(['h-full rounded-full', 'bg-danger' => $used > 100, 'bg-primary' => $used <= 100]) style="width: {{ min(100, $used) }}%"></div>
                                            </div>
                                            <div class="mt-1 text-xs text-muted">{{ number_format($used, 1, ',', '.') }}%</div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-line bg-surface text-sm font-semibold">
                            <tr>
                                <td class="px-5 py-2.5" colspan="2">Jumlah</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah($summary->ceiling()) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah($summary->commitment()) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah($summary->realization()) }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah($summary->remaining()) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        @else
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Usulan anggaran {{ $year }}</h2>
            </div>
            @if ($budgets->isEmpty())
                <x-ui.empty-state title="Belum ada usulan" description="Usulan anggaran berisi baris belanja per akun: volume × harga satuan dan sumber dana. Usulan yang disetujui menjadi pagu." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Nomor</th><th class="px-4 py-2.5">Pusat biaya</th><th class="px-4 py-2.5 text-right">Baris</th><th class="px-4 py-2.5 text-right">Jumlah usulan</th><th class="px-4 py-2.5">Disusun</th><th class="px-4 py-2.5">Status</th><th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($budgets as $budget)
                                <tr wire:key="budget-{{ $budget->id }}">
                                    <td class="whitespace-nowrap px-5 py-3 font-mono font-semibold text-primary-800">{{ $budget->budget_number }}</td>
                                    <td class="px-4 py-3 text-ink">{{ $budget->costCenter->name }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums text-ink-2">{{ $budget->lines->count() }}</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums text-ink">{{ rupiah($budget->total()) }}</td>
                                    <td class="px-4 py-3 text-xs text-ink-2">
                                        {{ $budget->proposer?->name ?? 'Paket data' }}
                                        @if ($budget->proposer_sim_role)<br><span class="text-muted">{{ $roleLabels[$budget->proposer_sim_role] ?? $budget->proposer_sim_role }}</span>@endif
                                    </td>
                                    <td class="px-4 py-3"><x-ui.chip :tone="$budget->status->color()" dot>{{ $budget->status->label() }}</x-ui.chip></td>
                                    <td class="px-5 py-3 text-right">
                                        <flux:button size="sm" variant="outline" icon="arrow-right" :href="route('sim.finance.budget', [$workspace, $budget->id])" wire:navigate>Buka</flux:button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </x-ui.card>
</div>
