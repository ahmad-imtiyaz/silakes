<div>
    <x-ui.page-header title="Stok" description="Saldo setiap barang per lokasi dan bets. Barang keluar otomatis dari bets dengan kedaluwarsa terdekat (FEFO); barang tanpa kedaluwarsa dari yang masuk lebih awal (FIFO). Bets kedaluwarsa dan stok di karantina tidak ikut keluar.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.logistics.labels.batches', array_filter([$workspace, 'lokasi' => $location !== '' ? $location : null]))" target="_blank">Cetak label bets</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
        <button type="button" wire:click="$set('warning', 'below_min')" class="h-full text-left"><x-ui.stat class="h-full" label="Di bawah minimum" :value="$counts['below_min']" icon="arrow-trending-down" tone="warning" hint="saldo gudang < stok minimum" /></button>
        <button type="button" wire:click="$set('warning', 'empty')" class="h-full text-left"><x-ui.stat class="h-full" label="Kosong" :value="$counts['empty']" icon="no-symbol" tone="danger" hint="barang per lokasi" /></button>
        <button type="button" wire:click="$set('warning', 'near_expiry')" class="h-full text-left"><x-ui.stat class="h-full" label="Kedaluwarsa ≤ 90 hari" :value="$counts['near_expiry']" icon="clock" tone="warning" hint="dahulukan keluar (FEFO)" /></button>
        <button type="button" wire:click="$set('warning', 'expired')" class="h-full text-left"><x-ui.stat class="h-full" label="Ada bets kedaluwarsa" :value="$counts['expired']" icon="exclamation-triangle" tone="danger" hint="tidak ikut keluar; tahan ke karantina" /></button>
        <a href="#dalam-perjalanan" class="h-full text-left"><x-ui.stat class="h-full" label="Dalam perjalanan" :value="$counts['in_transit']" icon="truck" tone="sky" hint="sudah dikirim, belum diterima" /></a>
        <a href="{{ route('sim.logistics.procurement', [$workspace, 'tab' => 'ulang']) }}" wire:navigate class="h-full text-left"><x-ui.stat class="h-full" label="Mencapai titik pesan ulang" :value="$reorderCount" icon="arrow-path-rounded-square" tone="warning" hint="lihat tab Pemesanan ulang" /></a>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-end gap-3 border-b border-line p-4">
            <div class="w-full max-w-xs">
                <flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" placeholder="Kode atau nama barang" aria-label="Cari barang" />
            </div>
            <div class="w-48">
                <flux:select wire:model.live="location" aria-label="Lokasi">
                    <flux:select.option value="">Semua lokasi</flux:select.option>
                    @foreach ($locations as $option)
                        <flux:select.option value="{{ $option->code }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-40">
                <flux:select wire:model.live="category" aria-label="Kategori">
                    <flux:select.option value="">Semua kategori</flux:select.option>
                    @foreach ($categories as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-52">
                <flux:select wire:model.live="warning" aria-label="Peringatan">
                    <flux:select.option value="">Semua (tanpa saringan peringatan)</flux:select.option>
                    @foreach (\App\Simulation\Logistics\StockOverview::WARNINGS as $key => $info)
                        <flux:select.option value="{{ $key }}">{{ $info['label'] }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="ml-auto text-right text-sm">
                <div class="text-xs text-muted">Nilai stok (baris tampil)</div>
                <div class="font-display text-lg font-extrabold text-primary-800">{{ rupiah($totalValue) }}</div>
            </div>
        </div>
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($rows->isEmpty())
            <x-ui.empty-state title="Tidak ada stok yang cocok" description="Ubah saringan di atas. Stok bertambah lewat Penerimaan dan berpindah lewat Permintaan & Distribusi." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Barang</th>
                            <th class="px-5 py-2.5">Lokasi</th>
                            <th class="px-5 py-2.5 text-right">Saldo</th>
                            <th class="px-5 py-2.5 text-right">Layak keluar</th>
                            <th class="px-5 py-2.5">Bets (urut keluar)</th>
                            <th class="px-5 py-2.5">Peringatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $row)
                            <tr wire:key="stock-{{ $row->item->id }}-{{ $row->location->id }}" class="align-top">
                                <td class="min-w-48 px-5 py-3">
                                    <a href="{{ route('sim.logistics.card', [$workspace, $row->item->id, 'lokasi' => $row->location->code]) }}" wire:navigate class="group inline-flex items-start gap-1 font-semibold text-ink hover:text-primary" title="Buka kartu stok"><span class="group-hover:underline">{{ $row->item->name }}</span><flux:icon.document-text variant="micro" class="mt-1 size-3.5 shrink-0 text-muted group-hover:text-primary" /></a>
                                    <div class="font-mono text-xs text-muted">{{ $row->item->code }} · {{ $row->item->category->label() }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="whitespace-nowrap text-ink-2">{{ $row->location->name }}</div>
                                    @if ($row->location->id === $row->item->warehouse_id)
                                        <div class="text-xs text-muted">min. {{ number_format($row->item->min_stock, 0, ',', '.') }} {{ $row->item->base_unit }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap font-semibold tabular-nums text-ink">{{ $row->item->quantityLabel($row->balance) }}</td>
                                <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ number_format($row->available, 0, ',', '.') }}</td>
                                <td class="px-5 py-3">
                                    @forelse ($row->batches as $batch)
                                        <div class="flex items-center gap-2 whitespace-nowrap text-xs">
                                            <span class="font-mono font-semibold text-ink">{{ $batch->batch_number }}</span>
                                            <span class="text-muted">{{ number_format($batch->quantity, 0, ',', '.') }}</span>
                                            @if ($batch->expires_on)
                                                <span @class(['font-semibold text-danger-text' => $batch->isExpired(), 'text-warning-text' => ! $batch->isExpired() && $batch->daysToExpiry() <= \App\Simulation\Logistics\StockOverview::NEAR_EXPIRY_DAYS, 'text-muted' => ! $batch->isExpired() && $batch->daysToExpiry() > \App\Simulation\Logistics\StockOverview::NEAR_EXPIRY_DAYS])>
                                                    ED {{ $batch->expires_on->translatedFormat('d M Y') }}{{ $batch->isExpired() ? ' (kedaluwarsa)' : '' }}
                                                </span>
                                            @else
                                                <span class="text-muted">masuk {{ $batch->received_at->translatedFormat('d M Y') }}</span>
                                            @endif
                                        </div>
                                    @empty
                                        <span class="text-xs text-muted">–</span>
                                    @endforelse
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($row->warnings as $key)
                                            <x-ui.chip :tone="\App\Simulation\Logistics\StockOverview::WARNINGS[$key]['tone']">{{ \App\Simulation\Logistics\StockOverview::WARNINGS[$key]['label'] }}</x-ui.chip>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <h2 id="dalam-perjalanan" class="mb-3 mt-8 text-lg font-extrabold text-primary-900">Dalam perjalanan</h2>
    <x-ui.card padding="p-0" class="overflow-hidden">
        @if ($inTransit->isEmpty())
            <x-ui.empty-state title="Tidak ada barang dalam perjalanan" description="Barang yang sudah dikirim gudang tetapi belum diterima unit tampil di sini. Jumlahnya tidak dihitung di saldo gudang maupun unit." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">No. permintaan</th>
                            <th class="px-5 py-2.5">Dari → ke</th>
                            <th class="px-5 py-2.5">Dikirim</th>
                            <th class="px-5 py-2.5">Barang</th>
                            <th class="px-5 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($inTransit as $transfer)
                            <tr wire:key="transit-{{ $transfer->id }}" class="align-top">
                                <td class="px-5 py-3 font-mono font-semibold text-primary-800">{{ $transfer->transfer_number }}</td>
                                <td class="px-5 py-3 text-ink-2">{{ $transfer->source->name }} → {{ $transfer->destination->name }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $transfer->shipped_at?->translatedFormat('d M Y H:i') }}</td>
                                <td class="px-5 py-3 text-ink-2">
                                    @foreach ($transfer->lines->where('shipped_quantity', '>', 0) as $line)
                                        <div>{{ $line->item->name }}: <span class="font-semibold">{{ $line->item->quantityLabel($line->shipped_quantity) }}</span></div>
                                    @endforeach
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <flux:button size="sm" variant="ghost" icon-trailing="chevron-right" :href="route('sim.logistics.transfer', [$workspace, $transfer->id])" wire:navigate>Buka</flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</div>
