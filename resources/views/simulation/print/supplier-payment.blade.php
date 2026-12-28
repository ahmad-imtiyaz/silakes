{{-- Bukti kas keluar pembayaran tagihan pemasok (keluaran U-05B "Daftar utang dan bukti transaksi"). --}}
<x-sim.print :title="'Bukti Kas Keluar '.$payment->payment_number" :facility="$facility" footer="Bukti latihan; tidak ada uang yang benar-benar dibayarkan.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Bukti Kas Keluar</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $payment->payment_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Tanggal bayar</div>
            <div class="font-semibold">{{ $payment->paid_at->translatedFormat('d M Y H:i') }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Dibayarkan kepada (pemasok fiktif)</dt><dd class="font-semibold">{{ $invoice->supplier->name }}</dd></div>
        <div><dt class="text-xs text-muted">Jumlah</dt><dd class="font-display text-xl font-extrabold">{{ rupiah($payment->amount) }}</dd></div>
        <div><dt class="text-xs text-muted">Untuk tagihan</dt><dd class="font-semibold"><span class="font-mono">{{ $invoice->invoice_number }}</span> (no. pemasok <span class="font-mono">{{ $invoice->supplier_invoice_number }}</span>)</dd></div>
        <div><dt class="text-xs text-muted">Pesanan</dt><dd class="font-semibold"><span class="font-mono">{{ $invoice->order->po_number }}</span> · {{ $invoice->order->location->name }}</dd></div>
        <div><dt class="text-xs text-muted">Cara bayar</dt><dd class="font-semibold">{{ $payment->method->label() }}{{ $payment->reference ? ' · '.$payment->reference : '' }}</dd></div>
        <div><dt class="text-xs text-muted">Dibebankan ke</dt><dd class="font-semibold">{{ $invoice->order->location->costCenter?->label() ?? 'Pusat biaya belum dipasang' }}</dd></div>
    </dl>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Barang</th><th class="py-1.5 pr-3 text-right">Jumlah</th><th class="py-1.5 pr-3 text-right">Harga satuan</th><th class="py-1.5 text-right">Jumlah harga</th></tr>
        </thead>
        <tbody>
            @foreach ($invoice->lines as $line)
                <tr class="border-b border-line">
                    <td class="py-1.5 pr-3">{{ $line->orderLine->item->name }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-3 text-right">{{ number_format($line->quantity, 0, ',', '.') }} {{ $line->orderLine->item->base_unit }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-3 text-right">{{ rupiah($line->unit_price) }}</td>
                    <td class="whitespace-nowrap py-1.5 text-right">{{ rupiah($line->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr class="border-t-2 border-line font-semibold"><td colspan="3" class="py-2 pr-3 text-right">Total</td><td class="py-2 text-right">{{ rupiah($payment->amount) }}</td></tr></tfoot>
    </table>

    <div class="grid grid-cols-3 gap-6 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Disetujui (Pemberi Persetujuan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $invoice->decider?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Dibayar (Bagian Keuangan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $payment->payer?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Diterima pemasok</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">&nbsp;</div>
        </div>
    </div>
</x-sim.print>
