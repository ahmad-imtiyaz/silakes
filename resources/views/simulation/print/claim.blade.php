{{-- Berkas klaim (draf) atau hasil verifikasi tiruan per kunjungan (langkah 24-5b). --}}
<x-sim.print :title="($claim->isDraft() ? 'Berkas Klaim ' : 'Hasil Verifikasi Klaim ').$claim->claim_number" :facility="$facility" wide footer="Klaim latihan dengan verifikator tiruan; bukan klaim BPJS/asuransi sungguhan dan bukan tarif INA-CBG.">
    <style>@page { size: A4 landscape; margin: 12mm; }</style>
    <div class="mb-5 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $claim->isDraft() ? 'Berkas Klaim (Draf)' : 'Hasil Verifikasi Klaim' }}</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $claim->claim_number }}</div>
        </div>
        <dl class="grid grid-cols-2 gap-x-6 gap-y-1 text-right text-sm">
            <dt class="text-xs text-muted">Penjamin</dt><dd class="font-semibold">{{ $claim->payer?->name }}</dd>
            <dt class="text-xs text-muted">Bulan pelayanan</dt><dd class="font-semibold">{{ $claim->service_month->translatedFormat('F Y') }}</dd>
            <dt class="text-xs text-muted">Jenis</dt><dd class="font-semibold">{{ $claim->kind->label() }}</dd>
            <dt class="text-xs text-muted">Status</dt><dd class="font-semibold">{{ $claim->status->label() }}</dd>
            @if ($claim->verification_reference)
                <dt class="text-xs text-muted">Nomor verifikasi (tiruan)</dt><dd class="font-mono font-semibold">{{ $claim->verification_reference }}</dd>
            @endif
        </dl>
    </div>

    <table class="mb-5 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-2">No.</th>
                <th class="py-1.5 pr-2">Kunjungan</th>
                <th class="py-1.5 pr-2">Pasien</th>
                <th class="py-1.5 pr-2">Diagnosis / kelompok</th>
                <th class="py-1.5 pr-2">Pemeriksaan VK</th>
                <th class="py-1.5 pr-2 text-right">Tagihan</th>
                <th class="py-1.5 pr-2 text-right">Penjamin</th>
                <th class="py-1.5 pr-2 text-right">Disetujui</th>
                <th class="py-1.5 pr-2 text-right">Selisih</th>
                <th class="py-1.5">Hasil</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $index => $item)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-2">{{ $index + 1 }}</td>
                    <td class="py-1.5 pr-2 font-mono">{{ $item->visit?->visit_number }}<div class="font-sans text-muted">{{ $item->visit?->serviceUnit?->name }}</div></td>
                    <td class="py-1.5 pr-2">{{ $item->visit?->patient?->rm_number }}<div>{{ $item->visit?->patient?->name }}</div></td>
                    <td class="py-1.5 pr-2"><span class="font-mono">{{ $item->diagnosis_code ?? '–' }}</span><div>{{ $item->tariff?->label() ?? '' }}</div></td>
                    <td class="py-1.5 pr-2">
                        @php($reasons = collect((array) $item->reasons))
                        @if ($reasons->isEmpty())
                            <span class="text-muted">Belum diverifikasi</span>
                        @else
                            @if ($reasons->where('passed', true)->isNotEmpty())
                                <div>✓ {{ $reasons->where('passed', true)->pluck('code')->implode(', ') }}</div>
                            @endif
                            @foreach ($reasons->where('passed', false) as $reason)
                                <div class="font-semibold">✗ {{ $reason['code'] ?? '' }}: {{ $reason['message'] ?? '' }}</div>
                            @endforeach
                        @endif
                    </td>
                    <td class="py-1.5 pr-2 text-right">{{ rupiah($item->bill_amount) }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ rupiah($item->guarantor_amount) }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ $item->result ? rupiah($item->approved_amount) : '–' }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ $item->result ? rupiah($item->difference) : '–' }}</td>
                    <td class="py-1.5">{{ $item->result?->label() ?? '–' }}{{ $item->follow_up ? ' · '.$item->follow_up->label() : '' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-line font-semibold">
                <td class="py-2" colspan="5">Jumlah ({{ $items->count() }} kunjungan)</td>
                <td class="py-2 pr-2 text-right">{{ rupiah($items->sum(fn ($item) => (float) $item->bill_amount)) }}</td>
                <td class="py-2 pr-2 text-right">{{ rupiah($claim->guarantor_amount) }}</td>
                <td class="py-2 pr-2 text-right">{{ $claim->isDraft() ? '–' : rupiah($claim->approved_amount) }}</td>
                <td class="py-2 pr-2 text-right">{{ $claim->isDraft() ? '–' : rupiah($items->sum(fn ($item) => (float) $item->difference)) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>

    <div class="grid grid-cols-2 gap-6 pt-4 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Disusun (Bagian Keuangan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $claim->preparer?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Verifikator penjamin (tiruan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $claim->verification_reference ?? '–' }}</div>
        </div>
    </div>
</x-sim.print>
