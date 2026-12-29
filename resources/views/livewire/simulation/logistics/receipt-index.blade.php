<div>
    <x-ui.page-header title="Penerimaan" description="Barang dari pemasok selalu diterima berdasarkan pesanan. Periksa jumlah dan kondisi, catat bets dan kedaluwarsa; stok hanya bertambah sebesar jumlah yang lolos." />

    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-extrabold text-primary-900">{{ $showAllOrders ? 'Semua pesanan' : 'Pesanan menunggu barang' }}</h2>
        <flux:checkbox wire:model.live="showAllOrders" label="Tampilkan juga pesanan yang sudah selesai atau ditutup" />
    </div>
    <x-ui.card padding="p-0" class="mb-8 overflow-hidden">
        @if ($orders->isEmpty())
            <x-ui.empty-state title="Tidak ada pesanan yang menunggu" description="Pesanan dibuat Petugas Pengadaan. Pesanan yang sudah diterima penuh atau ditutup tidak tampil di sini." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">No. pesanan</th>
                            <th class="px-5 py-2.5">Pemasok</th>
                            <th class="px-5 py-2.5">Gudang tujuan</th>
                            <th class="px-5 py-2.5">Tanggal pesan</th>
                            <th class="px-5 py-2.5">Isi pesanan (sisa)</th>
                            <th class="px-5 py-2.5">Status</th>
                            <th class="px-5 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($orders as $order)
                            @php($canReceive = $order->status->isOpen() && \App\Simulation\Logistics\LogisticsAccess::canManageAt($order->location))
                            <tr wire:key="po-{{ $order->id }}" class="align-top">
                                <td class="px-5 py-3"><span class="font-mono font-semibold text-primary-800">{{ $order->po_number }}</span>@if ($order->is_history) <x-ui.chip tone="gray">Riwayat</x-ui.chip>@endif</td>
                                <td class="px-5 py-3 text-ink">{{ $order->supplier->name }}</td>
                                <td class="px-5 py-3 text-ink-2">{{ $order->location->name }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $order->ordered_at->translatedFormat('d M Y') }}@if ($order->expected_at)<div @class(['text-xs', 'font-semibold text-danger-text' => $order->status->isOpen() && $order->expected_at->lt(today()), 'text-muted' => ! ($order->status->isOpen() && $order->expected_at->lt(today()))])>janji {{ $order->expected_at->translatedFormat('d M Y') }}</div>@endif</td>
                                <td class="px-5 py-3 text-ink-2">
                                    @foreach ($order->lines as $line)
                                        <div>{{ $line->item->name }}: {{ $line->item->quantityLabel($line->quantity) }} <span class="text-xs text-muted">(sisa {{ number_format($line->remaining(), 0, ',', '.') }})</span></div>
                                    @endforeach
                                </td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$order->status->color()" dot>{{ $order->status->label() }}</x-ui.chip></td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <flux:button size="sm" :variant="$canReceive ? 'primary' : 'ghost'" :icon="$canReceive ? 'inbox-arrow-down' : null" :icon-trailing="$canReceive ? null : 'chevron-right'" :href="route('sim.logistics.receive', [$workspace, $order->id])" wire:navigate>{{ $canReceive ? 'Terima barang' : 'Lihat pesanan' }}</flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    <h2 class="mb-3 text-lg font-extrabold text-primary-900">Bukti penerimaan</h2>
    <x-ui.card padding="p-0" class="overflow-hidden">
        @if ($receipts->isEmpty())
            <x-ui.empty-state title="Belum ada barang yang diterima" description="Setiap penerimaan menerbitkan bukti bernomor (PNR-…) yang memuat sisa pesanan." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">No. penerimaan</th>
                            <th class="px-5 py-2.5">Pesanan · pemasok</th>
                            <th class="px-5 py-2.5">Gudang</th>
                            <th class="px-5 py-2.5">Diterima</th>
                            <th class="px-5 py-2.5 text-right">Lolos</th>
                            <th class="px-5 py-2.5 text-right">Ditolak</th>
                            <th class="px-5 py-2.5">Petugas</th>
                            <th class="px-5 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($receipts as $receipt)
                            <tr wire:key="receipt-{{ $receipt->id }}">
                                <td class="px-5 py-3"><span class="font-mono font-semibold text-primary-800">{{ $receipt->receipt_number }}</span>@if ($receipt->order->is_history)<div><x-ui.chip tone="gray">Riwayat paket</x-ui.chip></div>@endif</td>
                                <td class="px-5 py-3">
                                    <a href="{{ route('sim.logistics.receive', [$workspace, $receipt->sim_purchase_order_id]) }}" wire:navigate class="font-mono text-xs text-primary hover:underline">{{ $receipt->order->po_number }}</a>
                                    <div class="text-ink-2">{{ $receipt->order->supplier->name }}</div>
                                </td>
                                <td class="px-5 py-3 text-ink-2">{{ $receipt->location->name }}</td>
                                <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $receipt->received_at->translatedFormat('d M Y H:i') }}</td>
                                <td class="px-5 py-3 text-right tabular-nums font-semibold text-success-text">{{ number_format((int) $receipt->accepted_total, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right tabular-nums {{ (int) $receipt->rejected_total > 0 ? 'font-semibold text-danger-text' : 'text-muted' }}">{{ number_format((int) $receipt->rejected_total, 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-xs text-muted">{{ $receipt->receiver?->name ?? '–' }}<br>{{ \App\Enums\SimRole::tryFrom((string) $receipt->receiver_sim_role)?->label() }}</td>
                                <td class="px-5 py-3 text-right">
                                    <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.receipt.print', [$workspace, $receipt->id])" target="_blank">Cetak</flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $receipts->links() }}</div>
        @endif
    </x-ui.card>
</div>
