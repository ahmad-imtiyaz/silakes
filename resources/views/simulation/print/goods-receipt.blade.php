{{-- Bukti penerimaan barang + sisa pesanan (keluaran U-05C: "Bukti penerimaan dan sisa pesanan"). --}}
<x-sim.print :title="'Bukti Penerimaan '.$receipt->receipt_number" :facility="$facility" wide footer="Bukti penerimaan latihan dari pemasok fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Bukti Penerimaan Barang</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $receipt->receipt_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Tanggal diterima</div>
            <div class="font-semibold">{{ $receipt->received_at->translatedFormat('d M Y H:i') }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm sm:grid-cols-4">
        <div><dt class="text-xs text-muted">No. pesanan</dt><dd class="font-mono font-semibold">{{ $receipt->order->po_number }}</dd></div>
        <div><dt class="text-xs text-muted">Pemasok</dt><dd class="font-semibold">{{ $receipt->order->supplier->name }}</dd></div>
        <div><dt class="text-xs text-muted">Gudang penerima</dt><dd class="font-semibold">{{ $receipt->location->name }}</dd></div>
        <div><dt class="text-xs text-muted">No. surat jalan</dt><dd class="font-semibold">{{ $receipt->delivery_note ?? '–' }}</dd></div>
    </dl>

    <h2 class="mb-2 text-base font-bold">Barang yang diterima</h2>
    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-3">Barang</th><th class="py-1.5 pr-3">No. bets</th><th class="py-1.5 pr-3">Kedaluwarsa</th>
                <th class="py-1.5 pr-3 text-right">Datang</th><th class="py-1.5 pr-3 text-right">Lolos</th><th class="py-1.5 pr-3 text-right">Ditolak</th><th class="py-1.5 pr-3">Kondisi</th>
                <th class="py-1.5 pr-3 text-right">Harga</th><th class="py-1.5 text-right">Nilai lolos</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($receipt->lines as $line)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-3 font-semibold">{{ $line->item->name }}</td>
                    <td class="py-1.5 pr-3 font-mono">
                        @if ($line->item->is_asset)
                            <span class="font-sans">Aset:</span> {{ $line->assets->pluck('asset_number')->implode(', ') ?: '–' }}
                        @else
                            {{ $line->batch_number ?? '–' }}
                        @endif
                    </td>
                    <td class="py-1.5 pr-3">{{ $line->expires_on?->translatedFormat('d M Y') ?? '–' }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ number_format($line->delivered_quantity, 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-3 text-right font-semibold">{{ number_format($line->accepted_quantity, 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ number_format($line->rejected_quantity, 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-3">{{ $line->condition_note ?? '–' }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ rupiah($line->unit_cost) }}</td>
                    <td class="py-1.5 text-right">{{ rupiah($line->accepted_quantity * (float) $line->unit_cost) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-line font-semibold"><td colspan="8" class="py-2 pr-3 text-right">Total nilai barang lolos</td><td class="py-2 text-right">{{ rupiah($receipt->lines->sum(fn ($line) => $line->accepted_quantity * (float) $line->unit_cost)) }}</td></tr>
        </tfoot>
    </table>

    <h2 class="mb-2 text-base font-bold">Sisa pesanan {{ $receipt->order->po_number }} setelah penerimaan ini</h2>
    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Barang</th><th class="py-1.5 pr-3 text-right">Dipesan</th><th class="py-1.5 pr-3 text-right">Diterima (lolos) s.d. bukti ini</th><th class="py-1.5 text-right">Sisa</th></tr></thead>
        <tbody>
            @foreach ($receipt->order->lines as $orderLine)
                @php($accepted = $acceptedUntilNow[$orderLine->id] ?? 0)
                <tr class="border-b border-line"><td class="py-1.5 pr-3">{{ $orderLine->item->name }}</td><td class="py-1.5 pr-3 text-right">{{ number_format($orderLine->quantity, 0, ',', '.') }} {{ $orderLine->item->base_unit }}</td><td class="py-1.5 pr-3 text-right">{{ number_format($accepted, 0, ',', '.') }}</td><td class="py-1.5 text-right font-semibold">{{ number_format(max(0, $orderLine->quantity - $accepted), 0, ',', '.') }}</td></tr>
            @endforeach
        </tbody>
    </table>

    @if ($receipt->notes)
        <p class="mb-6 text-sm">Catatan: {{ $receipt->notes }}</p>
    @endif

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Diserahkan oleh (pemasok fiktif)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $receipt->order->supplier->name }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Diterima dan diperiksa oleh ({{ \App\Enums\SimRole::tryFrom((string) $receipt->receiver_sim_role)?->label() ?? 'petugas gudang' }})</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $receipt->receiver?->name ?? '–' }}</div>
        </div>
    </div>
</x-sim.print>
