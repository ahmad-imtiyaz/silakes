{{-- Bukti serah terima distribusi gudang → unit (keluaran U-05C: "Bukti serah terima dan mutasi"). --}}
<x-sim.print :title="'Serah Terima '.$transfer->transfer_number" :facility="$facility" wide footer="Bukti serah terima latihan antarlokasi stok fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Bukti Serah Terima Barang</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $transfer->transfer_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $transfer->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm sm:grid-cols-4">
        <div><dt class="text-xs text-muted">Dari</dt><dd class="font-semibold">{{ $transfer->source->name }}</dd></div>
        <div><dt class="text-xs text-muted">Ke</dt><dd class="font-semibold">{{ $transfer->destination->name }}</dd></div>
        <div><dt class="text-xs text-muted">Dikirim</dt><dd class="font-semibold">{{ $transfer->shipped_at?->translatedFormat('d M Y H:i') ?? '–' }}</dd></div>
        <div><dt class="text-xs text-muted">Diterima</dt><dd class="font-semibold">{{ $transfer->received_at?->translatedFormat('d M Y H:i') ?? 'belum diterima' }}</dd></div>
    </dl>

    <h2 class="mb-2 text-base font-bold">Ringkasan permintaan</h2>
    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Barang</th><th class="py-1.5 pr-3 text-right">Diminta</th><th class="py-1.5 pr-3 text-right">Disetujui</th><th class="py-1.5 text-right">Dikirim</th></tr></thead>
        <tbody>
            @foreach ($transfer->lines as $line)
                <tr class="border-b border-line"><td class="py-1.5 pr-3">{{ $line->item->name }} ({{ $line->item->base_unit }})</td><td class="py-1.5 pr-3 text-right">{{ number_format($line->requested_quantity, 0, ',', '.') }}</td><td class="py-1.5 pr-3 text-right">{{ number_format((int) $line->approved_quantity, 0, ',', '.') }}</td><td class="py-1.5 text-right font-semibold">{{ number_format($line->shipped_quantity, 0, ',', '.') }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2 class="mb-2 text-base font-bold">Rincian bets yang diserahkan</h2>
    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Barang</th><th class="py-1.5 pr-3">No. bets</th><th class="py-1.5 pr-3">Kedaluwarsa</th><th class="py-1.5 pr-3 text-right">Jumlah</th><th class="py-1.5 pr-3 text-right">Harga satuan</th><th class="py-1.5 text-right">Nilai</th></tr></thead>
        <tbody>
            @foreach ($shipments as $move)
                <tr class="border-b border-line"><td class="py-1.5 pr-3">{{ $move->item->name }}</td><td class="py-1.5 pr-3 font-mono">{{ $move->batch->batch_number }}</td><td class="py-1.5 pr-3">{{ $move->batch->expires_on?->translatedFormat('d M Y') ?? '–' }}</td><td class="py-1.5 pr-3 text-right font-semibold">{{ number_format(-$move->quantity, 0, ',', '.') }}</td><td class="py-1.5 pr-3 text-right">{{ rupiah($move->unit_cost) }}</td><td class="py-1.5 text-right">{{ rupiah(-$move->quantity * (float) $move->unit_cost) }}</td></tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-line font-semibold"><td colspan="5" class="py-2 pr-3 text-right">Total nilai</td><td class="py-2 text-right">{{ rupiah($shipments->sum(fn ($move) => -$move->quantity * (float) $move->unit_cost)) }}</td></tr>
        </tfoot>
    </table>

    @if ($transfer->decision_note || $transfer->ship_note || $transfer->receive_note)
        <div class="mb-6 space-y-1 text-sm">
            @if ($transfer->decision_note)<p>Catatan persetujuan: {{ $transfer->decision_note }}</p>@endif
            @if ($transfer->ship_note)<p>Catatan pengiriman: {{ $transfer->ship_note }}</p>@endif
            @if ($transfer->receive_note)<p>Catatan penerimaan: {{ $transfer->receive_note }}</p>@endif
        </div>
    @endif

    <div class="grid grid-cols-3 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Disetujui (Pemberi Persetujuan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $transfer->decider?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Diserahkan ({{ $transfer->source->name }})</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $transfer->shipper?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Diterima ({{ $transfer->destination->name }})</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $transfer->receiver?->name ?? '–' }}</div>
        </div>
    </div>
</x-sim.print>
