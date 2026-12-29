{{-- Usulan kebutuhan (keluaran U-05C "Usulan kebutuhan dan pesanan"): rencana kebutuhan + usulan unit,
     atau usulan pemesanan ulang RPU- (Tahap 3, rumus titik pesan ulang). --}}
@php($reorder = $plan->isReorder())
<x-sim.print :title="($reorder ? 'Usulan Pemesanan Ulang ' : 'Usulan Kebutuhan ').$plan->plan_number" :facility="$facility" wide footer="Usulan latihan untuk fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $reorder ? 'Usulan Pemesanan Ulang' : 'Usulan Kebutuhan Barang' }}</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $plan->plan_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $plan->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm sm:grid-cols-4">
        @if ($reorder)
            <div><dt class="text-xs text-muted">Jenis</dt><dd class="font-semibold">Titik pesan ulang</dd></div>
            <div><dt class="text-xs text-muted">Pemakaian</dt><dd class="font-semibold">30 hari terakhir</dd></div>
        @else
            <div><dt class="text-xs text-muted">Untuk bulan</dt><dd class="font-semibold">{{ $plan->period->translatedFormat('F Y') }}</dd></div>
            <div><dt class="text-xs text-muted">Konsumsi bulan lalu</dt><dd class="font-semibold">{{ $plan->consumption_month->translatedFormat('F Y') }}</dd></div>
        @endif
        <div><dt class="text-xs text-muted">Dihitung</dt><dd class="font-semibold">{{ $plan->calculated_at?->translatedFormat('d M Y H:i') ?? '–' }}</dd></div>
        <div><dt class="text-xs text-muted">Perkiraan nilai</dt><dd class="font-semibold">{{ rupiah($plan->total()) }}</dd></div>
    </dl>

    @if ($reorder)
        <p class="mb-3 text-xs text-muted">Rumus: titik pesan ulang (TPU) = stok minimum + ⌈pemakaian 30 hari × waktu tunggu ÷ 30⌉; barang diusulkan bila stok layak + dalam proses ≤ TPU, jumlah = stok maksimum − (stok layak + dalam proses). Dalam proses = sisa pesanan terbuka + rencana diajukan/disetujui yang belum dipesan.</p>
    @else
        <p class="mb-3 text-xs text-muted">Rumus: kebutuhan = max(konsumsi bulan lalu, usulan unit) + stok minimum − saldo layak (bila negatif → 0). Saldo layak = stok gudang dan unit tanpa karantina dan bets kedaluwarsa.</p>
    @endif

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-2">Barang</th><th class="py-1.5 pr-2">Satuan</th>
                @if ($reorder)
                    <th class="py-1.5 pr-2 text-right">Stok layak</th><th class="py-1.5 pr-2 text-right">Dalam proses</th><th class="py-1.5 pr-2 text-right">Pakai 30 hr</th><th class="py-1.5 pr-2 text-right">Tunggu (hr)</th><th class="py-1.5 pr-2 text-right">Min.</th><th class="py-1.5 pr-2 text-right">TPU</th><th class="py-1.5 pr-2 text-right">Maks.</th>
                @else
                    <th class="py-1.5 pr-2 text-right">Saldo</th><th class="py-1.5 pr-2 text-right">Konsumsi</th><th class="py-1.5 pr-2 text-right">Usulan unit</th><th class="py-1.5 pr-2 text-right">Min.</th>
                @endif
                <th class="py-1.5 pr-2 text-right">Rumus</th><th class="py-1.5 pr-2 text-right">Diusulkan</th><th class="py-1.5 pr-2">Alasan bila diubah</th>
                <th class="py-1.5 pr-2 text-right">Harga</th><th class="py-1.5 text-right">Nilai</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($lines as $line)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-2"><span class="font-semibold">{{ $line->item->name }}</span><br><span class="font-mono text-muted">{{ $line->item->code }}</span></td>
                    <td class="py-1.5 pr-2">{{ $line->item->base_unit }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ number_format($line->stock_on_hand, 0, ',', '.') }}</td>
                    @if ($reorder)
                        <td class="py-1.5 pr-2 text-right">{{ number_format((int) $line->in_process, 0, ',', '.') }}</td>
                        <td class="py-1.5 pr-2 text-right">{{ number_format($line->consumption, 0, ',', '.') }}</td>
                        <td class="py-1.5 pr-2 text-right">{{ $line->lead_time_days }}</td>
                        <td class="py-1.5 pr-2 text-right">{{ number_format($line->min_stock, 0, ',', '.') }}</td>
                        <td class="py-1.5 pr-2 text-right">{{ number_format((int) $line->reorder_point, 0, ',', '.') }}</td>
                        <td class="py-1.5 pr-2 text-right">{{ number_format((int) $line->max_stock, 0, ',', '.') }}</td>
                    @else
                        <td class="py-1.5 pr-2 text-right">{{ number_format($line->consumption, 0, ',', '.') }}</td>
                        <td class="py-1.5 pr-2 text-right">{{ number_format($line->unit_proposal, 0, ',', '.') }}</td>
                        <td class="py-1.5 pr-2 text-right">{{ number_format($line->min_stock, 0, ',', '.') }}</td>
                    @endif
                    <td class="py-1.5 pr-2 text-right">{{ number_format($line->calculated_quantity, 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-2 text-right font-semibold">{{ number_format($line->proposed_quantity, 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-2">{{ $line->adjust_reason ?? '–' }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ rupiah($line->unit_price) }}</td>
                    <td class="py-1.5 text-right">{{ rupiah($line->proposed_quantity * (float) $line->unit_price) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ $reorder ? 14 : 11 }}" class="py-3 text-center text-muted">Tidak ada barang yang perlu dipesan.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-line font-semibold"><td colspan="{{ $reorder ? 13 : 10 }}" class="py-2 pr-2 text-right">Total perkiraan nilai</td><td class="py-2 text-right">{{ rupiah($plan->total()) }}</td></tr>
        </tfoot>
    </table>

    @unless ($reorder)
    <h2 class="mb-2 text-base font-bold">Usulan unit untuk {{ $plan->period->translatedFormat('F Y') }}</h2>
    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Unit</th><th class="py-1.5 pr-3">Barang</th><th class="py-1.5 pr-3 text-right">Jumlah</th><th class="py-1.5">Catatan</th></tr></thead>
        <tbody>
            @forelse ($proposals as $proposal)
                <tr class="border-b border-line"><td class="py-1.5 pr-3">{{ $proposal->location->name }}</td><td class="py-1.5 pr-3">{{ $proposal->item->name }}</td><td class="py-1.5 pr-3 text-right">{{ $proposal->item->quantityLabel($proposal->quantity) }}</td><td class="py-1.5">{{ $proposal->note ?? '–' }}</td></tr>
            @empty
                <tr><td colspan="4" class="py-3 text-center text-muted">Tidak ada usulan unit untuk bulan ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    @endunless

    @if ($plan->notes || $plan->decision_note)
        <div class="mb-6 space-y-1 text-sm">
            @if ($plan->notes)<p>Catatan rencana: {{ $plan->notes }}</p>@endif
            @if ($plan->decision_note)<p>Catatan keputusan: {{ $plan->decision_note }}</p>@endif
        </div>
    @endif

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Disusun (Petugas Pengadaan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $plan->preparer?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">{{ $plan->status === \App\Enums\ProcurementPlanStatus::Rejected ? 'Ditolak' : 'Disetujui' }} (Pemberi Persetujuan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $plan->decider?->name ?? '–' }}</div>
        </div>
    </div>
</x-sim.print>
