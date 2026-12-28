{{-- Bukti retur ke pemasok (RTR-) atau berita acara pemusnahan (MUS-) untuk satu stok tertahan. --}}
@php($disposed = $hold->status === \App\Enums\StockHoldStatus::Disposed)
<x-sim.print :title="($disposed ? 'Pemusnahan ' : 'Retur ').$hold->follow_up_number" :facility="$facility" footer="Bukti latihan tindak lanjut stok tertahan fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $disposed ? 'Berita Acara Pemusnahan Barang' : 'Bukti Retur Barang ke Pemasok' }}</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $hold->follow_up_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Tanggal</div>
            <div class="font-semibold">{{ $hold->follow_up_at?->translatedFormat('d M Y H:i') }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Barang</dt><dd class="font-semibold">{{ $hold->item->name }} ({{ $hold->item->code }})</dd></div>
        <div><dt class="text-xs text-muted">No. bets · kedaluwarsa</dt><dd class="font-semibold"><span class="font-mono">{{ $hold->batch_number }}</span> · {{ $hold->expires_on?->translatedFormat('d M Y') ?? '–' }}</dd></div>
        <div><dt class="text-xs text-muted">Jumlah</dt><dd class="font-semibold">{{ $hold->item->quantityLabel($hold->quantity) }}</dd></div>
        <div><dt class="text-xs text-muted">Penyebab</dt><dd class="font-semibold">{{ $hold->reason->label() }}: {{ $hold->cause }}</dd></div>
        <div><dt class="text-xs text-muted">Ditahan</dt><dd class="font-semibold">{{ $hold->hold_number }} · {{ $hold->held_at->translatedFormat('d M Y') }}, dari {{ $hold->source->name }} ke {{ $hold->quarantine->name }}</dd></div>
        <div><dt class="text-xs text-muted">{{ $disposed ? 'Cara / alasan pemusnahan' : 'Dikembalikan ke' }}</dt><dd class="font-semibold">{{ $disposed ? ($hold->disposal_request_note ?? '–') : ($hold->supplier?->name ?? '–') }}</dd></div>
    </dl>

    @if ($hold->follow_up_note || $hold->decision_note)
        <div class="mb-6 space-y-1 text-sm">
            @if ($hold->follow_up_note)<p>Catatan: {{ $hold->follow_up_note }}</p>@endif
            @if ($hold->decision_note)<p>Catatan persetujuan: {{ $hold->decision_note }}</p>@endif
        </div>
    @endif

    <div class="grid grid-cols-3 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Ditahan oleh</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $hold->holder?->name ?? '–' }}</div>
        </div>
        @if ($disposed)
            <div>
                <div class="text-xs text-muted">Diajukan (petugas gudang)</div>
                <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $hold->disposalRequester?->name ?? '–' }}</div>
            </div>
            <div>
                <div class="text-xs text-muted">Disetujui (Pemberi Persetujuan)</div>
                <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $hold->decider?->name ?? '–' }}</div>
            </div>
        @else
            <div>
                <div class="text-xs text-muted">Diserahkan (petugas gudang)</div>
                <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $hold->followUpUser?->name ?? '–' }}</div>
            </div>
            <div>
                <div class="text-xs text-muted">Diterima pemasok</div>
                <div class="mt-12 border-t border-line pt-1 font-semibold">&nbsp;</div>
            </div>
        @endif
    </div>
</x-sim.print>
