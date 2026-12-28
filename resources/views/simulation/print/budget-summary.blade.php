{{-- Ringkasan realisasi anggaran (keluaran U-05B "Ringkasan realisasi anggaran"). --}}
<x-sim.print :title="'Ringkasan Realisasi Anggaran '.$summary->year" :facility="$facility" wide footer="Ringkasan latihan fasilitas fiktif. Komitmen dari pesanan logistik; realisasi dari tagihan pemasok yang sudah dibayar.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Ringkasan Realisasi Anggaran</h1>
            <div class="mt-1 text-sm text-muted">Tahun anggaran {{ $summary->year }} · {{ $center?->label() ?? 'semua pusat biaya' }} · per {{ now()->translatedFormat('d M Y H:i') }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm sm:grid-cols-4">
        <div><dt class="text-xs text-muted">Pagu</dt><dd class="font-semibold">{{ rupiah($summary->ceiling()) }}</dd></div>
        <div><dt class="text-xs text-muted">Komitmen pesanan</dt><dd class="font-semibold">{{ rupiah($summary->commitment()) }}</dd></div>
        <div><dt class="text-xs text-muted">Realisasi</dt><dd class="font-semibold">{{ rupiah($summary->realization()) }}</dd></div>
        <div><dt class="text-xs text-muted">Sisa</dt><dd class="font-semibold">{{ rupiah($summary->remaining()) }}</dd></div>
    </dl>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-3">Pusat biaya</th><th class="py-1.5 pr-3">Akun</th><th class="py-1.5 pr-3 text-right">Pagu</th>
                <th class="py-1.5 pr-3 text-right">Komitmen</th><th class="py-1.5 pr-3 text-right">Realisasi</th><th class="py-1.5 pr-3 text-right">Sisa</th><th class="py-1.5">Dokumen asal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($summary->rows as $row)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-3">{{ $row->costCenter?->label() ?? 'Belum dipasang' }}</td>
                    <td class="py-1.5 pr-3">{{ $row->account?->label() ?? 'Belum dipasang' }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-3 text-right">{{ rupiah($row->ceiling) }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-3 text-right">{{ rupiah($row->commitment) }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-3 text-right">{{ rupiah($row->realization) }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-3 text-right font-semibold">{{ rupiah($row->remaining()) }}{{ $row->isOverCeiling() ? ' (melebihi pagu)' : '' }}</td>
                    <td class="py-1.5 font-mono text-[10px]">{{ implode(', ', [...$row->budgetNumbers, ...$row->orderNumbers, ...$row->paymentNumbers]) ?: '–' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-3 text-center text-muted">Belum ada anggaran atau pesanan pada tahun ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-line font-semibold">
                <td colspan="2" class="py-2 pr-3 text-right">Jumlah</td>
                <td class="py-2 pr-3 text-right">{{ rupiah($summary->ceiling()) }}</td>
                <td class="py-2 pr-3 text-right">{{ rupiah($summary->commitment()) }}</td>
                <td class="py-2 pr-3 text-right">{{ rupiah($summary->realization()) }}</td>
                <td class="py-2 pr-3 text-right">{{ rupiah($summary->remaining()) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <p class="text-xs text-muted">Sisa = pagu − komitmen − realisasi. Komitmen dihitung dari tanggal pesanan; realisasi dari tanggal bukti kas keluar.</p>
</x-sim.print>
