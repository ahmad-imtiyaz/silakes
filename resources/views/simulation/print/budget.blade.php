{{-- Usulan anggaran satu pusat biaya (keluaran U-05B "Rencana anggaran"). --}}
<x-sim.print :title="'Usulan Anggaran '.$budget->budget_number" :facility="$facility" wide footer="Usulan anggaran latihan fasilitas fiktif; angka bukan anggaran sungguhan.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Usulan Anggaran</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $budget->budget_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $budget->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm sm:grid-cols-4">
        <div><dt class="text-xs text-muted">Pusat biaya</dt><dd class="font-semibold">{{ $budget->costCenter->label() }}</dd></div>
        <div><dt class="text-xs text-muted">Tahun anggaran</dt><dd class="font-semibold">{{ $budget->fiscal_year }}</dd></div>
        <div><dt class="text-xs text-muted">Diajukan</dt><dd class="font-semibold">{{ $budget->submitted_at?->translatedFormat('d M Y') ?? '–' }}</dd></div>
        <div><dt class="text-xs text-muted">Jumlah usulan</dt><dd class="font-semibold">{{ rupiah($budget->total()) }}</dd></div>
    </dl>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-3">No.</th><th class="py-1.5 pr-3">Akun</th><th class="py-1.5 pr-3">Uraian</th><th class="py-1.5 pr-3 text-right">Volume</th>
                <th class="py-1.5 pr-3 text-right">Harga satuan</th><th class="py-1.5 pr-3">Sumber dana</th><th class="py-1.5 text-right">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($budget->lines as $line)
                <tr class="border-b border-line">
                    <td class="py-1.5 pr-3">{{ $loop->iteration }}</td>
                    <td class="py-1.5 pr-3"><span class="font-mono">{{ $line->account->code }}</span> {{ $line->account->name }}</td>
                    <td class="py-1.5 pr-3">{{ $line->description }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-3 text-right">{{ number_format((float) $line->volume, (float) $line->volume == (int) $line->volume ? 0 : 2, ',', '.') }} {{ $line->unit }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-3 text-right">{{ rupiah($line->unit_price) }}</td>
                    <td class="py-1.5 pr-3">{{ $line->funding_source->label() }}</td>
                    <td class="whitespace-nowrap py-1.5 text-right font-semibold">{{ rupiah($line->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-line font-semibold"><td colspan="6" class="py-2 pr-3 text-right">Jumlah usulan</td><td class="py-2 text-right">{{ rupiah($budget->total()) }}</td></tr>
        </tfoot>
    </table>

    <div class="mb-6 space-y-1 text-sm">
        @if ($budget->notes)<p>Catatan: {{ $budget->notes }}</p>@endif
        @if ($budget->decision_note)<p>Catatan keputusan: {{ $budget->decision_note }}</p>@endif
    </div>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Diusulkan{{ $proposerRole ? ' ('.$proposerRole.')' : '' }}</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $budget->proposer?->name ?? 'Paket data' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">{{ $budget->status === \App\Enums\BudgetStatus::Rejected ? 'Ditolak' : 'Disetujui' }} (Pemberi Persetujuan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $budget->decided_at ? ($budget->decider?->name ?? 'Paket data').' · '.$budget->decided_at->translatedFormat('d M Y') : ' ' }}</div>
        </div>
    </div>
</x-sim.print>
