{{-- Surat pesanan ke pemasok (keluaran U-05C "Usulan kebutuhan dan pesanan"). --}}
<x-sim.print :title="'Pesanan '.$order->po_number" :facility="$facility" wide footer="Pesanan latihan ke pemasok fiktif; tidak dikirim ke pihak mana pun.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Surat Pesanan Barang</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $order->po_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status pemenuhan</div>
            <div class="font-semibold">{{ $order->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm sm:grid-cols-5">
        <div><dt class="text-xs text-muted">Kepada (pemasok fiktif)</dt><dd class="font-semibold">{{ $order->supplier->name }}</dd></div>
        <div><dt class="text-xs text-muted">Dikirim ke</dt><dd class="font-semibold">{{ $order->location->name }}</dd></div>
        <div><dt class="text-xs text-muted">Tanggal pesan</dt><dd class="font-semibold">{{ $order->ordered_at->translatedFormat('d M Y') }}</dd></div>
        <div><dt class="text-xs text-muted">Janji datang</dt><dd class="font-semibold">{{ $order->expected_at?->translatedFormat('d M Y') ?? '–' }}</dd></div>
        <div><dt class="text-xs text-muted">Dasar</dt><dd class="font-semibold">{{ $order->plan ? $order->plan->kind->label().' '.$order->plan->plan_number : ($order->is_history ? 'Dokumen riwayat paket data' : 'Pesanan awal paket data') }}</dd></div>
    </dl>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-3">Barang</th><th class="py-1.5 pr-3">Satuan</th><th class="py-1.5 pr-3 text-right">Dipesan</th>
                <th class="py-1.5 pr-3 text-right">Harga satuan</th><th class="py-1.5 pr-3 text-right">Jumlah harga</th><th class="py-1.5 pr-3 text-right">Diterima</th><th class="py-1.5 text-right">Sisa</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->lines as $line)
                <tr class="border-b border-line">
                    <td class="py-1.5 pr-3"><span class="font-semibold">{{ $line->item->name }}</span> <span class="font-mono text-muted">{{ $line->item->code }}</span></td>
                    <td class="py-1.5 pr-3">{{ $line->item->base_unit }}@if ($line->item->conversionLabel()) <span class="text-muted">({{ $line->item->conversionLabel() }})</span>@endif</td>
                    <td class="py-1.5 pr-3 text-right font-semibold">{{ number_format($line->quantity, 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ rupiah($line->unit_price) }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ rupiah($line->quantity * (float) $line->unit_price) }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ number_format($line->received_quantity, 0, ',', '.') }}</td>
                    <td class="py-1.5 text-right">{{ number_format($line->remaining(), 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-line font-semibold"><td colspan="4" class="py-2 pr-3 text-right">Total</td><td class="py-2 pr-3 text-right">{{ rupiah($order->total()) }}</td><td colspan="2"></td></tr>
        </tfoot>
    </table>

    <div class="mb-6 space-y-1 text-sm">
        @if ($order->notes)<p>Catatan: {{ $order->notes }}</p>@endif
        @if ($order->closed_at)<p>Ditutup {{ $order->closed_at->translatedFormat('d M Y H:i') }}: {{ $order->close_reason }}</p>@endif
    </div>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Dibuat (Petugas Pengadaan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $order->creator?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Diterima pemasok</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">&nbsp;</div>
        </div>
    </div>
</x-sim.print>
