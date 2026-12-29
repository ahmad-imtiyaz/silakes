{{-- Berita acara serah terima aset (mutasi MTA-, U-05C Tahap 3, rancangan 18 bagian E). --}}
<x-sim.print :title="'Serah Terima Aset '.$movement->movement_number" :facility="$facility" footer="Berita acara latihan untuk aset fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Berita Acara Serah Terima Aset</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $movement->movement_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Tanggal</div>
            <div class="font-semibold">{{ $movement->moved_at->translatedFormat('d M Y H.i') }}</div>
        </div>
    </div>

    <p class="mb-4 text-sm">Pada tanggal tersebut telah dilakukan serah terima aset berikut dari <strong>{{ $movement->fromLocation->name ?? '–' }}</strong> kepada <strong>{{ $movement->toLocation->name ?? '–' }}</strong>.</p>

    <table class="mb-6 w-full border-collapse text-left text-sm">
        <tbody>
            <tr class="border-b border-line"><th class="w-48 py-1.5 pr-3 font-normal text-muted">Nomor aset</th><td class="py-1.5 font-mono font-semibold">{{ $movement->asset->asset_number }}</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Nama aset</th><td class="py-1.5">{{ $movement->asset->name }}</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Kelompok</th><td class="py-1.5">{{ $movement->asset->asset_group->label() }}</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Nomor seri</th><td class="py-1.5 font-mono">{{ $movement->asset->serial_number ?? '–' }}</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Kondisi saat ini</th><td class="py-1.5">{{ $movement->asset->condition->label() }}</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Harga perolehan</th><td class="py-1.5">{{ rupiah((float) $movement->asset->acquisition_cost) }} ({{ $movement->asset->acquired_on->translatedFormat('d M Y') }})</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Nilai buku saat serah terima</th><td class="py-1.5">{{ rupiah($bookValue) }}</td></tr>
            <tr class="border-b border-line"><th class="py-1.5 pr-3 font-normal text-muted">Alasan / keperluan</th><td class="py-1.5">{{ $movement->reason }}</td></tr>
        </tbody>
    </table>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Yang menyerahkan ({{ $moverRole ?? 'Petugas Gudang Umum' }})</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $movement->mover?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">Yang menerima ({{ $movement->toLocation->name ?? '–' }})</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">&nbsp;</div>
        </div>
    </div>
</x-sim.print>
