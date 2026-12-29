{{-- Daftar kebutuhan pelatihan & jam pelatihan 12 bulan (U-05A pengembangan: pelatihan). --}}
<x-sim.print title="Kebutuhan & Jam Pelatihan" :facility="$facility" footer="Daftar kebutuhan pelatihan latihan; pegawai fiktif." wide>
    <div class="mb-6">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">Kebutuhan &amp; Jam Pelatihan</h1>
        <div class="text-sm text-muted">{{ $unit?->name ?? 'Semua unit' }} · per {{ now()->translatedFormat('d M Y') }}</div>
    </div>

    <h2 class="mb-1 text-sm font-extrabold text-primary-900">A. Kebutuhan pelatihan (P-1 kompetensi wajib jadwal)</h2>
    @if ($needs->isEmpty())
        <p class="mb-6 text-sm">Tidak ada kebutuhan pelatihan.</p>
    @else
        <table class="mb-6 w-full text-left text-xs">
            <thead class="border-b-2 border-ink text-[11px] uppercase tracking-wide"><tr><th class="py-1.5">Pegawai</th><th class="py-1.5">Unit</th><th class="py-1.5">Kompetensi</th><th class="py-1.5">Alasan</th><th class="py-1.5">Batas waktu</th><th class="py-1.5">Rencana</th></tr></thead>
            <tbody class="divide-y divide-line">
                @foreach ($needs as $need)
                    <tr>
                        <td class="py-1.5">{{ $need->employee->employee_number }} {{ $need->employee->name }}</td>
                        <td class="py-1.5">{{ $need->employee->serviceUnit?->name }}</td>
                        <td class="py-1.5 font-semibold">{{ $need->topic }}</td>
                        <td class="py-1.5">{{ $need->reason }}</td>
                        <td class="py-1.5">{{ $need->dueOn?->translatedFormat('d M Y') ?? 'Segera' }}</td>
                        <td class="py-1.5">{{ $need->plannedTraining ? $need->plannedTraining->training_number.' ('.$need->plannedTraining->status->label().')' : 'Belum direncanakan' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2 class="mb-1 text-sm font-extrabold text-primary-900">B. Jam pelatihan 12 bulan terakhir (target {{ angka($target, 1) }} jam)</h2>
    <table class="w-full text-left text-xs">
        <thead class="border-b-2 border-ink text-[11px] uppercase tracking-wide"><tr><th class="py-1.5">Pegawai</th><th class="py-1.5">Profesi</th><th class="py-1.5">Unit</th><th class="py-1.5 text-right">Jam</th><th class="py-1.5">Terhadap target</th></tr></thead>
        <tbody class="divide-y divide-line">
            @foreach ($hours as $row)
                <tr>
                    <td class="py-1.5">{{ $row['employee']->employee_number }} {{ $row['employee']->name }}</td>
                    <td class="py-1.5">{{ $row['employee']->profession }}</td>
                    <td class="py-1.5">{{ $row['employee']->serviceUnit?->name }}</td>
                    <td class="py-1.5 text-right">{{ angka($row['hours'], 1) }}</td>
                    <td class="py-1.5">{{ $row['met'] ? 'Tercapai' : 'Kurang '.angka($row['target'] - $row['hours'], 1).' jam' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-sim.print>
