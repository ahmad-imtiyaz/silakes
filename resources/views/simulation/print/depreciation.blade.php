{{-- Daftar penyusutan aset satu bulan (U-05C Tahap 3, rancangan 18 bagian E). Angka sama dengan layar dan ekspor
     (AssetReports): penetapan PSY- bila sudah ada, pratinjau jadwal bila belum. --}}
<x-sim.print :title="'Daftar Penyusutan '.$report['month']->translatedFormat('F Y')" :facility="$facility" wide footer="Daftar latihan untuk aset fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Daftar Penyusutan Aset</h1>
            <div class="mt-1 text-sm font-semibold">{{ $report['month']->translatedFormat('F Y') }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $report['run'] ? 'Ditetapkan '.$report['run']->run_number : 'Pratinjau (belum ditetapkan)' }}</div>
        </div>
    </div>

    <p class="mb-4 text-xs text-muted">Garis lurus: (harga perolehan − nilai sisa) ÷ umur manfaat (bulan), mulai bulan setelah bulan perolehan. Pusat biaya dari lokasi aset.</p>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">No. aset</th><th class="py-1.5 pr-3">Nama</th><th class="py-1.5 pr-3">Lokasi</th><th class="py-1.5 pr-3">Pusat biaya</th><th class="py-1.5 pr-3 text-right">Perolehan</th><th class="py-1.5 pr-3 text-right">Bulan ke-</th><th class="py-1.5 pr-3 text-right">Penyusutan</th><th class="py-1.5 pr-3 text-right">Akumulasi</th><th class="py-1.5 text-right">Nilai buku</th></tr></thead>
        <tbody>
            @forelse ($report['lines'] as $line)
                <tr class="border-b border-line"><td class="py-1.5 pr-3 font-mono">{{ $line['asset_number'] }}</td><td class="py-1.5 pr-3">{{ $line['name'] }}</td><td class="py-1.5 pr-3">{{ $line['location'] }}</td><td class="py-1.5 pr-3">{{ $line['center_code'] }}</td><td class="py-1.5 pr-3 text-right">{{ rupiah($line['cost']) }}</td><td class="py-1.5 pr-3 text-right">{{ $line['month_number'] }}/{{ $line['life'] }}</td><td class="py-1.5 pr-3 text-right font-semibold">{{ rupiah($line['amount']) }}</td><td class="py-1.5 pr-3 text-right">{{ rupiah($line['accumulated']) }}</td><td class="py-1.5 text-right">{{ rupiah($line['book_value']) }}</td></tr>
            @empty
                <tr><td colspan="9" class="py-2 text-muted">Tidak ada aset yang disusutkan pada bulan ini.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-line font-semibold"><td colspan="6" class="py-2 pr-3 text-right">Total</td><td class="py-2 pr-3 text-right">{{ rupiah($report['total']) }}</td><td colspan="2"></td></tr>
        </tfoot>
    </table>

    <h2 class="mb-2 text-base font-bold">Per pusat biaya</h2>
    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Pusat biaya</th><th class="py-1.5 pr-3 text-right">Aset</th><th class="py-1.5 text-right">Penyusutan</th></tr></thead>
        <tbody>
            @foreach ($report['centers'] as $center)
                <tr class="border-b border-line"><td class="py-1.5 pr-3">{{ $center['code'] }} · {{ $center['name'] }}</td><td class="py-1.5 pr-3 text-right">{{ $center['count'] }}</td><td class="py-1.5 text-right font-semibold">{{ rupiah($center['amount']) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Disusun (Petugas Gudang Umum)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">&nbsp;</div>
        </div>
        <div>
            <div class="text-xs text-muted">Ditetapkan (Bagian Keuangan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $report['run']?->poster?->name ?? '–' }}</div>
        </div>
    </div>
</x-sim.print>
