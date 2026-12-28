{{-- Register tagihan pemasok / daftar utang (keluaran U-05B "Daftar utang dan bukti transaksi"). --}}
<x-sim.print :title="$payablesOnly ? 'Daftar Utang Pemasok' : 'Register Tagihan Pemasok'" :facility="$facility" wide footer="Daftar latihan tagihan pemasok fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $payablesOnly ? 'Daftar Utang Pemasok' : 'Register Tagihan Pemasok' }}</h1>
            <div class="mt-1 text-sm text-muted">Per {{ now()->translatedFormat('d M Y H:i') }}{{ $status ? ' · status '.$status->label() : '' }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Utang belum dibayar</div>
            <div class="font-semibold">{{ rupiah($totals['amount']) }} ({{ $totals['count'] }} tagihan)</div>
            <div class="text-xs text-muted">lewat jatuh tempo {{ rupiah($totals['overdue_amount']) }}</div>
        </div>
    </div>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-2">Register</th><th class="py-1.5 pr-2">No. pemasok</th><th class="py-1.5 pr-2">Pemasok</th><th class="py-1.5 pr-2">Pesanan</th><th class="py-1.5 pr-2">Tanggal</th>
                <th class="py-1.5 pr-2">Jatuh tempo</th><th class="py-1.5 pr-2 text-right">Total</th><th class="py-1.5 pr-2">Pencocokan</th><th class="py-1.5 pr-2">Status</th><th class="py-1.5">Bukti</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($invoices as $invoice)
                <tr class="border-b border-line align-top">
                    <td class="whitespace-nowrap py-1.5 pr-2 font-mono">{{ $invoice->invoice_number }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2 font-mono">{{ $invoice->supplier_invoice_number }}</td>
                    <td class="py-1.5 pr-2">{{ $invoice->supplier->name }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2 font-mono">{{ $invoice->order->po_number }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2">{{ $invoice->invoice_date->translatedFormat('d M Y') }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2">{{ $invoice->due_date->translatedFormat('d M Y') }}{{ $invoice->isOverdue() ? ' (lewat)' : '' }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2 text-right font-semibold">{{ rupiah($invoice->total_amount) }}</td>
                    <td class="py-1.5 pr-2">{{ $matches[$invoice->id] ? 'Cocok' : 'Tidak cocok' }}</td>
                    <td class="py-1.5 pr-2">{{ $invoice->status->label() }}</td>
                    <td class="whitespace-nowrap py-1.5 font-mono">{{ $invoice->payment?->payment_number ?? '–' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-3 text-center text-muted">{{ $payablesOnly ? 'Tidak ada utang pemasok.' : 'Belum ada tagihan di register.' }}</td></tr>
            @endforelse
        </tbody>
    </table>
</x-sim.print>
