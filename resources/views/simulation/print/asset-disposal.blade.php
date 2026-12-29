{{-- Berita acara penghapusan aset (PHA- disetujui, U-05C Tahap 3, rancangan 18 bagian E). --}}
<x-sim.print :title="'Penghapusan Aset '.$disposal->disposal_number" :facility="$facility" footer="Berita acara latihan untuk aset fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Berita Acara Penghapusan Aset</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $disposal->disposal_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Disetujui</div>
            <div class="font-semibold">{{ $disposal->decided_at?->translatedFormat('d M Y H.i') ?? '–' }}</div>
        </div>
    </div>

    <table class="mb-6 w-full border-collapse text-left text-sm">
        <tbody>
            <tr class="border-b border-line"><th class="w-48 py-1.5 pr-3 font-normal text-muted">Nomor aset</th><td class="py-1.5 font-mono font-semibold">{{ $disposal->asset->asset_number }}</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Nama aset</th><td class="py-1.5">{{ $disposal->asset->name }} ({{ $disposal->asset->asset_group->label() }})</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Lokasi terakhir</th><td class="py-1.5">{{ $disposal->asset->location->name ?? '–' }}</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Harga perolehan</th><td class="py-1.5">{{ rupiah((float) $disposal->asset->acquisition_cost) }} ({{ $disposal->asset->acquired_on->translatedFormat('d M Y') }})</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Nilai buku saat dihapus</th><td class="py-1.5 font-semibold">{{ rupiah((float) $disposal->book_value) }}</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Alasan</th><td class="py-1.5">{{ $disposal->reason->label() }}</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Keterangan</th><td class="py-1.5">{{ $disposal->explanation }}</td></tr>
            @if ($disposal->decision_note)<tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Catatan keputusan</th><td class="py-1.5">{{ $disposal->decision_note }}</td></tr>@endif
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Tanggal hapus</th><td class="py-1.5">{{ $disposal->asset->disposed_on?->translatedFormat('d M Y') ?? '–' }} (penyusutan berhenti sesudah bulan ini)</td></tr>
        </tbody>
    </table>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Diajukan ({{ $requesterRole ?? 'Petugas Gudang Umum' }})</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $disposal->requester?->name ?? '–' }}</div>
            <div class="text-xs text-muted">{{ $disposal->requested_at->translatedFormat('d M Y') }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Disetujui (Pemberi Persetujuan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $disposal->decider?->name ?? '–' }}</div>
        </div>
    </div>
</x-sim.print>
