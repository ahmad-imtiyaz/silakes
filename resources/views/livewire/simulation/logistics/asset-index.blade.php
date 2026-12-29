<div>
    <x-ui.page-header title="Aset & Penyusutan" description="Aset tetap terbentuk dari penerimaan barang aset (satu aset per unit barang). Petugas Gudang Umum menempatkan dan memutasi aset, mengajukan penghapusan; Pemberi Persetujuan memutuskan; Bagian Keuangan menetapkan penyusutan bulanan yang dipakai lembar biaya U-05B.">
        <x-slot:actions>
            <flux:button icon="qr-code" :href="route('sim.logistics.labels.assets', [$workspace, 'lokasi' => $location, 'kelompok' => $group, 'status' => $status])" target="_blank">Cetak label aset</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Aset aktif" :value="angka($totals['count'])" icon="building-office" :hint="$totals['in_storage'].' masih di gudang'" />
        <x-ui.stat label="Harga perolehan" :value="rupiah($totals['cost'])" icon="banknotes" tone="sky" hint="Aset yang belum dihapus" />
        <x-ui.stat label="Nilai buku" :value="rupiah($totals['book'])" icon="chart-bar" tone="teal" hint="Sesudah penyusutan sampai bulan lalu" />
        <x-ui.stat label="Penghapusan menunggu" :value="angka($totals['pending'])" icon="trash" :tone="$totals['pending'] > 0 ? 'warning' : 'primary'" hint="Diputuskan Pemberi Persetujuan" />
    </div>

    <div class="mb-6 inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['inline-flex min-h-9 items-center gap-2 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                {{ $label }}
                @if ($key === 'penghapusan' && $totals['pending'] > 0)
                    <span @class(['rounded-full px-1.5 text-xs tabular-nums', 'bg-white/20' => $tab === $key, 'bg-warning-bg text-warning-text' => $tab !== $key])>{{ $totals['pending'] }}</span>
                @endif
            </button>
        @endforeach
    </div>

    @if ($tab === 'register')
        <div class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="Cari nomor, nama, nomor seri" aria-label="Cari aset" />
            <flux:select wire:model.live="location" aria-label="Lokasi">
                <flux:select.option value="">Semua lokasi</flux:select.option>
                @foreach ($locations as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="group" aria-label="Kelompok aset">
                <flux:select.option value="">Semua kelompok</flux:select.option>
                @foreach ($groups as $option)
                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:select wire:model.live="status" aria-label="Status aset">
                <flux:select.option value="">Belum dihapus</flux:select.option>
                @foreach ($statuses as $option)
                    <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($assets->isEmpty())
                <x-ui.empty-state title="Tidak ada aset" description="Aset baru terbentuk saat Petugas Gudang Umum menerima barang aset dari pesanan (mis. kursi roda PO-0003)." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">No. aset</th>
                                <th class="px-5 py-2.5">Nama</th>
                                <th class="px-5 py-2.5">Lokasi</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5">Perolehan</th>
                                <th class="px-5 py-2.5 text-right">Harga perolehan</th>
                                <th class="px-5 py-2.5 text-right">Nilai buku</th>
                                <th class="px-5 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($assets as $asset)
                                <tr wire:key="asset-{{ $asset->id }}" class="align-top">
                                    <td class="whitespace-nowrap px-5 py-3 font-mono font-semibold text-primary-800">{{ $asset->asset_number }}</td>
                                    <td class="px-5 py-3">
                                        <div class="font-semibold text-ink">{{ $asset->name }}</div>
                                        <div class="text-xs text-muted">{{ $asset->asset_group->label() }}@if ($asset->serial_number) · SN {{ $asset->serial_number }}@endif</div>
                                    </td>
                                    <td class="px-5 py-3 text-ink-2">{{ $asset->location->name ?? '–' }}</td>
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            <x-ui.chip :tone="$asset->status->color()" dot>{{ $asset->status->label() }}</x-ui.chip>
                                            @if ($asset->condition !== \App\Enums\AssetCondition::Good)
                                                <x-ui.chip :tone="$asset->condition->color()">{{ $asset->condition->label() }}</x-ui.chip>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $asset->acquired_on->translatedFormat('d M Y') }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ rupiah((float) $asset->acquisition_cost) }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums font-semibold text-ink">{{ $asset->isDisposed() ? '–' : rupiah(\App\Simulation\Logistics\DepreciationSchedule::bookValue($asset)) }}</td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <flux:button size="sm" variant="ghost" icon-trailing="chevron-right" :href="route('sim.logistics.asset', [$workspace, $asset->id])" wire:navigate>Buka</flux:button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $assets->links() }}</div>
            @endif
        </x-ui.card>
    @elseif ($tab === 'mutasi')
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($movements->isEmpty())
                <x-ui.empty-state title="Belum ada mutasi" description="Mutasi tercatat saat aset ditempatkan dari gudang ke unit, dipindah antarunit, atau dikembalikan ke gudang. Buka aset di Register lalu pilih Mutasi." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">No. mutasi</th><th class="px-5 py-2.5">Aset</th><th class="px-5 py-2.5">Dari → ke</th><th class="px-5 py-2.5">Tanggal</th><th class="px-5 py-2.5">Alasan</th><th class="px-5 py-2.5"></th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($movements as $movement)
                                <tr wire:key="movement-{{ $movement->id }}" class="align-top">
                                    <td class="px-5 py-3"><div class="font-mono font-semibold text-primary-800">{{ $movement->movement_number }}</div><div class="text-xs text-muted">{{ $movement->mover?->name ?? '–' }}</div></td>
                                    <td class="px-5 py-3"><a class="font-semibold text-primary-700 hover:underline" href="{{ route('sim.logistics.asset', [$workspace, $movement->asset->id]) }}" wire:navigate>{{ $movement->asset->asset_number }}</a><div class="text-xs text-muted">{{ $movement->asset->name }}</div></td>
                                    <td class="px-5 py-3 text-ink-2">{{ $movement->fromLocation->name ?? '–' }} → <span class="font-semibold text-ink">{{ $movement->toLocation->name ?? '–' }}</span></td>
                                    <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $movement->moved_at->translatedFormat('d M Y H.i') }}</td>
                                    <td class="px-5 py-3 text-ink-2">{{ $movement->reason }}</td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.asset.movement.print', [$workspace, $movement->id])" target="_blank">Berita acara</flux:button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $movements->links() }}</div>
            @endif
        </x-ui.card>
    @elseif ($tab === 'penghapusan')
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($disposals->isEmpty())
                <x-ui.empty-state title="Belum ada pengajuan penghapusan" description="Petugas Gudang Umum mengajukan penghapusan dari halaman aset (rusak berat, hilang, atau usang). Pemberi Persetujuan memutuskan." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">No.</th><th class="px-5 py-2.5">Aset</th><th class="px-5 py-2.5">Alasan</th><th class="px-5 py-2.5">Diajukan</th><th class="px-5 py-2.5 text-right">Nilai buku dihapus</th><th class="px-5 py-2.5">Status</th><th class="px-5 py-2.5"></th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($disposals as $disposal)
                                <tr wire:key="disposal-{{ $disposal->id }}" class="align-top">
                                    <td class="px-5 py-3 font-mono font-semibold text-primary-800">{{ $disposal->disposal_number }}</td>
                                    <td class="px-5 py-3"><a class="font-semibold text-primary-700 hover:underline" href="{{ route('sim.logistics.asset', [$workspace, $disposal->asset->id]) }}" wire:navigate>{{ $disposal->asset->asset_number }}</a><div class="text-xs text-muted">{{ $disposal->asset->name }} · {{ $disposal->asset->location->name ?? '–' }}</div></td>
                                    <td class="px-5 py-3"><div class="font-semibold text-ink">{{ $disposal->reason->label() }}</div><div class="max-w-xs text-xs text-ink-2">{{ $disposal->explanation }}</div></td>
                                    <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $disposal->requested_at->translatedFormat('d M Y') }}<div class="text-xs text-muted">{{ $disposal->requester?->name ?? '–' }}</div></td>
                                    <td class="px-5 py-3 text-right tabular-nums">{{ $disposal->book_value !== null ? rupiah((float) $disposal->book_value) : '–' }}</td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$disposal->status->color()" dot>{{ $disposal->status->label() }}</x-ui.chip></td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        @if ($disposal->status === \App\Enums\AssetDisposalStatus::Approved)
                                            <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.asset.disposal.print', [$workspace, $disposal->id])" target="_blank">Berita acara</flux:button>
                                        @endif
                                        <flux:button size="sm" :variant="$canApprove && $disposal->status === \App\Enums\AssetDisposalStatus::Submitted ? 'primary' : 'ghost'" icon-trailing="chevron-right" :href="route('sim.logistics.asset', [$workspace, $disposal->asset->id])" wire:navigate>{{ $canApprove && $disposal->status === \App\Enums\AssetDisposalStatus::Submitted ? 'Putuskan' : 'Buka' }}</flux:button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $disposals->links() }}</div>
            @endif
        </x-ui.card>
    @else
        <x-ui.card class="mb-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-2xl text-sm text-ink-2">
                    <p><strong>Garis lurus</strong>: penyusutan per bulan = (harga perolehan − nilai sisa) ÷ umur manfaat (bulan). Mulai bulan setelah bulan perolehan, berhenti saat nilai buku = nilai sisa atau sesudah bulan penghapusan.</p>
                    <p class="mt-1 text-xs text-muted">Contoh: tensimeter Rp1.200.000, nilai sisa Rp0, umur 60 bulan → Rp20.000 per bulan. Pusat biaya diambil dari lokasi aset saat ditetapkan.</p>
                </div>
                <div class="flex flex-wrap items-end gap-2">
                    <flux:select wire:model.live="month" label="Bulan" class="w-44">
                        @foreach ($months as $option)
                            <flux:select.option value="{{ $option->format('Y-m') }}">{{ $option->translatedFormat('F Y') }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:button icon="printer" :href="route('sim.logistics.depreciation.print', [$workspace, 'bulan' => $selectedMonth->format('Y-m')])" target="_blank">Cetak</flux:button>
                    <flux:dropdown>
                        <flux:button icon="arrow-down-tray" icon-trailing="chevron-down">Ekspor</flux:button>
                        <flux:menu>
                            <flux:menu.item :href="route('sim.logistics.depreciation.export', [$workspace, 'xlsx', 'bulan' => $selectedMonth->format('Y-m')])">Excel (.xlsx)</flux:menu.item>
                            <flux:menu.item :href="route('sim.logistics.depreciation.export', [$workspace, 'csv', 'bulan' => $selectedMonth->format('Y-m')])">CSV (.csv)</flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </div>
        </x-ui.card>

        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
            @if ($report['run'])
                <x-ui.chip tone="success" dot>Ditetapkan</x-ui.chip>
                <span><span class="font-mono font-semibold">{{ $report['run']->run_number }}</span> oleh {{ $report['run']->poster?->name ?? '–' }} pada {{ $report['run']->posted_at?->translatedFormat('d M Y H.i') }}. Angka dibekukan dan bisa ditarik ke lembar biaya U-05B (<em>Tarik penyusutan</em>).</span>
            @elseif (! $isPast)
                <x-ui.chip tone="gray">Pratinjau</x-ui.chip>
                <span>Bulan berjalan belum bisa ditetapkan. Penetapan dilakukan setelah bulan berakhir.</span>
            @else
                <x-ui.chip tone="warning" dot>Belum ditetapkan</x-ui.chip>
                <span class="flex-1">Pratinjau dari jadwal garis lurus. {{ $canPost ? 'Periksa daftar lalu tetapkan.' : 'Bagian Keuangan yang menetapkan.' }}</span>
                @if ($canPost && $report['lines'] !== [])
                    <flux:button variant="primary" size="sm" icon="check-badge" wire:click="post" wire:confirm="Tetapkan penyusutan {{ $selectedMonth->translatedFormat('F Y') }} sebesar {{ rupiah($report['total']) }}? Angka akan dibekukan.">Tetapkan penyusutan</flux:button>
                @endif
            @endif
        </div>

        <div class="mb-6 grid gap-6 xl:grid-cols-3">
            <x-ui.card padding="p-0" class="overflow-hidden xl:col-span-2">
                <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
                <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">Daftar penyusutan {{ $selectedMonth->translatedFormat('F Y') }}</h2>
                    <div class="text-sm font-semibold tabular-nums text-primary-800">{{ rupiah($report['total']) }}</div>
                </div>
                @if ($report['lines'] === [])
                    <p class="px-5 py-6 text-center text-sm text-muted">Tidak ada aset yang disusutkan pada bulan ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Aset</th><th class="px-5 py-2.5">Pusat biaya</th><th class="px-5 py-2.5 text-right">Bulan ke-</th><th class="px-5 py-2.5 text-right">Penyusutan</th><th class="px-5 py-2.5 text-right">Akumulasi</th><th class="px-5 py-2.5 text-right">Nilai buku</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($report['lines'] as $line)
                                    <tr wire:key="dep-{{ $line['asset_id'] }}">
                                        <td class="px-5 py-2.5"><a class="font-mono font-semibold text-primary-700 hover:underline" href="{{ route('sim.logistics.asset', [$workspace, $line['asset_id']]) }}" wire:navigate>{{ $line['asset_number'] }}</a><div class="text-xs text-muted">{{ $line['name'] }} · {{ $line['location'] }}</div></td>
                                        <td class="px-5 py-2.5 text-ink-2"><span class="font-mono text-xs">{{ $line['center_code'] }}</span> {{ $line['center_name'] }}</td>
                                        <td class="px-5 py-2.5 text-right tabular-nums text-ink-2">{{ $line['month_number'] }}/{{ $line['life'] }}</td>
                                        <td class="px-5 py-2.5 text-right tabular-nums font-semibold text-ink">{{ rupiah($line['amount']) }}</td>
                                        <td class="px-5 py-2.5 text-right tabular-nums text-ink-2">{{ rupiah($line['accumulated']) }}</td>
                                        <td class="px-5 py-2.5 text-right tabular-nums text-ink-2">{{ rupiah($line['book_value']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            <div class="space-y-6">
                <x-ui.card>
                    <h2 class="mb-3 text-base font-extrabold text-primary-900">Per pusat biaya</h2>
                    @if ($report['centers'] === [])
                        <p class="text-sm text-muted">Belum ada.</p>
                    @else
                        <x-chart.bars :items="array_map(fn ($c) => ['label' => $c['code'].' '.$c['name'], 'value' => $c['amount'], 'display' => rupiah($c['amount']), 'hint' => $c['count'].' aset'], $report['centers'])" />
                    @endif
                </x-ui.card>
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="border-b border-line px-5 py-3"><h2 class="text-base font-extrabold text-primary-900">Penetapan tercatat</h2></div>
                    @if ($runs->isEmpty())
                        <p class="px-5 py-4 text-sm text-muted">Belum ada penetapan.</p>
                    @else
                        <ul class="divide-y divide-line text-sm">
                            @foreach ($runs as $run)
                                <li wire:key="run-{{ $run->id }}" class="flex items-center justify-between gap-3 px-5 py-2.5">
                                    <button type="button" class="text-left" wire:click="$set('month', '{{ $run->period->format('Y-m') }}')">
                                        <span class="font-mono font-semibold text-primary-700">{{ $run->run_number }}</span>
                                        <span class="block text-xs text-muted">{{ $run->asset_count }} aset · {{ $run->poster?->name ?? '–' }}</span>
                                    </button>
                                    <span class="tabular-nums font-semibold text-ink">{{ rupiah((float) $run->total) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </div>
        </div>
    @endif
</div>
