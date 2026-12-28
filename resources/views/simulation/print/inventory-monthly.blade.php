{{-- Laporan persediaan bulanan (keluaran U-05C "Laporan persediaan bulanan"). --}}
<x-sim.print :title="'Laporan Persediaan '.$month->translatedFormat('F Y')" :facility="$facility" wide footer="Laporan latihan persediaan fasilitas fiktif, dihitung dari kartu stok.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Laporan Persediaan Bulanan</h1>
            <div class="mt-1 text-sm font-semibold">{{ $month->translatedFormat('F Y') }} · {{ $location?->name ?? 'Semua gudang' }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Sumber data</div>
            <div class="font-semibold">Kartu stok</div>
        </div>
    </div>

    <p class="mb-3 text-xs text-muted">Saldo awal + masuk − keluar = saldo akhir. Jumlah dalam satuan dasar; nilai = jumlah × harga satuan bets di kartu stok.</p>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                @if (! $location)<th class="py-1.5 pr-2">Gudang</th>@endif
                <th class="py-1.5 pr-2">Barang</th><th class="py-1.5 pr-2">Satuan</th>
                <th class="py-1.5 pr-2 text-right">Saldo awal</th><th class="py-1.5 pr-2 text-right">Masuk</th><th class="py-1.5 pr-2 text-right">Keluar</th><th class="py-1.5 pr-2 text-right">Saldo akhir</th>
                <th class="py-1.5 pr-2 text-right">Nilai masuk</th><th class="py-1.5 pr-2 text-right">Nilai keluar</th><th class="py-1.5 text-right">Nilai akhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr class="border-b border-line">
                    @if (! $location)<td class="py-1.5 pr-2">{{ $row['location']->name }}</td>@endif
                    <td class="py-1.5 pr-2"><span class="font-semibold">{{ $row['item']->name }}</span> <span class="font-mono text-muted">{{ $row['item']->code }}</span></td>
                    <td class="py-1.5 pr-2">{{ $row['item']->base_unit }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ number_format($row['opening'], 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ number_format($row['in'], 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ number_format($row['out'], 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-2 text-right font-semibold">{{ number_format($row['closing'], 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ rupiah($row['in_value']) }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ rupiah($row['out_value']) }}</td>
                    <td class="py-1.5 text-right">{{ rupiah($row['closing_value']) }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-3 text-center text-muted">Belum ada riwayat stok.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-line font-semibold">
                <td colspan="{{ $location ? 6 : 7 }}" class="py-2 pr-2 text-right">Total nilai (awal {{ rupiah(collect($rows)->sum('opening_value')) }})</td>
                <td class="py-2 pr-2 text-right">{{ rupiah(collect($rows)->sum('in_value')) }}</td>
                <td class="py-2 pr-2 text-right">{{ rupiah(collect($rows)->sum('out_value')) }}</td>
                <td class="py-2 text-right">{{ rupiah(collect($rows)->sum('closing_value')) }}</td>
            </tr>
        </tfoot>
    </table>
</x-sim.print>
