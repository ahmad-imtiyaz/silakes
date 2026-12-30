{{-- Kamus indikator mutu U-04 (rancangan 21): kolom master Bu Arum + penanggung jawab + sumber. --}}
<x-sim.print title="Kamus Indikator Mutu" :facility="$facility" wide footer="Kamus indikator latihan; angka capaian fiktif.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Kamus Indikator Mutu</h1>
    <p class="mb-6 text-sm text-muted">{{ $activeOnly ? 'Indikator aktif' : 'Semua indikator di master' }} · {{ $indicators->count() }} indikator · dicetak {{ now()->translatedFormat('d M Y H.i') }}</p>

    @foreach ($indicators->groupBy(fn ($i) => $i->unit->name) as $unitName => $rows)
        <h2 class="mb-2 mt-5 text-base font-bold text-primary-800">{{ $unitName }}</h2>
        @foreach ($rows as $i)
            <div class="mb-3 break-inside-avoid rounded-lg border border-line p-3 text-xs">
                <div class="mb-1 flex flex-wrap items-baseline justify-between gap-2">
                    <div class="text-sm font-semibold"><span class="font-mono">{{ $i->code }}</span> {{ $i->name }}</div>
                    <div>{{ $i->category->label() }} · {{ $i->period_type->label() }} · target <strong>{{ $i->targetText() }}</strong></div>
                </div>
                <div><strong>A:</strong> {{ $i->numerator_definition }}</div>
                <div><strong>B:</strong> {{ $i->denominator_definition }}</div>
                <div><strong>Rumus:</strong> {{ $i->formula_text }} · <strong>Sumber:</strong> {{ $i->data_source ?: '–' }}{{ $i->isAuto() ? ' (diambil dari data aplikasi)' : '' }} · <strong>PJ:</strong> {{ $i->pic?->name ?? '–' }}</div>
                @if ($i->definition)
                    <div><strong>Definisi:</strong> {{ $i->definition }}</div>
                @endif
                @if ($i->target_reference)
                    <div class="text-muted">Acuan target: {{ $i->target_reference }}</div>
                @endif
            </div>
        @endforeach
    @endforeach
</x-sim.print>
