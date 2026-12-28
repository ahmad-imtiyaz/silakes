{{-- Bukti rekap lembur disetujui yang diteruskan Bagian SDM ke keuangan (aliran U-05A → U-05B). --}}
<x-sim.print :title="'Rekap Lembur '.$recap->recap_number" :facility="$facility" footer="Biaya lembur = jam × tarif lembur per jam fiktif; bukan rumus upah lembur resmi.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Rekap Lembur Disetujui</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $recap->recap_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Bulan lembur</div>
            <div class="font-semibold">{{ $recap->period->translatedFormat('F Y') }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-3 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Diteruskan ke</dt><dd class="font-semibold">Bagian Keuangan (U-05B)</dd></div>
        <div><dt class="text-xs text-muted">Waktu diteruskan</dt><dd class="font-semibold">{{ $recap->forwarded_at->translatedFormat('d M Y H.i') }}</dd></div>
        <div><dt class="text-xs text-muted">Jumlah</dt><dd class="font-semibold">{{ angka($recap->total_hours) }} jam · {{ rupiah($recap->total_amount) }}</dd></div>
    </dl>

    @foreach ($recap->breakdown as $center)
        <h2 class="mb-2 mt-4 text-sm font-extrabold text-primary-900">{{ $center['cost_center_code'] ?? '–' }} {{ $center['cost_center_name'] ?? 'Tanpa pusat biaya' }}</h2>
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">No.</th><th class="py-1.5 pr-3">Pegawai</th><th class="py-1.5 pr-3">Unit</th><th class="py-1.5 pr-3">Nomor lembur</th><th class="py-1.5 pr-3 text-right">Jam</th><th class="py-1.5 text-right">Biaya</th></tr>
            </thead>
            <tbody>
                @foreach ($center['employees'] as $person)
                    <tr class="border-b border-line">
                        <td class="py-1.5 pr-3">{{ $loop->iteration }}</td>
                        <td class="py-1.5 pr-3"><span class="font-mono">{{ $person['employee_number'] }}</span> {{ $person['name'] }}</td>
                        <td class="py-1.5 pr-3">{{ $person['unit_code'] ?? '–' }}</td>
                        <td class="py-1.5 pr-3 font-mono">{{ implode(', ', $person['numbers']) }}</td>
                        <td class="py-1.5 pr-3 text-right">{{ angka($person['hours']) }}</td>
                        <td class="py-1.5 text-right">{{ rupiah($person['amount']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr class="border-t-2 border-line font-semibold"><td class="py-2 pr-3" colspan="4">Jumlah pusat biaya</td><td class="py-2 pr-3 text-right">{{ angka($center['hours']) }}</td><td class="py-2 text-right">{{ rupiah($center['amount']) }}</td></tr>
            </tfoot>
        </table>
    @endforeach

    <p class="mt-4 text-xs text-muted">Rincian per pegawai, kode unit, dan periode menjadi bahan baris "Lembur pegawai (U-05A)" pada lembar biaya pusat biaya yang sama di bulan yang sama (menu Biaya Layanan &amp; Unit).</p>

    <div class="mt-10 grid grid-cols-2 gap-8 text-center text-xs">
        <div>
            <div class="text-muted">Diteruskan</div>
            <div class="mt-14 font-semibold">{{ $recap->forwarder?->name ?? '(.................................)' }}</div>
            <div class="text-muted">{{ $forwarderRole ?? 'Bagian SDM' }} (peran simulasi)</div>
        </div>
        <div>
            <div class="text-muted">Diterima</div>
            <div class="mt-14 font-semibold">(.................................)</div>
            <div class="text-muted">Bagian Keuangan (peran simulasi)</div>
        </div>
    </div>
</x-sim.print>
