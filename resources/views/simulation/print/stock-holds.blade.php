{{-- Daftar stok tertahan dan tindak lanjut (keluaran U-05C "Daftar stok tertahan dan tindak lanjut"). --}}
<x-sim.print title="Daftar Stok Tertahan" :facility="$facility" wide footer="Daftar latihan stok tertahan fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Daftar Stok Tertahan dan Tindak Lanjut</h1>
            <div class="mt-1 text-sm text-muted">Per {{ now()->translatedFormat('d M Y H:i') }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Belum ditindaklanjuti</div>
            <div class="font-semibold">{{ $holds->filter(fn ($hold) => $hold->status->isPending())->count() }} dari {{ $holds->count() }}</div>
        </div>
    </div>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-2">No. tahan</th><th class="py-1.5 pr-2">Tanggal</th><th class="py-1.5 pr-2">Barang</th><th class="py-1.5 pr-2">No. bets</th><th class="py-1.5 pr-2">Kedaluwarsa</th>
                <th class="py-1.5 pr-2">Asal → tujuan</th><th class="py-1.5 pr-2 text-right">Jumlah</th><th class="py-1.5 pr-2">Penyebab</th><th class="py-1.5 pr-2">Status</th><th class="py-1.5">Bukti</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($holds as $hold)
                <tr class="border-b border-line align-top">
                    <td class="whitespace-nowrap py-1.5 pr-2 font-mono">{{ $hold->hold_number }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2">{{ $hold->held_at->translatedFormat('d M Y') }}</td>
                    <td class="py-1.5 pr-2 font-semibold">{{ $hold->item->name }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2 font-mono">{{ $hold->batch_number }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2">{{ $hold->expires_on?->translatedFormat('d M Y') ?? '–' }}</td>
                    <td class="py-1.5 pr-2">{{ $hold->source->name }} → Area Karantina</td>
                    <td class="whitespace-nowrap py-1.5 pr-2 text-right">{{ $hold->item->quantityLabel($hold->quantity) }}</td>
                    <td class="py-1.5 pr-2">{{ $hold->reason->label() }}: {{ $hold->cause }}</td>
                    <td class="py-1.5 pr-2">{{ $hold->status->label() }}</td>
                    <td class="whitespace-nowrap py-1.5 font-mono">{{ $hold->follow_up_number ?? '–' }}@if ($hold->supplier)<br><span class="font-sans">{{ $hold->supplier->name }}</span>@endif</td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-3 text-center text-muted">Belum ada stok tertahan.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-sim.print>
