{{-- Kalender kegiatan satu bulan: baris RPK disetujui beserta realisasinya. --}}
<x-sim.print title="Kalender Kegiatan" :facility="$facility" wide footer="Kalender kegiatan fiktif untuk latihan.">
    <div class="mb-6">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Kalender Kegiatan</h1>
        <div class="mt-1 text-sm text-muted">Bulan {{ $monthStart->translatedFormat('F Y') }} · {{ $program ? $program->code.' '.$program->name : 'semua program' }}</div>
    </div>
    <table class="w-full border-collapse text-left text-xs">
        <thead><tr class="border-b border-line text-muted"><th class="py-1.5 pr-2">Tanggal</th><th class="py-1.5 pr-2">Kegiatan</th><th class="py-1.5 pr-2">Program</th><th class="py-1.5 pr-2">Lokasi</th><th class="py-1.5 pr-2">Pelaksana</th><th class="py-1.5 pr-2">Target</th><th class="py-1.5 pr-2">RPK</th><th class="py-1.5">Status</th></tr></thead>
        <tbody>
            @forelse ($entries as $entry)
                @php($line = $entry['line'])
                <tr class="border-b border-line align-top">
                    <td class="whitespace-nowrap py-1.5 pr-2">{{ $line->planned_on?->translatedFormat('D, d M') }}</td>
                    <td class="py-1.5 pr-2">{{ $line->name }}</td>
                    <td class="py-1.5 pr-2">{{ $line->plan->program->code }}</td>
                    <td class="py-1.5 pr-2">{{ $line->networkUnit?->name ?? $line->location ?? '–' }}{{ $line->region ? ', '.$line->region->name : '' }}</td>
                    <td class="py-1.5 pr-2">{{ $line->executor?->name ?? '–' }}</td>
                    <td class="whitespace-nowrap py-1.5 pr-2">{{ angka($line->target_value) }} {{ $line->target_unit }}</td>
                    <td class="py-1.5 pr-2">{{ $line->plan->plan_number }}</td>
                    <td class="py-1.5">{{ \App\Simulation\Puskesmas\ActivityCalendar::label($entry['status']) }}{{ $entry['activity'] ? ' ('.$entry['activity']->activity_number.')' : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-3 text-muted">Tidak ada kegiatan terjadwal.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="mt-2 text-[11px] text-muted">Hanya baris RPK yang sudah disetujui Kepala Puskesmas. "Terlewat" = tanggal rencana sudah lewat tanpa catatan kegiatan.</p>
</x-sim.print>
