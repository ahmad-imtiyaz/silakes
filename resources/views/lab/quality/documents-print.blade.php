<x-print.document title="Daftar Kendali Dokumen Laboratorium" :subtitle="config('app.name').' · per '.now()->translatedFormat('d M Y')" landscape>
    <table class="w-full border-collapse text-left text-xs">
        <thead>
            <tr class="bg-surface">
                @foreach (['No.', 'Kode', 'Judul dokumen', 'Jenis', 'Wajib', 'Rev.', 'Tanggal berlaku', 'Tinjau ulang', 'PIC', 'Keadaan'] as $head)
                    <th class="border border-line px-2 py-1.5 font-semibold text-ink">{{ $head }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($documents as $doc)
                <tr style="break-inside: avoid">
                    <td class="border border-line px-2 py-1.5 text-center">{{ $loop->iteration }}</td>
                    <td class="whitespace-nowrap border border-line px-2 py-1.5 font-mono">{{ $doc->code }}</td>
                    <td class="border border-line px-2 py-1.5">{{ $doc->title }}</td>
                    <td class="border border-line px-2 py-1.5">{{ $doc->type->label() }}</td>
                    <td class="border border-line px-2 py-1.5 text-center">{{ $doc->is_required ? 'Ya' : '–' }}</td>
                    <td class="border border-line px-2 py-1.5 text-center">{{ $doc->file_path ? $doc->revision : '–' }}</td>
                    <td class="whitespace-nowrap border border-line px-2 py-1.5">{{ $doc->effective_on?->translatedFormat('d M Y') ?? '–' }}</td>
                    <td class="whitespace-nowrap border border-line px-2 py-1.5">{{ $doc->review_on?->translatedFormat('d M Y') ?? '–' }}</td>
                    <td class="border border-line px-2 py-1.5">{{ $doc->owner?->name ?? '–' }}</td>
                    <td class="border border-line px-2 py-1.5">{{ $doc->stateOn()->label() }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-print.document>
