{{-- Lembar evaluasi pemasok U-05C (Tahap 3, rancangan 18): E-1–E-4 dari transaksi, nilai, kategori, rekomendasi. --}}
@php($weightSum = collect($evaluation->criteria)->where('included', true)->sum('weight'))
<x-sim.print :title="'Evaluasi Pemasok '.$evaluation->evaluation_number" :facility="$facility" wide footer="Evaluasi latihan terhadap pemasok fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Lembar Evaluasi Pemasok</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $evaluation->evaluation_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $evaluation->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm sm:grid-cols-4">
        <div><dt class="text-xs text-muted">Pemasok (fiktif)</dt><dd class="font-semibold">{{ $evaluation->supplier->name }}</dd></div>
        <div><dt class="text-xs text-muted">Periode</dt><dd class="font-semibold">{{ $evaluation->period_start->translatedFormat('d M Y') }} – {{ $evaluation->period_end->translatedFormat('d M Y') }}</dd></div>
        <div><dt class="text-xs text-muted">Nilai · kategori</dt><dd class="font-semibold">{{ $evaluation->score === null ? '–' : angka((float) $evaluation->score, 2) }} · {{ $evaluation->rating?->label() ?? '–' }}</dd></div>
        <div><dt class="text-xs text-muted">Rekomendasi</dt><dd class="font-semibold">{{ $evaluation->recommendation?->label() ?? '–' }}</dd></div>
    </dl>

    <table class="mb-4 w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                <th class="py-1.5 pr-3">Kriteria</th><th class="py-1.5 pr-3 text-right">Angka</th><th class="py-1.5 pr-3 text-right">Persentase</th><th class="py-1.5 pr-3 text-right">Bobot</th><th class="py-1.5 text-right">Sumbangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($evaluation->criteria as $criterion)
                <tr class="border-b border-line">
                    <td class="py-1.5 pr-3"><span class="font-mono">{{ $criterion['key'] }}</span> {{ $criterion['label'] }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ $criterion['denominator'] > 0 ? number_format($criterion['numerator'], 0, ',', '.').' / '.number_format($criterion['denominator'], 0, ',', '.').' '.$criterion['unit'] : 'tidak ada data' }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ $criterion['percent'] === null ? '–' : angka($criterion['percent'], 2).'%' }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ $criterion['weight'] }}</td>
                    <td class="py-1.5 text-right">{{ $criterion['included'] && $weightSum > 0 ? angka($criterion['percent'] * $criterion['weight'] / $weightSum, 2) : 'tidak dihitung' }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t-2 border-line font-semibold"><td colspan="4" class="py-2 pr-3 text-right">Nilai</td><td class="py-2 text-right">{{ $evaluation->score === null ? '–' : angka((float) $evaluation->score, 2) }}</td></tr>
        </tfoot>
    </table>
    <p class="mb-6 text-xs text-muted">Nilai = Σ (persentase × bobot) ÷ jumlah bobot kriteria yang punya data. Kategori: Baik ≥ {{ angka($settings->goodThreshold) }}, Cukup ≥ {{ angka($settings->fairThreshold) }}, selebihnya Kurang. Angka dibekukan saat lembar diajukan.</p>

    <h2 class="mb-2 text-base font-bold">Dokumen asal angka</h2>
    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Kriteria</th><th class="py-1.5 pr-3">Dokumen</th><th class="py-1.5">Hasil</th></tr></thead>
        <tbody>
            @foreach ($evaluation->criteria as $criterion)
                @forelse ($criterion['sources'] as $source)
                    <tr class="border-b border-line">
                        <td class="py-1 pr-3 font-mono">{{ $criterion['key'] }}</td>
                        <td class="py-1 pr-3 font-mono">{{ $source['number'] }}{{ isset($source['order']) ? ' ('.$source['order'].')' : '' }}{{ isset($source['item']) ? ' · '.$source['item'] : '' }}</td>
                        <td class="py-1">{{ $source['ok'] ? '✓' : '✗' }} {{ $source['note'] }}</td>
                    </tr>
                @empty
                    <tr class="border-b border-line"><td class="py-1 pr-3 font-mono">{{ $criterion['key'] }}</td><td colspan="2" class="py-1 text-muted">Tidak ada data pada periode ini.</td></tr>
                @endforelse
            @endforeach
        </tbody>
    </table>

    @if ($recalls !== [])
        <p class="mb-4 text-xs">Penarikan bets dalam periode (informasi, tidak dinilai):
            @foreach ($recalls as $recall){{ $recall['number'] }} ({{ $recall['item']?->name }} bets {{ $recall['batch'] }}, {{ $recall['date']->translatedFormat('d M Y') }}){{ $loop->last ? '.' : '; ' }}@endforeach
        </p>
    @endif

    <div class="mb-6 space-y-1 text-sm">
        @if ($evaluation->recommendation_reason)<p>Alasan rekomendasi: {{ $evaluation->recommendation_reason }}</p>@endif
        @if ($evaluation->notes)<p>Catatan: {{ $evaluation->notes }}</p>@endif
        @if ($evaluation->decision_note)<p>Catatan keputusan: {{ $evaluation->decision_note }}</p>@endif
    </div>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Disusun (Petugas Pengadaan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $evaluation->preparer?->name ?? '–' }}</div>
        </div>
        <div>
            <div class="text-xs text-muted">{{ $evaluation->status === \App\Enums\SupplierEvaluationStatus::Rejected ? 'Ditolak' : 'Disetujui' }} (Pemberi Persetujuan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $evaluation->decider?->name ?? '–' }}</div>
        </div>
    </div>
</x-sim.print>
