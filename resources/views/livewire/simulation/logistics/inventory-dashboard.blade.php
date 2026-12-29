<div>
    <x-ui.page-header title="Dasbor Persediaan" description="Barang masuk dan keluar, saldo per gudang, stok minimum atau kosong, kedaluwarsa, dan distribusi per unit. Semua angka dihitung dari kartu stok.">
        <x-slot:actions>
            <div class="w-44">
                <flux:select wire:model.live="month" aria-label="Bulan">
                    @foreach ($months as $option)
                        <flux:select.option value="{{ $option->format('Y-m') }}">{{ $option->translatedFormat('F Y') }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </x-slot:actions>
    </x-ui.page-header>

    <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>

    @php($flows = $dashboard['flows'])
    <div class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat class="h-full" label="Barang masuk dari pemasok" :value="rupiah($dashboard['received']['value'])" icon="inbox-arrow-down" tone="success" :hint="number_format($dashboard['received']['quantity'], 0, ',', '.').' satuan dasar diterima'" />
        <x-ui.stat class="h-full" label="Distribusi gudang → unit" :value="rupiah($flows['transfer_out']['value'])" icon="truck" tone="sky" :hint="number_format($flows['transfer_out']['quantity'], 0, ',', '.').' satuan dasar dikirim'" />
        <x-ui.stat class="h-full" label="Barang keluar dari fasilitas" :value="rupiah($dashboard['issued']['value'])" icon="arrow-right-start-on-rectangle" tone="primary" hint="pemakaian unit + retur + pemusnahan" />
        <x-ui.stat class="h-full" label="Stok tertahan" :value="$dashboard['held']" icon="hand-raised" tone="danger" hint="di Area Karantina, belum ditindaklanjuti" />
    </div>

    @php($warnings = $dashboard['warnings'])
    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([['below_min', 'Di bawah stok minimum', 'arrow-trending-down', 'text-warning-text bg-warning-bg'], ['empty', 'Kosong', 'no-symbol', 'text-danger-text bg-danger-bg'], ['near_expiry', 'Kedaluwarsa ≤ 90 hari', 'clock', 'text-warning-text bg-warning-bg'], ['expired', 'Ada bets kedaluwarsa', 'exclamation-triangle', 'text-danger-text bg-danger-bg']] as [$key, $label, $icon, $tone])
            @php($tag = $canSeeStock ? 'a' : 'div')
            <{{ $tag }} @if ($canSeeStock) href="{{ route('sim.logistics.stock', [$workspace, 'peringatan' => $key]) }}" wire:navigate @endif
                class="flex items-center gap-3 rounded-2xl border border-line bg-white p-3 {{ $canSeeStock ? 'transition hover:border-primary-200 hover:bg-primary-50/50' : '' }}">
                <div class="grid size-9 shrink-0 place-items-center rounded-xl {{ $tone }}"><flux:icon :icon="$icon" class="size-5" /></div>
                <div class="min-w-0 flex-1 text-sm text-ink-2">{{ $label }}</div>
                <div class="font-display text-xl font-extrabold text-ink">{{ $warnings[$key] ?? 0 }}</div>
            </{{ $tag }}>
        @endforeach
    </div>
    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Mencapai titik pesan ulang', angka($development['reorder']).' barang', 'arrow-path', 'text-primary-700 bg-primary-50', route('sim.logistics.procurement', [$workspace, 'tab' => 'ulang'])],
            ['Penyimpangan suhu belum selesai', angka($development['excursions']), 'fire', $development['excursions'] > 0 ? 'text-danger-text bg-danger-bg' : 'text-success-text bg-success-bg', route('sim.logistics.temperature', [$workspace, 'tab' => 'penyimpangan'])],
            ['Aset aktif', angka($development['assets']), 'building-office', 'text-sky bg-sky-bg', route('sim.logistics.assets', $workspace)],
            ['Nilai buku aset', rupiah($development['book_value']), 'chart-bar', 'text-teal-text bg-teal-bg', route('sim.logistics.assets', [$workspace, 'tab' => 'penyusutan'])],
        ] as [$label, $value, $icon, $tone, $href])
            @php($tag = $canSeeStock ? 'a' : 'div')
            <{{ $tag }} @if ($canSeeStock) href="{{ $href }}" wire:navigate @endif
                class="flex items-center gap-3 rounded-2xl border border-line bg-white p-3 {{ $canSeeStock ? 'transition hover:border-primary-200 hover:bg-primary-50/50' : '' }}">
                <div class="grid size-9 shrink-0 place-items-center rounded-xl {{ $tone }}"><flux:icon :icon="$icon" class="size-5" /></div>
                <div class="min-w-0 flex-1 text-sm text-ink-2">{{ $label }}</div>
                <div class="font-display text-lg font-extrabold whitespace-nowrap text-ink">{{ $value }}</div>
            </{{ $tag }}>
        @endforeach
    </div>
    <p class="-mt-4 mb-6 text-xs text-muted">Peringatan stok, titik pesan ulang, penyimpangan suhu, dan aset memakai keadaan hari ini; angka lain mengikuti bulan yang dipilih.</p>

    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card>
            <h2 class="mb-1 text-base font-extrabold text-primary-900">Saldo per gudang</h2>
            <p class="mb-4 text-xs text-muted">Nilai persediaan pada akhir {{ $monthDate->translatedFormat('F Y') }} (jumlah × harga satuan bets).</p>
            <x-chart.bars :items="collect($dashboard['balances'])->map(fn ($row) => ['label' => $row['location']->name, 'value' => $row['value'], 'display' => rupiah($row['value']), 'hint' => $row['location']->name.': '.number_format($row['quantity'], 0, ',', '.').' satuan dasar, '.rupiah($row['value'])])->all()" label-width="w-40" empty="Belum ada saldo di gudang." />
        </x-ui.card>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="px-5 pt-5">
                <h2 class="mb-1 text-base font-extrabold text-primary-900">Distribusi per unit</h2>
                <p class="mb-3 text-xs text-muted">Barang yang diterima unit dari gudang dan yang dipakai unit selama {{ $monthDate->translatedFormat('F Y') }}.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2">Unit</th><th class="px-5 py-2 text-right">Diterima</th><th class="px-5 py-2 text-right">Nilai diterima</th><th class="px-5 py-2 text-right">Dipakai</th><th class="px-5 py-2 text-right">Nilai pakai</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($dashboard['distribution'] as $row)
                            <tr>
                                <td class="whitespace-nowrap px-5 py-2.5 font-semibold text-ink">{{ $row['location']->name }}</td>
                                <td class="px-5 py-2.5 text-right tabular-nums text-ink-2">{{ number_format($row['received'], 0, ',', '.') }}</td>
                                <td class="px-5 py-2.5 text-right tabular-nums text-ink-2">{{ rupiah($row['received_value']) }}</td>
                                <td class="px-5 py-2.5 text-right tabular-nums text-ink-2">{{ number_format($row['used'], 0, ',', '.') }}</td>
                                <td class="px-5 py-2.5 text-right tabular-nums text-ink">{{ rupiah($row['used_value']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-line font-semibold text-ink">
                            <td class="px-5 py-2.5">Total</td>
                            <td></td>
                            <td class="px-5 py-2.5 text-right tabular-nums">{{ rupiah(collect($dashboard['distribution'])->sum('received_value')) }}</td>
                            <td></td>
                            <td class="px-5 py-2.5 text-right tabular-nums">{{ rupiah(collect($dashboard['distribution'])->sum('used_value')) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="px-5 py-2.5 text-xs text-muted">Jumlah dalam satuan dasar barang masing-masing; bandingkan antarunit lewat nilai rupiah.</p>
        </x-ui.card>
    </div>

    <x-ui.card class="mb-6" padding="p-0">
        <div class="px-5 pt-5">
            <h2 class="mb-1 text-base font-extrabold text-primary-900">Masuk dan keluar per jenis transaksi</h2>
            <p class="mb-3 text-xs text-muted">Semua lokasi, {{ $monthDate->translatedFormat('F Y') }}. Pengiriman gudang dan penerimaan unit muncul dua kali (keluar dari gudang, masuk ke unit).</p>
        </div>
        <div class="grid gap-x-8 px-5 pb-4 sm:grid-cols-2">
            @foreach ([['Masuk', ['receipt', 'transfer_in', 'hold_in']], ['Keluar', ['transfer_out', 'usage', 'hold_out', 'return', 'disposal']]] as [$heading, $types])
                <div>
                    <div class="mb-1 text-xs font-semibold uppercase tracking-wide text-muted">{{ $heading }}</div>
                    @foreach ($types as $type)
                        <div class="flex items-center justify-between gap-3 border-b border-line py-2 text-sm last:border-0">
                            <span class="text-ink-2">{{ \App\Enums\StockMovementType::from($type)->label() }}</span>
                            <span class="tabular-nums text-ink"><span class="text-muted">{{ number_format($flows[$type]['quantity'], 0, ',', '.') }} ·</span> {{ rupiah($flows[$type]['value']) }}</span>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
        @if ($flows['adjustment']['quantity'] > 0)
            <p class="border-t border-line px-5 py-2.5 text-xs text-muted">Koreksi opname (bersih): {{ number_format($flows['adjustment']['quantity'], 0, ',', '.') }} satuan dasar · {{ rupiah($flows['adjustment']['value']) }}</p>
        @endif
    </x-ui.card>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line p-5">
            <div>
                <h2 class="text-base font-extrabold text-primary-900">Laporan persediaan bulanan</h2>
                <p class="text-xs text-muted">{{ $monthDate->translatedFormat('F Y') }} · {{ $reportLocation?->name ?? 'semua gudang' }} · saldo awal + masuk − keluar = saldo akhir</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="w-48">
                    <flux:select wire:model.live="location" aria-label="Lokasi laporan">
                        <flux:select.option value="">Semua gudang</flux:select.option>
                        @foreach ($locations as $option)
                            <flux:select.option value="{{ $option->code }}">{{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <flux:button icon="printer" :href="route('sim.logistics.monthly.print', [$workspace, ...$exportQuery])" target="_blank">Cetak</flux:button>
                <flux:button icon="arrow-down-tray" :href="route('sim.logistics.monthly.export', [$workspace, 'xlsx', ...$exportQuery])">.xlsx</flux:button>
                <flux:button icon="arrow-down-tray" :href="route('sim.logistics.monthly.export', [$workspace, 'csv', ...$exportQuery])">.csv</flux:button>
            </div>
        </div>
        @if ($rows === [])
            <x-ui.empty-state title="Belum ada riwayat stok di lokasi ini" description="Laporan memuat setiap barang yang punya baris kartu stok sampai akhir bulan yang dipilih." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            @if (! $reportLocation)<th class="px-4 py-2.5">Gudang</th>@endif
                            <th class="px-4 py-2.5">Barang</th>
                            <th class="px-3 py-2.5">Satuan</th>
                            <th class="px-3 py-2.5 text-right">Saldo awal</th>
                            <th class="px-3 py-2.5 text-right">Masuk</th>
                            <th class="px-3 py-2.5 text-right">Keluar</th>
                            <th class="px-3 py-2.5 text-right">Saldo akhir</th>
                            <th class="px-4 py-2.5 text-right">Nilai akhir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $row)
                            <tr wire:key="monthly-{{ $row['location']->id }}-{{ $row['item']->id }}">
                                @if (! $reportLocation)<td class="px-4 py-2.5 text-ink-2">{{ $row['location']->name }}</td>@endif
                                <td class="px-4 py-2.5">
                                    @if ($canSeeStock)
                                        <a href="{{ route('sim.logistics.card', [$workspace, $row['item']->id, 'lokasi' => $row['location']->code]) }}" wire:navigate class="font-semibold text-ink hover:text-primary">{{ $row['item']->name }}</a>
                                    @else
                                        <span class="font-semibold text-ink">{{ $row['item']->name }}</span>
                                    @endif
                                    <div class="font-mono text-xs text-muted">{{ $row['item']->code }}</div>
                                </td>
                                <td class="px-3 py-2.5 text-ink-2">{{ $row['item']->base_unit }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums text-ink-2">{{ number_format($row['opening'], 0, ',', '.') }}</td>
                                <td @class(['px-3 py-2.5 text-right tabular-nums', 'text-success-text' => $row['in'] > 0, 'text-muted' => $row['in'] === 0])>{{ number_format($row['in'], 0, ',', '.') }}</td>
                                <td @class(['px-3 py-2.5 text-right tabular-nums', 'text-danger-text' => $row['out'] > 0, 'text-muted' => $row['out'] === 0])>{{ number_format($row['out'], 0, ',', '.') }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums font-semibold text-ink">{{ number_format($row['closing'], 0, ',', '.') }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums text-ink-2">{{ rupiah($row['closing_value']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-line text-sm font-semibold text-ink">
                            <td colspan="{{ $reportLocation ? 6 : 7 }}" class="px-4 py-2.5 text-right">Nilai persediaan: awal {{ rupiah(collect($rows)->sum('opening_value')) }} + masuk {{ rupiah(collect($rows)->sum('in_value')) }} − keluar {{ rupiah(collect($rows)->sum('out_value')) }} =</td>
                            <td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah(collect($rows)->sum('closing_value')) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-ui.card>
</div>
