{{-- Bukti kas keluar pembayaran gaji neto atau setoran potongan gaji (langkah 24-5). --}}
@php($number = $remittance ? $payroll->remittance_number : $payroll->payment_number)
@php($amount = $remittance ? $payroll->deductions() : (float) $payroll->total_net)
@php($date = $remittance ? $payroll->remitted_at : $payroll->paid_at)
<x-sim.print :title="'Bukti Kas Keluar '.$number" :facility="$facility" footer="Bukti latihan; tidak ada uang yang benar-benar dibayarkan atau disetor.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Bukti Kas Keluar</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Tanggal</div>
            <div class="font-semibold">{{ $date?->translatedFormat('d M Y H:i') }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Untuk</dt><dd class="font-semibold">{{ $remittance ? 'Setoran potongan gaji (iuran + pajak latihan)' : 'Pembayaran gaji neto '.$payroll->employee_count.' pegawai' }}</dd></div>
        <div><dt class="text-xs text-muted">Jumlah</dt><dd class="font-display text-xl font-extrabold">{{ rupiah($amount) }}</dd></div>
        <div><dt class="text-xs text-muted">Daftar gaji</dt><dd class="font-semibold"><span class="font-mono">{{ $payroll->payroll_number }}</span> · {{ $payroll->period->translatedFormat('F Y') }}</dd></div>
        <div><dt class="text-xs text-muted">Cara bayar</dt><dd class="font-semibold">Transfer bank (simulasi)</dd></div>
    </dl>

    <table class="mb-6 w-full border-collapse text-left text-sm">
        <tbody>
            @if ($remittance)
                <tr class="border-b border-line"><td class="py-1.5">Iuran latihan</td><td class="py-1.5 text-right">{{ rupiah($payroll->total_contribution) }}</td></tr>
                <tr class="border-b border-line"><td class="py-1.5">Pajak latihan</td><td class="py-1.5 text-right">{{ rupiah($payroll->total_tax) }}</td></tr>
            @else
                <tr class="border-b border-line"><td class="py-1.5">Bruto (gaji & tunjangan + lembur)</td><td class="py-1.5 text-right">{{ rupiah($payroll->total_gross) }}</td></tr>
                <tr class="border-b border-line"><td class="py-1.5">Dikurangi potongan latihan</td><td class="py-1.5 text-right">−{{ rupiah($payroll->deductions()) }}</td></tr>
            @endif
        </tbody>
        <tfoot><tr class="border-t-2 border-line font-semibold"><td class="py-2">Jumlah dibayar</td><td class="py-2 text-right">{{ rupiah($amount) }}</td></tr></tfoot>
    </table>

    <div class="grid grid-cols-2 gap-6 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Disetujui (Pemberi Persetujuan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $payroll->decider?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Dibayar (Bagian Keuangan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $payerName ?? '–' }}</div>
        </div>
    </div>
</x-sim.print>
