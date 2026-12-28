{{-- Berita acara stok opname (keluaran U-05C "Berita acara dan koreksi stok"). --}}
<x-sim.print :title="'Berita Acara Opname '.$opname->opname_number" :facility="$facility" wide footer="Berita acara latihan stok opname fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Berita Acara Stok Opname</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $opname->opname_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $opname->status->label() }}</div>
        </div>
    </div>

    @php($counted = $opname->lines->whereNotNull('physical_quantity'))
    @php($differences = $counted->filter(fn ($line) => $line->difference() !== 0))
    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm sm:grid-cols-4">
        <div><dt class="text-xs text-muted">Lokasi</dt><dd class="font-semibold">{{ $opname->location->name }}</dd></div>
        <div><dt class="text-xs text-muted">Dimulai</dt><dd class="font-semibold">{{ $opname->started_at->translatedFormat('d M Y H:i') }}</dd></div>
        <div><dt class="text-xs text-muted">Bets dihitung</dt><dd class="font-semibold">{{ $counted->count() }} dari {{ $opname->lines->count() }}</dd></div>
        <div><dt class="text-xs text-muted">Bets berselisih</dt><dd class="font-semibold">{{ $differences->count() }}</dd></div>
    </dl>

    <p class="mb-3 text-sm">Pada tanggal {{ $opname->started_at->translatedFormat('d F Y') }} telah dilakukan penghitungan fisik persediaan di {{ $opname->location->name }} dengan hasil sebagai berikut:</p>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-2">Barang</th><th class="py-1.5 pr-2">No. bets</th><th class="py-1.5 pr-2">Kedaluwarsa</th>
                <th class="py-1.5 pr-2 text-right">Saldo sistem</th><th class="py-1.5 pr-2 text-right">Fisik</th><th class="py-1.5 pr-2 text-right">Selisih</th>
                <th class="py-1.5 pr-2">Alasan selisih</th><th class="py-1.5 text-right">Saldo setelah koreksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($opname->lines as $line)
                @php($difference = $line->difference())
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-2"><span class="font-semibold">{{ $line->item->name }}</span> <span class="text-muted">({{ $line->item->base_unit }})</span></td>
                    <td class="py-1.5 pr-2 font-mono">{{ $line->batch->batch_number }}</td>
                    <td class="py-1.5 pr-2">{{ $line->batch->expires_on?->translatedFormat('d M Y') ?? '–' }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ number_format($line->system_quantity, 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-2 text-right font-semibold">{{ $line->physical_quantity === null ? '–' : number_format($line->physical_quantity, 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ $difference === null ? '–' : ($difference > 0 ? '+' : '').number_format($difference, 0, ',', '.') }}</td>
                    <td class="py-1.5 pr-2">{{ $line->difference_reason ?? '–' }}</td>
                    <td class="py-1.5 text-right font-semibold">{{ $line->quantity_after === null ? '–' : number_format($line->quantity_after, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="mb-6 space-y-1 text-sm">
        @if ($opname->status === \App\Enums\StockOpnameStatus::Approved)
            <p>Koreksi stok disetujui pada {{ $opname->decided_at?->translatedFormat('d M Y H:i') }} dan dicatat di kartu stok dengan rujukan {{ $opname->opname_number }}.</p>
        @elseif ($opname->status === \App\Enums\StockOpnameStatus::Rejected)
            <p>Hasil opname ditolak pada {{ $opname->decided_at?->translatedFormat('d M Y H:i') }}; saldo tidak dikoreksi.</p>
        @elseif ($opname->status === \App\Enums\StockOpnameStatus::Cancelled)
            <p>Opname dibatalkan: {{ $opname->cancel_reason }}</p>
        @else
            <p>Koreksi stok belum disetujui; saldo sistem belum berubah.</p>
        @endif
        @if ($opname->notes)<p>Catatan: {{ $opname->notes }}</p>@endif
        @if ($opname->decision_note)<p>Catatan keputusan: {{ $opname->decision_note }}</p>@endif
    </div>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Petugas penghitung ({{ $opname->location->name }})</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $opname->counter?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Pemberi Persetujuan</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $opname->decider?->name ?? '–' }}</div>
        </div>
    </div>
</x-sim.print>
