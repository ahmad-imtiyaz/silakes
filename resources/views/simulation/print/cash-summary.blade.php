<x-sim.print :title="$title" :facility="$facility">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Rekap Kas Harian</h1>
    <p class="mb-6 text-sm text-muted">Tanggal {{ $report['date']->translatedFormat('l, d M Y') }}</p>

    <table class="mb-6 w-full text-left text-sm">
        <thead class="border-b border-line text-xs font-semibold uppercase text-muted">
            <tr><th class="py-2">Cara bayar</th><th class="py-2 text-right">Kuitansi</th><th class="py-2 text-right">Jumlah</th></tr>
        </thead>
        <tbody class="divide-y divide-line">
            @foreach ($report['methods'] as $row)
                <tr><td class="py-1.5">{{ $row['label'] }}</td><td class="py-1.5 text-right">{{ $row['count'] }}</td><td class="py-1.5 text-right">{{ rupiah($row['total']) }}</td></tr>
            @endforeach
        </tbody>
        <tfoot class="border-t-2 border-line">
            <tr><td colspan="2" class="py-1.5 text-right">Penerimaan</td><td class="py-1.5 text-right">{{ rupiah($report['gross']) }}</td></tr>
            <tr><td colspan="2" class="py-1.5 text-right">Koreksi</td><td class="py-1.5 text-right">{{ rupiah($report['corrections']) }}</td></tr>
            <tr class="font-bold"><td colspan="2" class="py-1.5 text-right">Total bersih</td><td class="py-1.5 text-right">{{ rupiah($report['net']) }}</td></tr>
        </tfoot>
    </table>

    <h2 class="mb-2 text-sm font-bold">Daftar kuitansi</h2>
    @if ($report['payments']->isEmpty())
        <p class="text-sm text-muted">Tidak ada penerimaan pada tanggal ini.</p>
    @else
        <table class="w-full text-left text-xs">
            <thead class="border-b border-line font-semibold uppercase text-muted">
                <tr><th class="py-1.5">Jam</th><th class="py-1.5">Kuitansi</th><th class="py-1.5">Pasien</th><th class="py-1.5">Cara bayar</th><th class="py-1.5 text-right">Jumlah</th><th class="py-1.5">Kasir</th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($report['payments'] as $payment)
                    <tr>
                        <td class="py-1.5">{{ $payment->paid_at->format('H:i') }}</td>
                        <td class="py-1.5 font-mono">{{ $payment->receipt_number }}</td>
                        <td class="py-1.5">{{ $payment->bill->visit->patient->name }} ({{ $payment->bill->visit->patient->rm_number }})</td>
                        <td class="py-1.5">{{ $payment->method->label() }}</td>
                        <td class="py-1.5 text-right">{{ rupiah($payment->amount) }}</td>
                        <td class="py-1.5">{{ $payment->receiver?->name ?? '–' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-sim.print>
