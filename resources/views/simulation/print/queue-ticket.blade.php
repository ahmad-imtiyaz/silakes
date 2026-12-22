<x-sim.print :title="$title" :facility="$facility" footer="Tiket latihan.">
    <h1 class="mb-6 font-display text-2xl font-extrabold text-primary-900">Tiket Antrean</h1>

    {{-- Lebar tiket mengikuti kertas struk 80 mm. --}}
    <div class="mx-auto rounded-xl border-2 border-dashed border-line bg-white px-5 py-4 text-center" style="width: 80mm;">
        <div class="text-xs font-bold text-ink">{{ $facility?->name ?? 'Fasilitas simulasi' }}</div>
        <div class="text-[10px] text-muted">{{ $ticket->queue_date->translatedFormat('l, d M Y') }} · {{ $ticket->created_at?->format('H:i') }}</div>
        <div class="mt-3 text-xs uppercase tracking-wide text-muted">{{ $ticket->serviceUnit->name }}</div>
        <div class="font-display text-6xl font-extrabold leading-none text-primary-800">{{ $ticket->number }}</div>
        <div class="mt-3 border-t border-dashed border-line pt-2 text-left text-[11px] leading-snug">
            <div class="flex justify-between gap-2"><span class="text-muted">Pasien</span><span class="truncate font-semibold">{{ $ticket->visit->patient->name }}</span></div>
            <div class="flex justify-between gap-2"><span class="text-muted">No. RM</span><span class="font-mono">{{ $ticket->visit->patient->rm_number }}</span></div>
            <div class="flex justify-between gap-2"><span class="text-muted">No. kunjungan</span><span class="font-mono">{{ $ticket->visit->visit_number }}</span></div>
            @if ($ticket->visit->doctor)
                <div class="flex justify-between gap-2"><span class="text-muted">Dokter</span><span class="truncate">{{ $ticket->visit->doctor->name }}</span></div>
            @endif
            <div class="flex justify-between gap-2"><span class="text-muted">Penjamin</span><span>{{ $ticket->visit->payer->name }}</span></div>
        </div>
        <p class="mt-3 text-[10px] text-ink-2">Silakan menunggu. Nomor Anda akan dipanggil di depan {{ $ticket->serviceUnit->name }}.</p>
        <div class="mt-2 rounded bg-warning-bg px-2 py-0.5 text-[8px] font-extrabold tracking-wide text-warning-text">DATA SIMULASI – BUKAN DATA PASIEN NYATA</div>
    </div>
</x-sim.print>
