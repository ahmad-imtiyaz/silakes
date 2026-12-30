<x-print.document title="Rekap Survei Kepuasan Layanan Laboratorium" :subtitle="config('app.name').' · '.$survey->title.' · '.$survey->term?->name">
    <p class="mb-3 text-xs text-muted">Responden: {{ $survey->audience->label() }} · {{ $results['responses'] }} jawaban · periode {{ $survey->opens_on?->translatedFormat('d M Y') ?? '–' }} s.d. {{ $survey->closes_on?->translatedFormat('d M Y') ?? '–' }} · status {{ $survey->status->label() }} · rata-rata keseluruhan {{ $results['average'] === null ? '–' : angka($results['average'], 2) }} dari 5. Survei anonim.</p>
    <table class="w-full border-collapse text-left text-xs">
        <thead>
            <tr class="bg-surface">
                @foreach (['No.', 'Pertanyaan', 'Rata-rata', '1', '2', '3', '4', '5', 'Catatan'] as $head)
                    <th class="border border-line px-2 py-1.5 font-semibold text-ink">{{ $head }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($results['questions'] as $q)
                <tr style="break-inside: avoid">
                    <td class="border border-line px-2 py-1 text-center">{{ $loop->iteration }}</td>
                    <td class="border border-line px-2 py-1">{{ $q['text'] }}</td>
                    <td class="border border-line px-2 py-1 text-center font-semibold">{{ $q['average'] === null ? '–' : angka($q['average'], 2) }}</td>
                    @foreach ($q['distribution'] as $n)<td class="border border-line px-2 py-1 text-center">{{ $n }}</td>@endforeach
                    <td class="border border-line px-2 py-1">{{ $q['low'] ? 'Perlu tindak lanjut' : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @if ($results['comments'] !== [])
        <h2 class="mt-5 mb-2 text-sm font-bold">Saran dan masukan</h2>
        <ul class="list-disc space-y-1 pl-5 text-xs">
            @foreach (collect($results['comments'])->sortBy('text') as $c)<li>{{ $c['text'] }}</li>@endforeach
        </ul>
    @endif
</x-print.document>
