{{-- Rekap Dashboard Mutu U-04: capaian indikator aktif periode terakhir yang selesai. --}}
<x-sim.print title="Rekap Capaian Indikator Mutu" :facility="$facility" wide footer="Rekap latihan; angka capaian fiktif.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Rekap Capaian Indikator Mutu</h1>
    <p class="mb-5 text-sm text-muted">Periode terakhir yang selesai ({{ $periodLabel }} untuk indikator bulanan) · hanya pengukuran tervalidasi · dicetak {{ now()->translatedFormat('d M Y H.i') }}</p>

    <dl class="mb-6 grid grid-cols-2 gap-3 rounded-xl bg-surface p-4 text-sm sm:grid-cols-5">
        <div><dt class="text-xs text-muted">Indikator aktif</dt><dd class="font-semibold">{{ $statuses->count() }}</dd></div>
        <div><dt class="text-xs text-muted">Tercapai</dt><dd class="font-semibold">{{ $tally['achieved'] }}</dd></div>
        <div><dt class="text-xs text-muted">Tidak tercapai</dt><dd class="font-semibold">{{ $tally['not_achieved'] }}</dd></div>
        <div><dt class="text-xs text-muted">Tidak berlaku</dt><dd class="font-semibold">{{ $tally['not_applicable'] }}</dd></div>
        <div><dt class="text-xs text-muted">Belum ada data</dt><dd class="font-semibold">{{ $tally['no_data'] }}</dd></div>
    </dl>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Kode</th><th class="py-1.5 pr-3">Indikator</th><th class="py-1.5 pr-3">Unit</th><th class="py-1.5 pr-3">Periode</th><th class="py-1.5 pr-3">Target</th><th class="py-1.5 pr-3 text-right">Capaian</th><th class="py-1.5 pr-3">Status</th><th class="py-1.5">Tanda</th></tr></thead>
        <tbody>
            @foreach ($statuses as $s)
                <tr class="border-b border-line">
                    <td class="py-1 pr-3 font-mono">{{ $s->indicator->code }}</td>
                    <td class="py-1 pr-3">{{ $s->indicator->name }}</td>
                    <td class="py-1 pr-3">{{ $s->indicator->unit->name }}</td>
                    <td class="py-1 pr-3 whitespace-nowrap">{{ $s->period->label() }}</td>
                    <td class="py-1 pr-3 whitespace-nowrap">{{ $s->indicator->targetText() }}</td>
                    <td class="py-1 pr-3 text-right">{{ \App\Simulation\Quality\Achievement::format($s->rekap->achievement->result, $s->indicator->unit_label) }}</td>
                    <td class="py-1 pr-3">{{ $s->rekap->achievement->outcome->label() }}</td>
                    <td class="py-1">{{ collect([$s->isDeclining() ? 'Turun 3 periode' : null, $s->isRepeatedlyBelowTarget() ? 'Di bawah target 2 periode' : null])->filter()->implode('; ') ?: '–' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2 class="mb-2 text-base font-bold">Per unit pengelola</h2>
    <table class="w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Unit</th><th class="py-1.5 pr-3 text-right">Indikator</th><th class="py-1.5 pr-3 text-right">Tercapai</th><th class="py-1.5 pr-3 text-right">Tidak tercapai</th><th class="py-1.5 text-right">Lainnya</th></tr></thead>
        <tbody>
            @foreach ($units as $u)
                <tr class="border-b border-line"><td class="py-1 pr-3">{{ $u['name'] }}</td><td class="py-1 pr-3 text-right">{{ $u['total'] }}</td><td class="py-1 pr-3 text-right">{{ $u['achieved'] }}</td><td class="py-1 pr-3 text-right">{{ $u['not_achieved'] }}</td><td class="py-1 text-right">{{ $u['other'] }}</td></tr>
            @endforeach
        </tbody>
    </table>
</x-sim.print>
