{{-- Register insiden keselamatan pasien U-04 (rancangan 21): tanpa nama pasien, hanya kode kasus. --}}
<x-sim.print title="Register Insiden Keselamatan Pasien" :facility="$facility" wide footer="Register latihan; insiden fiktif, tanpa identitas pasien.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Register Insiden Keselamatan Pasien</h1>
    <p class="mb-6 text-sm text-muted">{{ $incidents->count() }} laporan · dicetak {{ now()->translatedFormat('d M Y H.i') }}</p>

    <table class="w-full border-collapse text-xs">
        <thead>
            <tr class="border-b-2 border-ink text-left">
                <th class="py-1.5 pr-2">No.</th><th class="pr-2">Kode kasus</th><th class="pr-2">Kejadian</th><th class="pr-2">Dilaporkan</th><th class="pr-2">Lokasi</th><th class="pr-2">Jenis</th><th class="pr-2">Grading</th><th class="pr-2">Investigasi</th><th class="pr-2">Telaah awal</th><th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($incidents as $i)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-2 font-mono">{{ $i->incident_number }}</td>
                    <td class="pr-2 font-mono">{{ $i->case_code }}</td>
                    <td class="pr-2">{{ $i->occurred_at->translatedFormat('d M Y H.i') }}</td>
                    <td class="pr-2">{{ $i->reported_at->translatedFormat('d M Y H.i') }}</td>
                    <td class="pr-2">{{ $i->unit->name }}</td>
                    <td class="pr-2">{{ strtoupper($i->incident_type->value) }}</td>
                    <td class="pr-2">{{ $i->grade?->label() ?? '–' }}</td>
                    <td class="pr-2">{{ $i->investigation?->label() ?? '–' }}{{ $i->rca ? ' ('.$i->rca->rca_number.')' : '' }}</td>
                    <td class="pr-2">{{ $i->reviewed_at?->translatedFormat('d M Y H.i') ?? 'belum' }}{{ $i->isReviewLate() ? ' · lewat 2×24 jam' : '' }}</td>
                    <td>{{ $i->status->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-3 text-center text-muted">Belum ada laporan.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-sim.print>
