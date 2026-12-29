{{-- Bukti jurnal U-05B (langkah 24-3): baris debit-kredit, dokumen asal, penyusun, penyetuju, dan pemosting. --}}
<x-sim.print :title="'Bukti Jurnal '.($journal->journal_number ?? $journal->label())" :facility="$facility" footer="Jurnal latihan fasilitas fiktif, bukan catatan akuntansi resmi.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Bukti Jurnal</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $journal->journal_number ?? 'Belum bernomor ('.$journal->status->label().')' }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Tanggal jurnal</div>
            <div class="font-semibold">{{ $journal->journal_date->translatedFormat('d M Y') }}</div>
            <div class="mt-1 text-xs">{{ $journal->kind->label() }} · {{ $journal->status->label() }}{{ $journal->reversed_at ? ' · dibalik' : '' }}{{ $journal->is_late ? ' · terlambat' : '' }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div class="col-span-2"><dt class="text-xs text-muted">Keterangan</dt><dd class="font-semibold">{{ $journal->description }}</dd></div>
        @if ($journal->source_number)
            <div><dt class="text-xs text-muted">Dokumen asal</dt><dd class="font-semibold"><span class="font-mono">{{ $journal->source_number }}</span> · {{ $journal->source_type?->label() }}</dd></div>
            <div><dt class="text-xs text-muted">Tanggal dokumen</dt><dd class="font-semibold">{{ $journal->source_date?->translatedFormat('d M Y') ?? '–' }}</dd></div>
        @endif
        @if ($journal->support_note)
            <div class="col-span-2"><dt class="text-xs text-muted">Dokumen pendukung</dt><dd class="font-semibold">{{ $journal->support_note }}</dd></div>
        @endif
        @if ($journal->reverses)
            <div class="col-span-2"><dt class="text-xs text-muted">Membalik jurnal</dt><dd class="font-semibold"><span class="font-mono">{{ $journal->reverses->journal_number }}</span> · alasan: {{ $journal->reason }}</dd></div>
        @endif
    </dl>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Kode</th><th class="py-1.5 pr-3">Akun</th><th class="py-1.5 pr-3">Pusat biaya</th><th class="py-1.5 pr-3 text-right">Debit</th><th class="py-1.5 text-right">Kredit</th></tr>
        </thead>
        <tbody>
            @foreach ($journal->lines as $line)
                <tr class="border-b border-line">
                    <td class="py-1.5 pr-3 font-mono">{{ $line->account->code }}</td>
                    <td @class(['py-1.5 pr-3', 'pl-6' => (float) $line->credit > 0])>{{ $line->account->name }}</td>
                    <td class="py-1.5 pr-3">{{ $line->costCenter?->code ?? '–' }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-3 text-right">{{ (float) $line->debit > 0 ? rupiah($line->debit) : '' }}</td>
                    <td class="whitespace-nowrap py-1.5 text-right">{{ (float) $line->credit > 0 ? rupiah($line->credit) : '' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr class="border-t-2 border-line font-semibold"><td colspan="3" class="py-2 pr-3 text-right">Jumlah</td><td class="whitespace-nowrap py-2 pr-3 text-right">{{ rupiah($journal->total_debit) }}</td><td class="whitespace-nowrap py-2 text-right">{{ rupiah($journal->total_credit) }}</td></tr></tfoot>
    </table>

    <div class="grid grid-cols-3 gap-6 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Disusun ({{ $roles['preparer'] ?? 'Bagian Keuangan' }})</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $journal->preparer?->name ?? ($journal->kind === \App\Enums\JournalKind::Opening ? 'Paket data' : '–') }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Disetujui ({{ $roles['decider'] ?? 'Pemberi Persetujuan' }})</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $journal->decider?->name ?? ($journal->kind->needsApproval() ? '–' : 'Tidak perlu persetujuan') }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Diposting ({{ $roles['poster'] ?? 'Bagian Keuangan' }})</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $journal->poster?->name ?? ($journal->posted_at ? 'Paket data' : 'Belum diposting') }}</div>
        </div>
    </div>
</x-sim.print>
