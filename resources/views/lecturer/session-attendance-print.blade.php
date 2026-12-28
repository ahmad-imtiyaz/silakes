@php($present = collect($rows)->whereNotNull('attendance')->count())
<x-print.document title="Daftar Hadir & Catatan Observasi Praktikum" :subtitle="config('app.name').' · '.$session->practicumClass->course->name.' · Kelas '.$session->practicumClass->name">
    <table class="mb-5 w-full text-left text-xs">
        <tbody>
            @foreach ([
                'Skenario' => $session->scenario->title,
                'Mata kuliah' => $session->practicumClass->course->code.' '.$session->practicumClass->course->name,
                'Kelas' => $session->practicumClass->name,
                'Dosen pengampu' => $session->practicumClass->lecturer?->name ?? '–',
                'Ruang' => $session->room?->name ?? '–',
                'Waktu' => $session->starts_at->translatedFormat('l, d M Y H:i').'–'.$session->ends_at->format('H:i'),
                'Status sesi' => $session->status->label(),
                'Kehadiran' => $present.' dari '.count($rows).' mahasiswa',
            ] as $label => $value)
                <tr><th class="w-36 py-0.5 pr-3 font-semibold text-muted">{{ $label }}</th><td class="py-0.5 text-ink">{{ $value }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <h2 class="mb-2 text-sm font-bold text-primary-900">Daftar hadir</h2>
    <table class="w-full border-collapse text-left text-xs">
        <thead>
            <tr class="bg-surface">
                @foreach (['No', 'NIM', 'Nama', 'Kelompok', 'Jam hadir', 'Cara presensi', 'Paraf'] as $head)
                    <th class="border border-line px-2 py-1.5 font-semibold text-ink">{{ $head }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr style="break-inside: avoid">
                    <td class="border border-line px-2 py-1.5 text-center">{{ $loop->iteration }}</td>
                    <td class="border border-line px-2 py-1.5 font-mono">{{ $row['user']->nim ?? '–' }}</td>
                    <td class="border border-line px-2 py-1.5">{{ $row['user']->name }}</td>
                    <td class="border border-line px-2 py-1.5">{{ $row['group'] }}</td>
                    <td class="border border-line px-2 py-1.5 text-center">{{ $row['attendance']?->checked_in_at?->format('H:i') ?? 'Tidak hadir' }}</td>
                    <td class="border border-line px-2 py-1.5 text-center">{{ $row['attendance']?->method?->label() ?? '–' }}</td>
                    <td class="w-24 border border-line px-2 py-1.5"></td>
                </tr>
            @empty
                <tr><td colspan="7" class="border border-line px-2 py-4 text-center text-muted">Kelas belum punya mahasiswa.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2 class="mt-6 mb-2 text-sm font-bold text-primary-900">Catatan observasi dosen</h2>
    @if ($observations->isEmpty())
        <p class="text-xs text-muted">Tidak ada catatan observasi.</p>
    @else
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="bg-surface">
                    @foreach (['No', 'Waktu', 'Untuk', 'Catatan'] as $head)
                        <th class="border border-line px-2 py-1.5 font-semibold text-ink">{{ $head }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($observations as $obs)
                    <tr style="break-inside: avoid">
                        <td class="border border-line px-2 py-1.5 text-center">{{ $loop->iteration }}</td>
                        <td class="whitespace-nowrap border border-line px-2 py-1.5">{{ $obs->created_at->translatedFormat('d M Y H:i') }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $obs->workspace ? \App\Practicum\SessionMonitor::groupName($obs->workspace) : 'Seluruh kelas' }}</td>
                        <td class="border border-line px-2 py-1.5 whitespace-pre-line">{{ $obs->note }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="mt-10 flex justify-end text-center text-xs" style="break-inside: avoid">
        <div class="w-56">
            <div>Dosen pengampu,</div>
            <div class="h-16"></div>
            <div class="border-t border-ink pt-1 font-semibold">{{ $session->practicumClass->lecturer?->name ?? '..............................' }}</div>
        </div>
    </div>
</x-print.document>
