<div>
    <x-ui.page-header :title="'Kartu Stok · '.$item->name" :back="route('sim.logistics.stock', $workspace)" back-label="Kembali ke Stok"
        description="Setiap baris adalah satu gerakan barang. Saldo tidak pernah diubah langsung; saldo akhir = jumlah semua baris.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.logistics.card.print', [$workspace, $item->id, 'lokasi' => $current->code])" target="_blank">Cetak kartu stok</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <dl class="grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-muted">Kode</dt><dd class="font-mono font-semibold text-primary-800">{{ $item->code }}</dd></div>
                <div><dt class="text-xs text-muted">Kategori</dt><dd><x-ui.chip :tone="$item->category->color()">{{ $item->category->label() }}</x-ui.chip></dd></div>
                <div><dt class="text-xs text-muted">Satuan</dt><dd class="text-ink">{{ $item->base_unit }}@if ($item->conversionLabel())<span class="text-xs text-muted"> · {{ $item->conversionLabel() }}</span>@endif</dd></div>
                <div><dt class="text-xs text-muted">Gudang · rak</dt><dd class="text-ink">{{ $item->warehouse->name }} · {{ $item->rack ?? '–' }}</dd></div>
                <div><dt class="text-xs text-muted">Stok minimum</dt><dd class="text-ink">{{ $item->quantityLabel($item->min_stock) }}</dd></div>
                <div><dt class="text-xs text-muted">Pemasok utama</dt><dd class="text-ink">{{ $item->defaultSupplier?->name ?? '–' }}</dd></div>
            </dl>
        </x-ui.card>
        <x-ui.card>
            <flux:select wire:model.live="location" label="Lokasi kartu stok">
                @foreach ($locations as $option)
                    <flux:select.option value="{{ $option->code }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>
            <div class="mt-4 flex items-end justify-between">
                <div>
                    <div class="text-xs text-muted">Saldo di {{ $current->name }}</div>
                    <div class="font-display text-3xl font-extrabold text-primary-800">{{ number_format($row->balance, 0, ',', '.') }} <span class="text-base font-bold">{{ $item->base_unit }}</span></div>
                    <div class="text-xs text-muted">layak keluar {{ number_format($row->available, 0, ',', '.') }} · nilai {{ rupiah($row->value) }}</div>
                </div>
                <div class="flex flex-col items-end gap-1">
                    @foreach ($row->warnings as $key)
                        <x-ui.chip :tone="\App\Simulation\Logistics\StockOverview::WARNINGS[$key]['tone']">{{ \App\Simulation\Logistics\StockOverview::WARNINGS[$key]['label'] }}</x-ui.chip>
                    @endforeach
                </div>
            </div>
        </x-ui.card>
    </div>

    <h2 class="mb-3 text-lg font-extrabold text-primary-900">Bets di {{ $current->name }}</h2>
    <x-ui.card padding="p-0" class="mb-8 overflow-hidden">
        @if ($batches->isEmpty())
            <x-ui.empty-state title="Tidak ada bets bersaldo di lokasi ini" description="Semua bets sudah habis keluar, atau barang belum pernah masuk ke lokasi ini." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Urutan keluar</th>
                            <th class="px-5 py-2.5">No. bets</th>
                            <th class="px-5 py-2.5">Kedaluwarsa</th>
                            <th class="px-5 py-2.5">Masuk</th>
                            <th class="px-5 py-2.5 text-right">Harga satuan</th>
                            <th class="px-5 py-2.5 text-right">Saldo</th>
                            <th class="px-5 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @php($order = 0)
                        @foreach ($batches as $batch)
                            @php($expired = $batch->isExpired())
                            @php($usable = ! $expired && ! $current->isQuarantine())
                            <tr wire:key="batch-{{ $batch->id }}">
                                <td class="px-5 py-3 text-ink-2">{{ $usable ? '#'.(++$order) : '–' }}</td>
                                <td class="whitespace-nowrap px-5 py-3 font-mono font-semibold text-ink">{{ $batch->batch_number }}</td>
                                <td class="px-5 py-3 text-ink-2">{{ $batch->expires_on?->translatedFormat('d M Y') ?? 'tanpa kedaluwarsa' }}@if ($batch->expires_on && ! $expired)<span class="text-xs text-muted"> · {{ $batch->daysToExpiry() }} hari lagi</span>@endif</td>
                                <td class="px-5 py-3 text-ink-2">{{ $batch->received_at->translatedFormat('d M Y') }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ rupiah($batch->unit_cost) }}</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-ink">{{ number_format($batch->quantity, 0, ',', '.') }}</td>
                                <td class="px-5 py-3">
                                    @if ($current->isQuarantine())
                                        <x-ui.chip tone="gray">Tertahan</x-ui.chip>
                                    @elseif ($expired)
                                        <x-ui.chip tone="danger">Kedaluwarsa, tidak ikut keluar</x-ui.chip>
                                    @elseif ($batch->daysToExpiry() !== null && $batch->daysToExpiry() <= \App\Simulation\Logistics\StockOverview::NEAR_EXPIRY_DAYS)
                                        <x-ui.chip tone="warning">Kedaluwarsa ≤ 90 hari</x-ui.chip>
                                    @else
                                        <x-ui.chip tone="success">Layak</x-ui.chip>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <h2 class="mb-3 text-lg font-extrabold text-primary-900">Kartu stok {{ $current->name }}</h2>
    <x-ui.card padding="p-0" class="overflow-hidden">
        @if ($movements->isEmpty())
            <x-ui.empty-state title="Belum ada gerakan barang di lokasi ini" description="Penerimaan, kiriman, dan pemakaian akan tercatat di sini." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Tanggal</th>
                            <th class="px-5 py-2.5">Jenis</th>
                            <th class="px-5 py-2.5">No. dokumen</th>
                            <th class="px-5 py-2.5">Bets</th>
                            <th class="px-5 py-2.5 text-right">Masuk</th>
                            <th class="px-5 py-2.5 text-right">Keluar</th>
                            <th class="px-5 py-2.5 text-right">Saldo</th>
                            <th class="px-5 py-2.5">Keterangan</th>
                            <th class="px-5 py-2.5">Petugas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($movements as $movement)
                            <tr wire:key="move-{{ $movement->id }}">
                                <td class="px-5 py-3 whitespace-nowrap text-xs text-muted">{{ $movement->moved_at->translatedFormat('d M Y H:i') }}</td>
                                <td class="px-5 py-3 text-ink">{{ $movement->type->label() }}</td>
                                <td class="px-5 py-3 font-mono text-xs">
                                    @if ($movement->reference_type === \App\Models\Simulation\SimStockTransfer::REFERENCE && $movement->reference_id)
                                        <a href="{{ route('sim.logistics.transfer', [$workspace, $movement->reference_id]) }}" wire:navigate class="text-primary hover:underline">{{ $movement->reference_number }}</a>
                                    @else
                                        {{ $movement->reference_number ?? '–' }}
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs text-ink-2">{{ $movement->batch->batch_number }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-success-text">{{ $movement->quantity > 0 ? number_format($movement->quantity, 0, ',', '.') : '' }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-danger-text">{{ $movement->quantity < 0 ? number_format(-$movement->quantity, 0, ',', '.') : '' }}</td>
                                <td class="px-5 py-3 text-right font-semibold tabular-nums text-ink">{{ number_format($movement->balance_after, 0, ',', '.') }}</td>
                                <td class="max-w-xs px-5 py-3 text-xs text-ink-2">{{ $movement->note ?? '–' }}</td>
                                <td class="px-5 py-3 text-xs text-muted">{{ $movement->user?->name ?? 'Paket data' }}@if ($movement->sim_role)<br>{{ \App\Enums\SimRole::tryFrom($movement->sim_role)?->label() }}@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $movements->links() }}</div>
        @endif
    </x-ui.card>
</div>
