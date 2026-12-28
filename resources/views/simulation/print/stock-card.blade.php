{{-- Kartu stok satu barang di satu lokasi (keluaran U-05C: "Kartu stok dan peringatan"). --}}
<x-sim.print :title="'Kartu Stok '.$item->code.' '.$location->code" :facility="$facility" wide footer="Kartu stok latihan; saldo dihitung dari baris masuk dan keluar.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Kartu Stok</h1>
    <dl class="mb-6 mt-2 grid grid-cols-2 gap-x-6 gap-y-1 text-sm sm:grid-cols-3">
        <div><dt class="inline text-muted">Barang:</dt> <dd class="inline font-semibold">{{ $item->code }} · {{ $item->name }}</dd></div>
        <div><dt class="inline text-muted">Lokasi:</dt> <dd class="inline font-semibold">{{ $location->name }}</dd></div>
        <div><dt class="inline text-muted">Satuan:</dt> <dd class="inline">{{ $item->base_unit }}{{ $item->conversionLabel() ? ' ('.$item->conversionLabel().')' : '' }}</dd></div>
        <div><dt class="inline text-muted">Kategori:</dt> <dd class="inline">{{ $item->category->label() }}</dd></div>
        <div><dt class="inline text-muted">Rak gudang:</dt> <dd class="inline">{{ $item->rack ?? '–' }}</dd></div>
        <div><dt class="inline text-muted">Stok minimum:</dt> <dd class="inline">{{ number_format($item->min_stock, 0, ',', '.') }}</dd></div>
    </dl>

    <h2 class="mb-2 text-base font-bold">Bets bersaldo</h2>
    @if ($batches->isEmpty())
        <p class="mb-6 text-sm text-muted">Tidak ada bets bersaldo.</p>
    @else
        <table class="mb-6 w-full border-collapse text-left text-xs">
            <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">No. bets</th><th class="py-1.5 pr-3">Kedaluwarsa</th><th class="py-1.5 pr-3">Masuk</th><th class="py-1.5 pr-3 text-right">Harga satuan</th><th class="py-1.5 text-right">Saldo</th></tr></thead>
            <tbody>
                @foreach ($batches as $batch)
                    <tr class="border-b border-line"><td class="py-1.5 pr-3 font-mono">{{ $batch->batch_number }}</td><td class="py-1.5 pr-3">{{ $batch->expires_on?->translatedFormat('d M Y') ?? '–' }}{{ $batch->isExpired() ? ' (kedaluwarsa)' : '' }}</td><td class="py-1.5 pr-3">{{ $batch->received_at->translatedFormat('d M Y') }}</td><td class="py-1.5 pr-3 text-right">{{ rupiah($batch->unit_cost) }}</td><td class="py-1.5 text-right font-semibold">{{ number_format($batch->quantity, 0, ',', '.') }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2 class="mb-2 text-base font-bold">Mutasi</h2>
    <table class="w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-3">Tanggal</th><th class="py-1.5 pr-3">Jenis</th><th class="py-1.5 pr-3">No. dokumen</th><th class="py-1.5 pr-3">Bets</th>
                <th class="py-1.5 pr-3 text-right">Masuk</th><th class="py-1.5 pr-3 text-right">Keluar</th><th class="py-1.5 pr-3 text-right">Saldo</th><th class="py-1.5 pr-3">Keterangan</th><th class="py-1.5">Petugas</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($movements as $movement)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-3 whitespace-nowrap">{{ $movement->moved_at->translatedFormat('d M Y H:i') }}</td>
                    <td class="py-1.5 pr-3">{{ $movement->type->label() }}</td>
                    <td class="py-1.5 pr-3 font-mono">{{ $movement->reference_number ?? '–' }}</td>
                    <td class="py-1.5 pr-3 font-mono">{{ $movement->batch->batch_number }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ $movement->quantity > 0 ? number_format($movement->quantity, 0, ',', '.') : '' }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ $movement->quantity < 0 ? number_format(-$movement->quantity, 0, ',', '.') : '' }}</td>
                    <td class="py-1.5 pr-3 text-right font-semibold">{{ number_format($movement->balance_after, 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-3">{{ $movement->note ?? '–' }}</td>
                    <td class="py-1.5">{{ $movement->user?->name ?? 'Paket data' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="py-3 text-center text-muted">Belum ada mutasi.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-line font-semibold"><td colspan="6" class="py-2 pr-3 text-right">Saldo akhir</td><td class="py-2 pr-3 text-right">{{ number_format((int) $movements->sum('quantity'), 0, ',', '.') }}</td><td colspan="2"></td></tr>
        </tfoot>
    </table>
</x-sim.print>
