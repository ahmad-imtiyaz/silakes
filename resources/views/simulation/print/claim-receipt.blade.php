{{-- Bukti kas masuk pembayaran klaim penjamin (langkah 24-5b). --}}
<x-sim.print :title="'Bukti Kas Masuk '.$claim->receipt_number" :facility="$facility" footer="Bukti latihan; tidak ada uang yang benar-benar diterima dari penjamin.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Bukti Kas Masuk</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $claim->receipt_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Tanggal terima</div>
            <div class="font-semibold">{{ $claim->paid_on?->translatedFormat('d M Y') }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Diterima dari</dt><dd class="font-semibold">{{ $claim->payer?->name }}</dd></div>
        <div><dt class="text-xs text-muted">Jumlah</dt><dd class="font-display text-xl font-extrabold">{{ rupiah($claim->approved_amount) }}</dd></div>
        <div><dt class="text-xs text-muted">Untuk</dt><dd class="font-semibold">Pembayaran klaim <span class="font-mono">{{ $claim->claim_number }}</span> · bulan pelayanan {{ $claim->service_month->translatedFormat('F Y') }}</dd></div>
        <div><dt class="text-xs text-muted">Cara terima</dt><dd class="font-semibold">Transfer bank (simulasi)</dd></div>
    </dl>

    <table class="mb-6 w-full border-collapse text-left text-sm">
        <tbody>
            <tr class="border-b border-line"><td class="py-1.5">Bagian penjamin kunjungan layak (piutang penjamin)</td><td class="py-1.5 text-right">{{ rupiah($eligibleShare) }}</td></tr>
            <tr class="border-b border-line"><td class="py-1.5">Selisih tarif paket</td><td class="py-1.5 text-right">{{ $difference > 0 ? '+' : '' }}{{ rupiah($difference) }}</td></tr>
        </tbody>
        <tfoot><tr class="border-t-2 border-line font-semibold"><td class="py-2">Jumlah diterima</td><td class="py-2 text-right">{{ rupiah($claim->approved_amount) }}</td></tr></tfoot>
    </table>

    <div class="grid grid-cols-2 gap-6 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Diterima (Bagian Keuangan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $recorderName ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Nomor verifikasi (tiruan)</div>
            <div class="mt-12 border-t border-line pt-1 font-mono font-semibold">{{ $claim->verification_reference }}</div>
        </div>
    </div>
</x-sim.print>
