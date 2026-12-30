{{-- Lembar laporan insiden + RCA U-04 (rancangan 21). --}}
<x-sim.print :title="'Laporan Insiden '.$incident->incident_number" :facility="$facility" footer="Laporan latihan; insiden fiktif, tanpa identitas pasien.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Laporan Insiden {{ $incident->incident_number }}</h1>
    <p class="mb-5 text-sm text-muted">Kode kasus {{ $incident->case_code }} · {{ $incident->unit->name }} · {{ $incident->status->label() }}</p>

    <table class="mb-5 w-full text-sm">
        <tr><td class="w-44 py-0.5 text-muted">Waktu kejadian</td><td>{{ $incident->occurred_at->translatedFormat('d M Y H.i') }}</td></tr>
        <tr><td class="py-0.5 text-muted">Dilaporkan</td><td>{{ $incident->reported_at->translatedFormat('d M Y H.i') }} · {{ $incident->reporter?->name ?? $incident->reporter_label ?? '–' }}</td></tr>
        <tr><td class="py-0.5 text-muted">No. RM fiktif</td><td>{{ $incident->patient?->rm_number ?? '–' }}</td></tr>
        <tr><td class="py-0.5 text-muted">Jenis (pelapor → telaah)</td><td>{{ $incident->reported_type->label() }} → {{ $incident->incident_type->label() }}</td></tr>
        <tr><td class="py-0.5 text-muted">Grading</td><td>{{ $incident->grade ? $incident->grade->label().' (dampak '.$incident->impact.' × probabilitas '.$incident->probability.')' : 'Belum ditelaah' }}</td></tr>
        <tr><td class="py-0.5 text-muted">Telaah awal</td><td>{{ $incident->reviewed_at?->translatedFormat('d M Y H.i') ?? '–' }} (tenggat {{ $incident->review_due_at->translatedFormat('d M Y H.i') }}){{ $incident->isReviewLate() ? ' · lewat 2 × 24 jam' : '' }}</td></tr>
    </table>

    <h2 class="mb-1 text-base font-bold text-primary-800">Kronologi</h2>
    <p class="mb-3 whitespace-pre-line text-sm">{{ $incident->chronology }}</p>
    <h2 class="mb-1 text-base font-bold text-primary-800">Tindakan segera</h2>
    <p class="mb-3 whitespace-pre-line text-sm">{{ $incident->immediate_action }}</p>
    @if ($incident->review_note)
        <h2 class="mb-1 text-base font-bold text-primary-800">Catatan telaah</h2>
        <p class="mb-3 whitespace-pre-line text-sm">{{ $incident->review_note }}</p>
    @endif
    @if ($incident->simple_findings)
        <h2 class="mb-1 text-base font-bold text-primary-800">Hasil investigasi sederhana</h2>
        <p class="mb-3 whitespace-pre-line text-sm">{{ $incident->simple_findings }}</p>
    @endif

    @if ($rca)
        <h2 class="mb-2 mt-5 text-base font-bold text-primary-800">Lembar {{ $rca->rca_number }} ({{ $rca->status->label() }})</h2>
        @include('livewire.simulation.quality._rca-sheet', ['rca' => $rca])
    @endif

    <h2 class="mb-2 mt-5 text-base font-bold text-primary-800">Tindak lanjut</h2>
    <table class="w-full border-collapse text-xs">
        <thead><tr class="border-b-2 border-ink text-left"><th class="py-1 pr-2">No.</th><th class="pr-2">Tindakan</th><th class="pr-2">PJ</th><th class="pr-2">Tenggat</th><th>Status</th></tr></thead>
        <tbody>
            @forelse ($actions as $a)
                <tr class="border-b border-line align-top"><td class="py-1 pr-2 font-mono">{{ $a->action_number }}</td><td class="pr-2">{{ $a->title }}</td><td class="pr-2">{{ $a->pic?->name }}</td><td class="pr-2">{{ $a->due_on->translatedFormat('d M Y') }}</td><td>{{ $a->status->label() }}</td></tr>
            @empty
                <tr><td colspan="5" class="py-2 text-muted">Belum ada tindak lanjut.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-sim.print>
