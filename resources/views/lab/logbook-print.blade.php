<x-print.document title="Logbook Penggunaan Laboratorium" :subtitle="config('app.name').' · '.$start->translatedFormat('F Y').' · format Lampiran 3'" landscape>
    @if ($entries->isEmpty())
        <p class="py-10 text-center text-sm text-muted">Belum ada isian logbook pada bulan ini.</p>
    @else
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="bg-surface">
                    @foreach (['No', 'Tanggal/jam', 'Kegiatan / mata kuliah', 'Dosen/PIC', 'Jml mhs', 'Ruang', 'Alat', 'Kondisi awal', 'Kondisi akhir', 'Paraf'] as $head)
                        <th class="border border-line px-2 py-1.5 font-semibold text-ink">{{ $head }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($entries as $entry)
                    <tr style="break-inside: avoid">
                        <td class="border border-line px-2 py-1.5 text-center">{{ $loop->iteration }}</td>
                        <td class="whitespace-nowrap border border-line px-2 py-1.5">{{ $entry->started_at->translatedFormat('d M Y') }}<br>{{ $entry->started_at->format('H:i') }}{{ $entry->ended_at ? '–'.$entry->ended_at->format('H:i') : '' }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $entry->activity }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $entry->pic?->name ?? '–' }}</td>
                        <td class="border border-line px-2 py-1.5 text-center">{{ $entry->student_count }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $entry->room?->name ?? '–' }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $entry->equipment_used ?? '–' }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $entry->condition_start ?? '–' }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $entry->condition_end ?? '–' }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $entry->signer ? $entry->signer->name.' ('.$entry->signed_at?->translatedFormat('d/m').')' : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-print.document>
