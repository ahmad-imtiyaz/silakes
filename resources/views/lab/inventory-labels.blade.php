<x-print.document title="Label QR Inventaris" :subtitle="config('app.name').' · '.$items->count().' label · pindai untuk membuka kartu alat'">
    @if ($items->isEmpty())
        <p class="py-10 text-center text-sm text-muted">Tidak ada alat untuk dicetak. Ubah saringan di halaman inventaris.</p>
    @else
        <div class="grid grid-cols-3 gap-3">
            @foreach ($items as $item)
                <div class="flex items-center gap-3 rounded-xl border border-dashed border-ink-2/40 p-3" style="break-inside: avoid">
                    <div class="size-[84px] shrink-0 [&>svg]:size-full">{!! \App\Support\QrCode::svg(route('items.show', $item->code), 84) !!}</div>
                    <div class="min-w-0">
                        <div class="font-mono text-base font-extrabold text-ink">{{ $item->code }}</div>
                        <div class="text-xs font-semibold leading-snug text-ink">{{ \Illuminate\Support\Str::limit($item->name, 40) }}</div>
                        <div class="mt-0.5 text-[10px] leading-snug text-muted">{{ $item->unit?->code ?? 'Lab' }} · {{ $item->room?->name ?? 'Lokasi belum ditentukan' }}</div>
                        <div class="mt-1 text-[9px] font-semibold uppercase tracking-wide text-primary-700">Lab Administrasi Kesehatan</div>
                    </div>
                </div>
            @endforeach
        </div>
        @if ($items->count() >= \App\Http\Controllers\InventoryLabelController::LIMIT)
            <p class="mt-4 text-xs text-muted">Dibatasi {{ \App\Http\Controllers\InventoryLabelController::LIMIT }} label per cetak. Saring per unit atau ruang untuk mencetak sisanya.</p>
        @endif
    @endif
</x-print.document>
