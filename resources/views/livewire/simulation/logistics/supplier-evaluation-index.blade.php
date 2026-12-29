<div>
    <x-ui.page-header title="Evaluasi Pemasok" description="Nilai pemasok dihitung dari transaksi: ketepatan waktu & jumlah dari pesanan dan penerimaan, mutu dari barang yang lolos pemeriksaan, harga dari pencocokan tagihan pemasok. Petugas Pengadaan menyusun → Pemberi Persetujuan memutuskan.">
        <x-slot:actions>
            @if ($canManage)
                <flux:button variant="primary" icon="plus" wire:click="openForm">Susun evaluasi</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <x-ui.card class="mb-6">
        <div class="flex flex-wrap items-start gap-6">
            <div class="min-w-0 flex-1">
                <h2 class="mb-2 text-base font-extrabold text-primary-900">Kriteria dan bobot</h2>
                <div class="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
                    @foreach (\App\Simulation\Logistics\SupplierEvaluator::LABELS as $key => $label)
                        <div class="rounded-xl bg-surface p-3 text-sm">
                            <div class="flex items-center justify-between gap-2"><span class="font-mono text-xs font-semibold text-primary-700">{{ $key }}</span><span class="text-xs text-muted">bobot {{ $settings->weights[$key] }}</span></div>
                            <div class="font-semibold text-ink">{{ $label }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="w-full text-sm text-ink-2 lg:w-80">
                <p><strong>Nilai</strong> = Σ (persentase × bobot) ÷ Σ bobot kriteria yang punya data. Kriteria tanpa data tidak dihitung.</p>
                <p class="mt-2"><strong>Kategori</strong>: Baik ≥ {{ angka($settings->goodThreshold) }} · Cukup ≥ {{ angka($settings->fairThreshold) }} · Kurang di bawahnya.</p>
            </div>
        </div>
    </x-ui.card>

    <h2 class="mb-3 text-lg font-extrabold text-primary-900">Pratinjau {{ $settings->defaultPeriodDays }} hari terakhir</h2>
    <p class="-mt-2 mb-4 text-sm text-muted">{{ $previewStart->translatedFormat('d M Y') }} – {{ today()->translatedFormat('d M Y') }}. Angka ini belum tersimpan; susun lembar evaluasi untuk mencatat dan mengajukannya.</p>
    <div class="mb-8 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($previews as $preview)
            <x-ui.card wire:key="preview-{{ $preview['supplier']->id }}">
                <div class="mb-3 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-semibold text-ink">{{ $preview['supplier']->name }}</div>
                        <div class="text-xs text-muted"><span class="font-mono">{{ $preview['supplier']->code }}</span> · waktu tunggu {{ $preview['supplier']->lead_time_days }} hari</div>
                    </div>
                    @if ($preview['result']->rating)
                        <x-ui.chip :tone="$preview['result']->rating->color()" dot>{{ $preview['result']->rating->label() }}</x-ui.chip>
                    @endif
                </div>
                <div class="mb-3 flex items-end gap-2">
                    <div class="text-3xl font-extrabold tabular-nums text-primary-800">{{ $preview['result']->score === null ? '–' : angka($preview['result']->score, 2) }}</div>
                    <div class="pb-1 text-xs text-muted">{{ $preview['result']->score === null ? 'belum ada transaksi' : 'dari 100' }}</div>
                </div>
                <dl class="grid grid-cols-4 gap-2 text-center text-xs">
                    @foreach ($preview['result']->criteria as $criterion)
                        <div @class(['rounded-lg p-2', 'bg-surface' => $criterion['included'], 'bg-white ring-1 ring-line' => ! $criterion['included']])>
                            <dt class="font-mono text-muted">{{ $criterion['key'] }}</dt>
                            <dd class="font-semibold tabular-nums text-ink">{{ $criterion['percent'] === null ? '–' : angka($criterion['percent'], 1).'%' }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3 text-xs text-muted">
                    <span>
                        @if ($preview['latest'])
                            Terakhir disetujui: <a class="font-semibold text-primary-700 underline" href="{{ route('sim.logistics.evaluation', [$workspace, $preview['latest']->id]) }}" wire:navigate>{{ $preview['latest']->evaluation_number }}</a> ({{ $preview['latest']->rating?->label() }})
                        @else
                            Belum ada evaluasi disetujui
                        @endif
                    </span>
                    @if ($canManage)
                        <flux:button size="sm" variant="ghost" icon="clipboard-document-check" wire:click="openForm({{ $preview['supplier']->id }})">Susun</flux:button>
                    @endif
                </div>
            </x-ui.card>
        @endforeach
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-extrabold text-primary-900">Lembar evaluasi</h2>
        <div class="w-48">
            <flux:select wire:model.live="status" aria-label="Status evaluasi">
                <flux:select.option value="">Semua status</flux:select.option>
                @foreach ($statuses as $option)
                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($evaluations->isEmpty())
            <x-ui.empty-state title="Belum ada lembar evaluasi" description="Petugas Pengadaan menyusun evaluasi per pemasok untuk satu periode. Nilai dihitung otomatis dari pesanan, penerimaan, dan tagihan pemasok." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">No. evaluasi</th>
                            <th class="px-5 py-2.5">Pemasok</th>
                            <th class="px-5 py-2.5">Periode</th>
                            <th class="px-5 py-2.5 text-right">Nilai</th>
                            <th class="px-5 py-2.5">Rekomendasi</th>
                            <th class="px-5 py-2.5">Status</th>
                            <th class="px-5 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($evaluations as $evaluation)
                            <tr wire:key="evaluation-{{ $evaluation->id }}" class="align-top">
                                <td class="px-5 py-3"><div class="font-mono font-semibold text-primary-800">{{ $evaluation->evaluation_number }}</div><div class="text-xs text-muted">{{ $evaluation->preparer?->name ?? '–' }}</div></td>
                                <td class="px-5 py-3 font-semibold text-ink">{{ $evaluation->supplier->name }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $evaluation->period_start->translatedFormat('d M Y') }} – {{ $evaluation->period_end->translatedFormat('d M Y') }}</td>
                                <td class="px-5 py-3 text-right">
                                    <div class="tabular-nums font-semibold text-ink">{{ $evaluation->score === null ? '–' : angka((float) $evaluation->score, 2) }}</div>
                                    @if ($evaluation->rating)<x-ui.chip :tone="$evaluation->rating->color()">{{ $evaluation->rating->label() }}</x-ui.chip>@endif
                                </td>
                                <td class="px-5 py-3 text-ink-2">{{ $evaluation->recommendation?->label() ?? '–' }}</td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$evaluation->status->color()" dot>{{ $evaluation->status->label() }}</x-ui.chip></td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.evaluation.print', [$workspace, $evaluation->id])" target="_blank" aria-label="Cetak evaluasi {{ $evaluation->evaluation_number }}" />
                                    <flux:button size="sm" variant="ghost" icon-trailing="chevron-right" :href="route('sim.logistics.evaluation', [$workspace, $evaluation->id])" wire:navigate>Buka</flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $evaluations->links() }}</div>
        @endif
    </x-ui.card>

    @if ($canManage)
        <flux:modal name="evaluation-form" class="w-full max-w-lg">
            <form wire:submit="prepare" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Susun evaluasi pemasok</h2>
                    <p class="text-sm text-muted">Kriteria E-1–E-4 dihitung dari transaksi pemasok pada periode ini. Periode paling panjang satu tahun dan berakhir paling lambat hari ini.</p>
                </div>
                <flux:select wire:model="formSupplier" label="Pemasok">
                    @foreach ($suppliers as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->code }} · {{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="grid grid-cols-2 gap-4">
                    <flux:input type="date" wire:model="formStart" label="Awal periode" />
                    <flux:input type="date" wire:model="formEnd" label="Akhir periode" :max="today()->toDateString()" />
                </div>
                <flux:textarea wire:model="formNotes" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="calculator">Hitung evaluasi</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
