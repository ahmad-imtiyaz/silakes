<div>
    <x-ui.page-header title="Rekap kas harian" description="Semua kuitansi pada tanggal terpilih, dikelompokkan per cara bayar. Koreksi tampil sebagai angka negatif.">
        <x-slot:actions>
            <div class="w-44"><flux:input wire:model.live="date" type="date" aria-label="Tanggal rekap" /></div>
            <flux:button icon="printer" :href="route('sim.billing.cash.print', [$workspace, 'tanggal' => $date])" target="_blank">Cetak rekap</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($report['methods'] as $value => $row)
            <x-ui.stat :label="$row['label']" :value="rupiah($row['total'])" :icon="match ($value) { 'cash' => 'banknotes', 'non_cash' => 'credit-card', default => 'shield-check' }"
                :tone="match ($value) { 'cash' => 'success', 'non_cash' => 'sky', default => 'teal' }" :hint="$row['count'].' kuitansi'" />
        @endforeach
        <x-ui.stat label="Total bersih" :value="rupiah($report['net'])" icon="calculator" :hint="$report['corrections'] < 0 ? 'Termasuk koreksi '.rupiah($report['corrections']) : 'Tanpa koreksi'" />
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($report['payments']->isEmpty())
            <x-ui.empty-state title="Belum ada penerimaan pada tanggal ini" description="Kuitansi muncul di sini setelah kasir menerima pembayaran. Pilih tanggal lain untuk melihat rekap sebelumnya." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">Jam</th><th class="px-5 py-2.5">Kuitansi</th><th class="px-5 py-2.5">Pasien</th><th class="px-5 py-2.5">Cara bayar</th><th class="px-5 py-2.5 text-right">Jumlah</th><th class="px-5 py-2.5">Kasir</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($report['payments'] as $payment)
                            @php($isCorrection = (float) $payment->amount < 0)
                            <tr wire:key="p-{{ $payment->id }}" @class(['bg-danger-bg/40' => $isCorrection])>
                                <td class="px-5 py-2.5 text-xs text-muted">{{ $payment->paid_at->format('H:i') }}</td>
                                <td class="px-5 py-2.5">
                                    <a href="{{ route('sim.billing.show', [$workspace, $payment->sim_bill_id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $payment->receipt_number }}</a>
                                    <div class="text-xs text-muted">{{ $payment->bill->bill_number }}</div>
                                    @if ($isCorrection)<div class="text-xs text-danger-text">Koreksi atas {{ $payment->correctedPayment?->receipt_number }}</div>@endif
                                </td>
                                <td class="px-5 py-2.5"><x-sim.patient :patient="$payment->bill->visit->patient" /></td>
                                <td class="px-5 py-2.5">{{ $payment->method->label() }}</td>
                                <td @class(['px-5 py-2.5 text-right font-semibold whitespace-nowrap', 'text-danger-text' => $isCorrection, 'text-ink' => ! $isCorrection])>{{ rupiah($payment->amount) }}</td>
                                <td class="px-5 py-2.5 text-xs">{{ $payment->receiver?->name ?? '–' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-line bg-surface/60">
                            <td colspan="4" class="px-5 py-3 text-right font-bold text-ink">Total bersih</td>
                            <td class="px-5 py-3 text-right text-base font-extrabold text-primary-800">{{ rupiah($report['net']) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-ui.card>
</div>
