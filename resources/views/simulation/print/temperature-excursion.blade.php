{{-- Laporan penyimpangan suhu PSU- (U-05C Tahap 3, rancangan 18 bagian D). Aplikasi tidak menilai kelayakan
     barang; keputusan per bets diambil petugas dan diverifikasi Pemberi Persetujuan. --}}
@php($fmt = fn ($v) => \App\Simulation\Logistics\TemperatureMonitor::format($v))
<x-sim.print :title="'Penyimpangan Suhu '.$excursion->excursion_number" :facility="$facility" wide footer="Laporan latihan dari sensor tiruan fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Laporan Penyimpangan Suhu</h1>
            <div class="mt-1 font-mono text-sm font-semibold">{{ $excursion->excursion_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $excursion->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm sm:grid-cols-4">
        <div><dt class="text-xs text-muted">Titik pantau</dt><dd class="font-semibold">{{ $excursion->point->code }} · {{ $excursion->point->name }}</dd><dd class="text-xs">{{ $excursion->point->location->name }} · batas {{ $excursion->point->rangeLabel() }}</dd></div>
        <div><dt class="text-xs text-muted">Waktu</dt><dd class="font-semibold">{{ $excursion->started_at->translatedFormat('d M Y H.i') }}</dd><dd class="text-xs">sampai {{ $excursion->ended_at?->translatedFormat('d M Y H.i') ?? 'masih berlangsung' }}</dd></div>
        <div><dt class="text-xs text-muted">Suhu {{ $excursion->direction === \App\Enums\ExcursionDirection::Low ? 'terendah' : 'tertinggi' }}</dt><dd class="font-semibold">{{ $fmt($excursion->peak_temp) }}</dd></div>
        <div><dt class="text-xs text-muted">Lama</dt><dd class="font-semibold">{{ \App\Simulation\Logistics\TemperatureMonitor::duration($excursion->duration_minutes) }}</dd><dd class="text-xs">{{ $excursion->reading_count }} bacaan di luar batas</dd></div>
    </dl>

    <div class="mb-6">
        <x-chart.temperature :points="$chartPoints" :min="$excursion->point->min_temp" :max="$excursion->point->max_temp" :from="$from" :to="$to" static />
    </div>

    <h2 class="mb-2 text-base font-bold">Bacaan di luar batas</h2>
    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Jam</th><th class="py-1.5 pr-3 text-right">Suhu</th><th class="py-1.5">Sumber</th></tr></thead>
        <tbody>
            @forelse ($outside as $reading)
                <tr class="border-b border-line"><td class="py-1.5 pr-3">{{ $reading->read_at->translatedFormat('d M H.i') }}</td><td class="py-1.5 pr-3 text-right font-semibold">{{ $fmt($reading->temperature) }}</td><td class="py-1.5">{{ $reading->source->label() }}@if ($reading->note) · {{ $reading->note }}@endif</td></tr>
            @empty
                <tr><td colspan="3" class="py-2 text-muted">–</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="mb-2 text-base font-bold">Bets terdampak dan keputusan</h2>
    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Barang</th><th class="py-1.5 pr-3">Bets</th><th class="py-1.5 pr-3 text-right">Jumlah</th><th class="py-1.5 pr-3">Catatan stabilitas (fiktif)</th><th class="py-1.5">Keputusan</th></tr></thead>
        <tbody>
            @forelse ($batches as $batch)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-3">{{ $batch['item_name'] }}</td>
                    <td class="py-1.5 pr-3 font-mono">{{ $batch['batch_number'] }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ number_format($batch['quantity'], 0, ',', '.') }} {{ $batch['base_unit'] }}</td>
                    <td class="py-1.5 pr-3">{{ $batch['stability_note'] ?? '–' }}</td>
                    <td class="py-1.5">
                        @if ($batch['decision'])
                            <span class="font-semibold">{{ \App\Enums\ExcursionBatchDecision::from($batch['decision']['decision'])->label() }}</span>@if ($batch['decision']['hold_number']) ({{ $batch['decision']['hold_number'] }})@endif
                            @if ($batch['decision']['reason'])<div>{{ $batch['decision']['reason'] }}</div>@endif
                        @else
                            Belum diputuskan
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-2 text-muted">Tidak ada bets terdampak.</td></tr>
            @endforelse
        </tbody>
    </table>

    <dl class="mb-6 grid gap-3 text-sm sm:grid-cols-2">
        <div><dt class="text-xs text-muted">Dugaan penyebab</dt><dd>{{ $excursion->suspected_cause ?? '–' }}</dd></div>
        <div><dt class="text-xs text-muted">Tindakan segera</dt><dd>{{ $excursion->immediate_action ?? '–' }}</dd></div>
        @if ($excursion->verification_note)<div class="sm:col-span-2"><dt class="text-xs text-muted">Catatan verifikasi</dt><dd>{{ $excursion->verification_note }}</dd></div>@endif
    </dl>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Ditindaklanjuti ({{ $handlerRole ?? 'Petugas Gudang Farmasi' }})</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $excursion->handler?->name ?? '–' }}</div>
            @if ($excursion->handled_at)<div class="text-xs text-muted">{{ $excursion->handled_at->translatedFormat('d M Y H.i') }}</div>@endif
        </div>
        <div>
            <div class="text-xs text-muted">Diverifikasi (Pemberi Persetujuan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">{{ $excursion->verifier?->name ?? '–' }}</div>
            @if ($excursion->verified_at)<div class="text-xs text-muted">{{ $excursion->verified_at->translatedFormat('d M Y H.i') }}</div>@endif
        </div>
    </div>
</x-sim.print>
