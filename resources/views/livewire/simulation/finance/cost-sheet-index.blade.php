<div>
    <x-ui.page-header title="Biaya Layanan & Unit" description="Bagian Keuangan menyusun lembar biaya per pusat biaya, jenis layanan, dan bulan: biaya langsung + alokasi biaya bersama, dibagi volume layanan, lalu dibandingkan dengan tarif. Inti pelajarannya: tarif yang ditagihkan ke pasien tidak sama dengan biaya yang dikeluarkan rumah sakit.">
        <x-slot:actions>
            @if ($canManage)
                <flux:button variant="primary" icon="plus" :href="route('sim.finance.cost.create', $workspace)" wire:navigate>Susun lembar biaya</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Lembar biaya final" :value="$stats['final']" icon="document-check" tone="success" />
        <x-ui.stat label="Draf" :value="$stats['draft']" icon="pencil-square" tone="warning" />
        <x-ui.stat label="Tarif di bawah biaya" :value="$stats['below']" icon="arrow-trending-down" tone="danger" hint="Lembar final dengan selisih tarif negatif" />
    </div>

    @if ($case !== null && $case->service !== null)
        <x-ui.card class="mb-6 border-primary-200 bg-primary-50/40">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <flux:icon.academic-cap class="size-5 text-primary" />
                        <h2 class="text-base font-extrabold text-primary-900">Kasus latihan dari paket data</h2>
                    </div>
                    <p class="mt-1 text-sm text-ink-2">
                        Hitung biaya <strong>{{ $case->service->name }}</strong> di pusat biaya <strong>{{ $case->center?->name ?? '–' }}</strong>
                        untuk <strong>{{ $case->period->translatedFormat('F Y') }}</strong>, lalu bandingkan dengan tarifnya.
                    </p>
                    <div class="mt-3 grid gap-4 text-sm md:grid-cols-3">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-muted">Biaya langsung</div>
                            <ul class="mt-1 space-y-0.5 text-ink-2">
                                @foreach ($case->direct as $line)
                                    <li>{{ $line['description'] }}: <span class="font-semibold text-ink">{{ rupiah($line['amount']) }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-muted">Biaya bersama</div>
                            <ul class="mt-1 space-y-0.5 text-ink-2">
                                @foreach ($case->shared as $line)
                                    <li>{{ $line['description'] }}: <span class="font-semibold text-ink">{{ rupiah($line['amount']) }}</span>
                                        <span class="block text-xs text-muted">Dasar alokasi {{ mb_strtolower($line['allocation_base']) }}: {{ $case->center?->name }} {{ (float) $line['base_value'] == (int) $line['base_value'] ? (int) $line['base_value'] : $line['base_value'] }} dari {{ (float) $line['base_total'] == (int) $line['base_total'] ? (int) $line['base_total'] : $line['base_total'] }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-muted">Volume layanan</div>
                            <p class="mt-1 text-ink-2"><span class="font-semibold text-ink">{{ $case->volume }}</span> layanan · {{ $case->volumeNote }}</p>
                        </div>
                    </div>
                </div>
                @if ($canManage)
                    <flux:button icon="document-duplicate" :href="route('sim.finance.cost.create', [$workspace, 'kasus' => 1])" wire:navigate>Susun dari kasus latihan</flux:button>
                @endif
            </div>
        </x-ui.card>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="w-44">
            <flux:select wire:model.live="status" aria-label="Status lembar biaya">
                <flux:select.option value="">Semua status</flux:select.option>
                @foreach ($statuses as $option)
                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($sheets->isEmpty())
            <x-ui.empty-state image="kosong-data" title="Belum ada lembar biaya" description="Susun lembar biaya untuk satu jenis layanan dan satu bulan. Kasus latihan di atas bisa dipakai sebagai awal." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Lembar biaya</th>
                            <th class="px-4 py-2.5">Layanan &amp; pusat biaya</th>
                            <th class="px-4 py-2.5 text-right">Volume</th>
                            <th class="px-4 py-2.5 text-right">Biaya per layanan</th>
                            <th class="px-4 py-2.5 text-right">Tarif</th>
                            <th class="px-4 py-2.5 text-right">Selisih</th>
                            <th class="px-5 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($sheets as $sheet)
                            @php($result = $results[$sheet->id])
                            <tr wire:key="sheet-{{ $sheet->id }}" class="hover:bg-surface/60">
                                <td class="px-5 py-3">
                                    <a href="{{ route('sim.finance.cost', [$workspace, $sheet->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $sheet->sheet_number }}</a>
                                    <div class="text-xs text-muted">{{ $sheet->period_start->translatedFormat('F Y') }}</div>
                                </td>
                                <td class="px-4 py-3"><div class="text-ink">{{ $sheet->serviceType->name }}</div><div class="text-xs text-muted">{{ $sheet->costCenter->label() }}</div></td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $sheet->volume ?? '–' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-ink">{{ $result->unitCost() !== null ? rupiah($result->unitCost()) : '–' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $result->tariff !== null ? rupiah($result->tariff) : '–' }}</td>
                                <td @class(['whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums', 'text-danger-text' => ($result->difference() ?? 0) < 0, 'text-success-text' => ($result->difference() ?? 0) > 0])>{{ $result->difference() !== null ? rupiah($result->difference()) : '–' }}</td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$sheet->status->color()" dot>{{ $sheet->status->label() }}</x-ui.chip></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</div>
