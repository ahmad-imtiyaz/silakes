{{-- Kartu suhu bulanan satu titik pantau (U-05C Tahap 3, rancangan 18 bagian D): ringkasan harian dari bacaan
     sensor tiruan dan catatan manual, untuk ditempel di dekat lemari/ruang simpan. --}}
@php($fmt = fn ($v) => \App\Simulation\Logistics\TemperatureMonitor::format($v))
<x-sim.print :title="'Kartu Suhu '.$point->code.' '.$month->translatedFormat('F Y')" :facility="$facility" wide footer="Kartu suhu latihan dari sensor tiruan fasilitas fiktif.">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Kartu Suhu Penyimpanan</h1>
            <div class="mt-1 text-sm font-semibold">{{ $month->translatedFormat('F Y') }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Batas</div>
            <div class="font-semibold">{{ $point->rangeLabel() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-2 gap-4 rounded-xl bg-surface p-4 text-sm sm:grid-cols-4">
        <div><dt class="text-xs text-muted">Titik pantau</dt><dd class="font-semibold">{{ $point->code }} · {{ $point->name }}</dd></div>
        <div><dt class="text-xs text-muted">Lokasi</dt><dd class="font-semibold">{{ $point->location->name }}</dd></div>
        <div><dt class="text-xs text-muted">Alat / aset</dt><dd class="font-semibold">{{ $point->device_code ?? '–' }}@if ($point->asset) · {{ $point->asset->asset_number }}@endif</dd></div>
        <div><dt class="text-xs text-muted">Kondisi simpan</dt><dd class="font-semibold">{{ $point->storage_condition->label() }}</dd></div>
    </dl>

    <table class="mb-6 w-full border-collapse text-left text-xs">
        <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">Tanggal</th><th class="py-1.5 pr-3 text-right">Bacaan</th><th class="py-1.5 pr-3 text-right">Terendah</th><th class="py-1.5 pr-3 text-right">Tertinggi</th><th class="py-1.5 pr-3 text-right">Rata-rata</th><th class="py-1.5 pr-3 text-right">Di luar batas</th><th class="py-1.5">Catatan manual</th></tr></thead>
        <tbody>
            @foreach ($days as $day)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-3 whitespace-nowrap">{{ $day['date']->translatedFormat('D, d M') }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ $day['count'] ?: '–' }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ $fmt($day['min']) }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ $fmt($day['max']) }}</td>
                    <td class="py-1.5 pr-3 text-right">{{ $fmt($day['avg']) }}</td>
                    <td @class(['py-1.5 pr-3 text-right', 'font-bold text-danger-text' => $day['out'] > 0])>{{ $day['out'] ?: '–' }}</td>
                    <td class="py-1.5">
                        @foreach ($day['manual'] as $reading)
                            <div>{{ $reading->read_at->format('H.i') }} {{ $fmt($reading->temperature) }} · {{ $reading->recorder?->name ?? '–' }}@if ($reading->note) · {{ $reading->note }}@endif</div>
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h2 class="mb-2 text-base font-bold">Penyimpangan bulan ini</h2>
    @if ($excursions->isEmpty())
        <p class="mb-6 text-sm text-muted">Tidak ada penyimpangan.</p>
    @else
        <table class="mb-6 w-full border-collapse text-left text-xs">
            <thead><tr class="border-b-2 border-line text-muted"><th class="py-1.5 pr-3">No.</th><th class="py-1.5 pr-3">Waktu</th><th class="py-1.5 pr-3 text-right">Puncak</th><th class="py-1.5 pr-3">Lama</th><th class="py-1.5">Status</th></tr></thead>
            <tbody>
                @foreach ($excursions as $excursion)
                    <tr class="border-b border-line"><td class="py-1.5 pr-3 font-mono">{{ $excursion->excursion_number }}</td><td class="py-1.5 pr-3">{{ $excursion->started_at->translatedFormat('d M H.i') }} – {{ $excursion->ended_at?->translatedFormat('d M H.i') ?? 'masih berlangsung' }}</td><td class="py-1.5 pr-3 text-right font-semibold">{{ $fmt($excursion->peak_temp) }}</td><td class="py-1.5 pr-3">{{ \App\Simulation\Logistics\TemperatureMonitor::duration($excursion->duration_minutes) }}</td><td class="py-1.5">{{ $excursion->status->label() }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div>
            <div class="text-xs text-muted">Diperiksa (Petugas Gudang)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">&nbsp;</div>
        </div>
        <div>
            <div class="text-xs text-muted">Mengetahui (Pemberi Persetujuan)</div>
            <div class="mt-12 border-t border-line pt-1 font-semibold">&nbsp;</div>
        </div>
    </div>
</x-sim.print>
