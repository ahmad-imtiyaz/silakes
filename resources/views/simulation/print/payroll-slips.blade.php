{{-- Slip gaji per pegawai (langkah 24-5), satu slip per halaman. Setiap slip memuat label simulasinya sendiri. --}}
<x-sim.print :title="($lines->count() === 1 ? 'Slip Gaji '.$lines->first()->employee_number : 'Slip Gaji').' '.$payroll->payroll_number" :facility="$facility" footer="Slip gaji latihan pegawai fiktif; bukan bukti penghasilan resmi.">
    @foreach ($lines as $line)
        <section @if (! $loop->last) style="break-after: page; margin-bottom: 2.5rem" @endif class="rounded-xl border border-line p-6">
            @if (! $loop->first)
                <div class="mb-4 rounded-lg border-2 border-warning bg-warning-bg px-3 py-1.5 text-center text-[11px] font-extrabold tracking-wide text-warning-text">DATA SIMULASI – BUKAN DATA PASIEN NYATA</div>
            @endif
            <div class="mb-4 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h1 class="font-display text-xl font-extrabold text-primary-900">Slip Gaji</h1>
                    <div class="text-sm text-ink-2">Bulan {{ $payroll->period->translatedFormat('F Y') }} · <span class="font-mono">{{ $payroll->payroll_number }}</span></div>
                </div>
                <div class="text-right text-sm">
                    <div class="font-semibold">{{ $line->employee_name }}</div>
                    <div class="font-mono text-xs">{{ $line->employee_number }}</div>
                    <div class="text-xs text-muted">{{ $line->profession }}{{ $line->position ? ' · '.$line->position : '' }}</div>
                </div>
            </div>

            <dl class="mb-4 grid grid-cols-3 gap-3 rounded-lg bg-surface p-3 text-xs">
                <div><dt class="text-muted">Kelompok penggajian</dt><dd class="font-semibold">{{ $line->payroll_group->label() }}</dd></div>
                <div><dt class="text-muted">Hari dibayar</dt><dd class="font-semibold">{{ $line->days_paid }} dari {{ $line->days_in_month }} hari{{ $line->isProrated() ? ' (prorata)' : '' }}</dd></div>
                <div><dt class="text-muted">Pusat biaya</dt><dd class="font-semibold">{{ implode(', ', array_map(fn ($part) => $part['code'] ?? '–', (array) $line->cost_split)) }}</dd></div>
            </dl>

            <div class="grid grid-cols-2 gap-6 text-sm">
                <table class="w-full border-collapse text-left">
                    <thead><tr class="border-b-2 border-line text-xs text-muted"><th class="py-1.5">Penghasilan</th><th class="py-1.5 text-right">Jumlah</th></tr></thead>
                    <tbody>
                        <tr class="border-b border-line"><td class="py-1.5">{{ $line->payroll_group === \App\Enums\PayrollGroup::Honorarium ? 'Honor tetap' : 'Gaji pokok' }}</td><td class="py-1.5 text-right">{{ rupiah($line->base_salary) }}</td></tr>
                        <tr class="border-b border-line"><td class="py-1.5">Tunjangan tetap</td><td class="py-1.5 text-right">{{ rupiah($line->allowance) }}</td></tr>
                        @if ($line->isProrated())
                            <tr class="border-b border-line text-xs text-muted"><td class="py-1.5">Setelah prorata ({{ $line->days_paid }}/{{ $line->days_in_month }})</td><td class="py-1.5 text-right">{{ rupiah($line->salary_amount) }}</td></tr>
                        @endif
                        <tr class="border-b border-line"><td class="py-1.5">Lembur{{ $line->overtimeRecaps() ? ' ('.implode(', ', $line->overtimeRecaps()).')' : '' }}</td><td class="py-1.5 text-right">{{ rupiah($line->overtime) }}</td></tr>
                    </tbody>
                    <tfoot><tr class="font-semibold"><td class="py-2">Bruto</td><td class="py-2 text-right">{{ rupiah($line->gross) }}</td></tr></tfoot>
                </table>
                <table class="w-full border-collapse text-left">
                    <thead><tr class="border-b-2 border-line text-xs text-muted"><th class="py-1.5">Potongan latihan</th><th class="py-1.5 text-right">Jumlah</th></tr></thead>
                    <tbody>
                        <tr class="border-b border-line"><td class="py-1.5">Iuran latihan {{ angka($settings->contributionRate) }}%</td><td class="py-1.5 text-right">{{ rupiah($line->contribution) }}</td></tr>
                        <tr class="border-b border-line"><td class="py-1.5">Pajak latihan {{ angka($settings->taxRate) }}% di atas {{ rupiah($settings->taxThreshold) }}</td><td class="py-1.5 text-right">{{ rupiah($line->tax) }}</td></tr>
                    </tbody>
                    <tfoot><tr class="font-semibold"><td class="py-2">Jumlah potongan</td><td class="py-2 text-right">{{ rupiah((float) $line->contribution + (float) $line->tax) }}</td></tr></tfoot>
                </table>
            </div>

            <div class="mt-4 flex items-center justify-between rounded-lg bg-primary-50 px-4 py-3">
                <span class="text-sm font-semibold text-primary-800">Gaji neto diterima</span>
                <span class="font-display text-2xl font-extrabold text-primary-900">{{ rupiah($line->net) }}</span>
            </div>
            <p class="mt-2 text-[11px] text-muted">Persentase potongan adalah angka latihan dari paket data, bukan aturan pajak atau iuran resmi.{{ $payroll->payment_number ? ' Dibayar dengan '.$payroll->payment_number.'.' : ' Belum dibayar.' }}</p>
        </section>
    @endforeach
</x-sim.print>
