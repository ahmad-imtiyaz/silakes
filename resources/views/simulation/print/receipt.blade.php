@php($isCorrection = (float) $payment->amount < 0)
<x-sim.print :title="$title" :facility="$facility">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $isCorrection ? 'Bukti Koreksi Pembayaran' : 'Kuitansi Pembayaran' }}</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $payment->receipt_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Tanggal</div>
            <div class="font-semibold">{{ $payment->paid_at->translatedFormat('d M Y H:i') }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Diterima dari</dt><dd class="font-semibold">{{ $bill->visit->patient->name }} <span class="font-mono text-xs text-muted">({{ $bill->visit->patient->rm_number }})</span></dd></div>
        <div><dt class="text-xs text-muted">No. tagihan / kunjungan</dt><dd class="font-mono text-xs font-semibold">{{ $bill->bill_number }} · {{ $bill->visit->visit_number }}</dd></div>
        <div><dt class="text-xs text-muted">Unit layanan</dt><dd class="font-semibold">{{ $bill->visit->serviceUnit->name }}</dd></div>
        <div><dt class="text-xs text-muted">Penjamin</dt><dd class="font-semibold">{{ $bill->payer->name }}</dd></div>
    </dl>

    <table class="mb-6 w-full text-left text-sm">
        <thead class="border-b border-line text-xs font-semibold uppercase text-muted">
            <tr><th class="py-2">Rincian tagihan</th><th class="py-2 text-right">Jumlah</th><th class="py-2 text-right">Subtotal</th></tr>
        </thead>
        <tbody class="divide-y divide-line">
            @foreach ($bill->items as $item)
                <tr><td class="py-1.5">{{ $item->description }}</td><td class="py-1.5 text-right">{{ rtrim(rtrim(number_format((float) $item->qty, 2, ',', '.'), '0'), ',') }} × {{ rupiah($item->unit_price) }}</td><td class="py-1.5 text-right">{{ rupiah($item->amount) }}</td></tr>
            @endforeach
        </tbody>
        <tfoot class="border-t-2 border-line font-semibold">
            <tr><td colspan="2" class="py-2 text-right">Total tagihan</td><td class="py-2 text-right">{{ rupiah($bill->total_amount) }}</td></tr>
        </tfoot>
    </table>

    <div @class(['mb-6 flex items-center justify-between rounded-xl p-4', 'bg-danger-bg' => $isCorrection, 'bg-primary-50' => ! $isCorrection])>
        <div>
            <div class="text-xs text-muted">{{ $isCorrection ? 'Nilai koreksi' : 'Jumlah dibayar' }} · {{ $payment->method->label() }}</div>
            <div @class(['font-display text-3xl font-extrabold', 'text-danger-text' => $isCorrection, 'text-primary-800' => ! $isCorrection])>{{ rupiah($payment->amount) }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Sisa tagihan saat ini</div>
            <div class="font-bold">{{ rupiah($bill->balance()) }}</div>
        </div>
    </div>

    @if ($isCorrection)
        <p class="mb-6 text-sm">Koreksi atas kuitansi <span class="font-mono font-semibold">{{ $payment->correctedPayment?->receipt_number }}</span>. Alasan: {{ $payment->correction_reason }}</p>
    @endif

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Kasir (peran simulasi)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $payment->receiver?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">{{ $isCorrection ? 'Disetujui (Pimpinan)' : 'Penyetor' }}</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $isCorrection ? ($payment->approver?->name ?? '–') : $bill->visit->patient->name }}</div>
        </div>
    </div>
</x-sim.print>
