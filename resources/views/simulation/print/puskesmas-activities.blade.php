{{-- Register kegiatan per bulan (keluaran U-06 "Register kegiatan dan sasaran"): kunjungan vs orang. --}}
<x-sim.print title="Register Kegiatan" :facility="$facility" wide footer="Kegiatan dan peserta fiktif untuk latihan.">
    <div class="mb-6">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Register Kegiatan Program</h1>
        <div class="mt-1 text-sm text-muted">Bulan {{ $monthStart->translatedFormat('F Y') }} · {{ $program ? $program->code.' '.$program->name : 'semua program' }}</div>
    </div>
    <table class="w-full border-collapse text-left text-xs">
        <thead><tr class="border-b border-line text-muted"><th class="py-1.5 pr-2">No.</th><th class="py-1.5 pr-2">Kegiatan</th><th class="py-1.5 pr-2">Tanggal</th><th class="py-1.5 pr-2">Jenis</th><th class="py-1.5 pr-2">Tempat</th><th class="py-1.5 pr-2">Pelaksana</th><th class="py-1.5 pr-2">Rencana</th><th class="py-1.5 pr-2 text-right">Kunjungan</th><th class="py-1.5 pr-2 text-right">Orang</th><th class="py-1.5">Hasil &amp; tindak lanjut</th></tr></thead>
        <tbody>
            @forelse ($activities as $activity)
                @php($count = \App\Simulation\Puskesmas\ActivityRegister::counts($activity))
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-2">{{ $loop->iteration }}</td>
                    <td class="py-1.5 pr-2 font-mono">{{ $activity->activity_number }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2">{{ $activity->held_on->translatedFormat('d M Y') }}</td>
                    <td class="py-1.5 pr-2">{{ $activity->program->activityKindName($activity->activity_kind) }} ({{ $activity->setting->label() }})</td>
                    <td class="py-1.5 pr-2">{{ $activity->networkUnit?->name ?? $activity->serviceUnit?->name ?? '–' }}{{ $activity->region ? ', '.$activity->region->name : '' }}</td>
                    <td class="py-1.5 pr-2">{{ $activity->executor?->name ?? '–' }}</td>
                    <td class="py-1.5 pr-2">{{ $activity->planLine ? $activity->planLine->plan->plan_number : 'di luar rencana' }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ $count['visits'] }}</td>
                    <td class="py-1.5 pr-2 text-right">{{ $count['people'] }}{{ $count['unidentified'] > 0 ? ' (+'.$count['unidentified'].' tanpa pengenal)' : '' }}</td>
                    <td class="py-1.5">{{ $activity->result_summary ?? '–' }}{{ $activity->follow_up ? ' · Tindak lanjut: '.$activity->follow_up : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-3 text-muted">Tidak ada kegiatan.</td></tr>
            @endforelse
            <tr class="font-semibold"><td colspan="7" class="py-1.5 pr-2">Jumlah</td><td class="py-1.5 pr-2 text-right">{{ $totals['visits'] }}</td><td class="py-1.5 pr-2 text-right">{{ $totals['people'] }}</td><td></td></tr>
        </tbody>
    </table>
    <p class="mt-2 text-[11px] text-muted">Kunjungan = kehadiran yang dilayani; orang = pengenal sasaran berbeda dalam sebulan. Peserta tanpa pengenal sasaran tidak ikut dihitung cakupan.</p>
</x-sim.print>
