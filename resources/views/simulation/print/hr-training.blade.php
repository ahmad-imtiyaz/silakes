{{-- Daftar peserta & hasil pelatihan (U-05A pengembangan: pelatihan). --}}
<x-sim.print :title="'Pelatihan '.$training->training_number" :facility="$facility" footer="Daftar peserta pelatihan latihan; pegawai fiktif." wide>
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">Daftar Peserta &amp; Hasil Pelatihan</h1>
            <div class="mt-1 text-lg font-semibold">{{ $training->title }}</div>
            <div class="font-mono text-sm text-muted">{{ $training->training_number }}</div>
        </div>
        <div class="text-right text-sm">
            <div class="text-xs text-muted">Status</div>
            <div class="font-semibold">{{ $training->status->label() }}</div>
        </div>
    </div>

    <dl class="mb-6 grid grid-cols-4 gap-4 rounded-xl bg-surface p-4 text-sm">
        <div><dt class="text-xs text-muted">Jenis · penyelenggara</dt><dd class="font-semibold">{{ $training->kind->label() }} · {{ $training->organizer }}</dd></div>
        <div><dt class="text-xs text-muted">Tanggal</dt><dd class="font-semibold">{{ $training->starts_on->translatedFormat('d M Y') }}@if (! $training->starts_on->isSameDay($training->ends_on)) – {{ $training->ends_on->translatedFormat('d M Y') }}@endif</dd></div>
        <div><dt class="text-xs text-muted">Jam pelajaran</dt><dd class="font-semibold">{{ angka($training->hours, 1) }} JPL</dd></div>
        <div><dt class="text-xs text-muted">Sertifikat</dt><dd class="font-semibold">{{ $training->certificate_name ? $training->certificate_name.' ('.$training->certificate_valid_years.' th)' : '–' }}</dd></div>
    </dl>

    <table class="mb-6 w-full text-left text-xs">
        <thead class="border-b-2 border-ink text-[11px] uppercase tracking-wide"><tr><th class="w-8 py-1.5">No.</th><th class="py-1.5">Peserta</th><th class="py-1.5">Unit</th><th class="py-1.5">Asal kebutuhan</th><th class="py-1.5">Hasil</th><th class="py-1.5">Nomor sertifikat</th><th class="w-28 py-1.5">Paraf</th></tr></thead>
        <tbody class="divide-y divide-line">
            @foreach ($training->participants as $participant)
                <tr>
                    <td class="py-2">{{ $loop->iteration }}</td>
                    <td class="py-2">{{ $participant->employee->employee_number }} {{ $participant->employee->name }}</td>
                    <td class="py-2">{{ $participant->employee->serviceUnit?->name }}</td>
                    <td class="py-2">{{ $participant->need_source->label() }}@if ($participant->note)<div class="text-muted">{{ $participant->note }}</div>@endif</td>
                    <td class="py-2">{{ $participant->result->label() }}</td>
                    <td class="py-2 font-mono">{{ $participant->certificate?->number ?? '–' }}</td>
                    <td class="py-2"></td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="grid grid-cols-2 gap-8 pt-6 text-center text-sm">
        <div><div class="text-xs text-muted">Bagian SDM</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $training->completer?->name ?? $training->preparer?->name ?? ' ' }}</div></div>
        <div><div class="text-xs text-muted">Disetujui (Pimpinan)</div><div class="mt-12 border-t border-line pt-1 font-semibold">{{ $training->decided_at && ! in_array($training->status, [\App\Enums\TrainingStatus::Rejected, \App\Enums\TrainingStatus::Cancelled], true) ? ($training->decider?->name ?? 'Paket data').' · '.$training->decided_at->translatedFormat('d M Y') : ' ' }}</div></div>
    </div>
</x-sim.print>
