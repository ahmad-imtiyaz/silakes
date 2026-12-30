{{-- Lembar indikator mutu U-04: profil, grafik tren, pengukuran per periode, analisis tren. --}}
<x-sim.print :title="'Lembar Indikator '.$indicator->code" :facility="$facility" wide footer="Lembar indikator latihan; angka capaian fiktif.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Lembar Indikator Mutu</h1>
    <div class="mb-4 text-sm"><span class="font-mono font-semibold">{{ $indicator->code }}</span> · {{ $indicator->name }}</div>

    <dl class="mb-5 grid grid-cols-2 gap-3 rounded-xl bg-surface p-4 text-xs sm:grid-cols-4">
        <div><dt class="text-muted">Unit pengelola</dt><dd class="font-semibold">{{ $indicator->unit->name }}</dd></div>
        <div><dt class="text-muted">Penanggung jawab</dt><dd class="font-semibold">{{ $indicator->pic?->name ?? '–' }}</dd></div>
        <div><dt class="text-muted">Target · periode</dt><dd class="font-semibold">{{ $indicator->targetText() }} · {{ $indicator->period_type->label() }}</dd></div>
        <div><dt class="text-muted">Kategori · sumber</dt><dd class="font-semibold">{{ $indicator->category->label() }} · {{ $indicator->isAuto() ? 'Data aplikasi' : 'Isian manual' }}</dd></div>
        <div class="col-span-2"><dt class="text-muted">Data A (pembilang)</dt><dd>{{ $indicator->numerator_definition }}</dd></div>
        <div class="col-span-2"><dt class="text-muted">Data B (penyebut)</dt><dd>{{ $indicator->denominator_definition }}</dd></div>
        <div class="col-span-2"><dt class="text-muted">Rumus · sumber data</dt><dd>{{ $indicator->formula_text }} · {{ $indicator->data_source ?: '–' }}</dd></div>
        <div class="col-span-2"><dt class="text-muted">Definisi dan aturan ukur</dt><dd>{{ $indicator->definition ?: '–' }}</dd></div>
    </dl>

    <h2 class="mb-2 text-base font-bold">Tren capaian rumah sakit</h2>
    <x-chart.quality-trend class="mb-6"
        :points="array_map(fn ($p) => ['label' => $p['period']->shortLabel(), 'value' => $p['rekap']->achievement->result, 'achieved' => $p['rekap']->achievement->outcome === \App\Enums\MeasurementOutcome::Achieved], $status->trend)"
        :target="(float) $indicator->target_value" :operator="$indicator->target_operator->symbol()" :unit="$indicator->unit_label" />

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Periode</th><th class="py-1.5 pr-3 text-right">ΣA</th><th class="py-1.5 pr-3 text-right">ΣB</th><th class="py-1.5 pr-3 text-right">Capaian</th><th class="py-1.5 pr-3">Status</th><th class="py-1.5">Analisis tren</th></tr></thead>
        <tbody>
            @foreach (array_reverse($status->trend) as $point)
                @php($note = $indicator->trendNotes->first(fn ($n) => $n->period_start->toDateString() === $point['period']->key()))
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-3 whitespace-nowrap">{{ $point['period']->label() }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ $point['rekap']->numerator === null ? '–' : angka($point['rekap']->numerator, 2) }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ $point['rekap']->denominator === null ? '–' : angka($point['rekap']->denominator, 2) }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ \App\Simulation\Quality\Achievement::format($point['rekap']->achievement->result, $indicator->unit_label) }}</td>
                    <td class="py-1.5 pr-3">{{ $point['rekap']->achievement->outcome->label() }}</td>
                    <td class="py-1.5">{{ $note?->note ?? '–' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2 class="mb-2 text-base font-bold">Pengukuran per unit</h2>
    <table class="w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Periode</th><th class="py-1.5 pr-3">Unit sumber</th><th class="py-1.5 pr-3 text-right">A</th><th class="py-1.5 pr-3 text-right">B</th><th class="py-1.5 pr-3 text-right">Capaian</th><th class="py-1.5 pr-3">Status</th><th class="py-1.5">Validasi</th></tr></thead>
        <tbody>
            @forelse ($measurements as $m)
                <tr class="border-b border-line">
                    <td class="py-1 pr-3 whitespace-nowrap">{{ \App\Simulation\Quality\QualityPeriod::fromStart($indicator->period_type, $m->period_start)->label() }}</td>
                    <td class="py-1 pr-3">{{ $m->unit->name }}</td>
                    <td class="py-1 pr-3 text-right">{{ $m->numerator === null ? '–' : angka((float) $m->numerator, 2) }}</td>
                    <td class="py-1 pr-3 text-right">{{ $m->denominator === null ? '–' : angka((float) $m->denominator, 2) }}</td>
                    <td class="py-1 pr-3 text-right">{{ \App\Simulation\Quality\Achievement::format($m->result === null ? null : (float) $m->result, $indicator->unit_label) }}</td>
                    <td class="py-1 pr-3">{{ $m->outcome->label() }}</td>
                    <td class="py-1">{{ $m->status->label() }}{{ $m->validated_at ? ' · '.$m->validated_at->translatedFormat('d M Y') : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-2 text-muted">Belum ada pengukuran.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-sim.print>
