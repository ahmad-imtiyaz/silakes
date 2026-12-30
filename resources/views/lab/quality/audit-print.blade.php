@php($tally = $audit->tally())
<x-print.document title="Instrumen Audit Kelayakan Laboratorium" :subtitle="config('app.name').' · '.$audit->number.' · '.$audit->term?->name.' · format Lampiran 1'" landscape>
    <table class="mb-4 text-xs">
        <tr><td class="pr-4 text-muted">Tanggal audit</td><td>{{ $audit->audited_on->translatedFormat('d M Y') }}</td></tr>
        <tr><td class="pr-4 text-muted">Auditor</td><td>{{ $audit->auditor_name }}</td></tr>
        <tr><td class="pr-4 text-muted">Lingkup</td><td>{{ $audit->scope ?? '–' }}</td></tr>
        <tr><td class="pr-4 text-muted">Hasil</td><td>{{ $tally['conforming'] }} sesuai · {{ $tally['nonconforming'] }} belum · {{ $tally['not_applicable'] }} N/A{{ $tally['percent'] !== null ? ' · kesesuaian '.angka($tally['percent'], 2).'%' : '' }}{{ $audit->isFinal() ? '' : ' · DRAF' }}</td></tr>
    </table>
    <table class="w-full border-collapse text-left text-xs">
        <thead>
            <tr class="bg-surface">
                @foreach (['No.', 'Aspek', 'Butir penilaian', 'Sesuai', 'Belum', 'N/A', 'Bukti', 'Risiko', 'Rekomendasi'] as $head)
                    <th class="border border-line px-2 py-1.5 font-semibold text-ink">{{ $head }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($audit->items as $item)
                <tr style="break-inside: avoid">
                    <td class="border border-line px-2 py-1 text-center">{{ $item->aspect }}{{ $item->position }}</td>
                    <td class="border border-line px-2 py-1">{{ \App\Lab\Quality\LabQualityDefaults::aspectTitle($item->aspect) }}</td>
                    <td class="border border-line px-2 py-1">{{ $item->item_text }}</td>
                    @foreach (\App\Enums\LabAuditItemStatus::cases() as $status)
                        <td class="border border-line px-2 py-1 text-center">{{ $item->status === $status ? '✓' : '' }}</td>
                    @endforeach
                    <td class="border border-line px-2 py-1">{{ $item->evidence }}</td>
                    <td class="border border-line px-2 py-1">{{ $item->risk }}</td>
                    <td class="border border-line px-2 py-1">{{ $item->recommendation }}@if ($plan = $plans->get($item->id))<br><span class="text-muted">{{ $plan->number }}</span>@endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    @if ($audit->conclusion)
        <p class="mt-4 text-xs"><span class="font-semibold">Kesimpulan:</span> {{ $audit->conclusion }}</p>
    @endif
    <div class="mt-10 flex justify-between text-xs" style="break-inside: avoid">
        <div class="w-56 text-center">Auditor<div class="h-16"></div><div class="border-t border-ink pt-1">{{ $audit->auditor_name }}</div></div>
        <div class="w-56 text-center">Kepala Laboratorium<div class="h-16"></div><div class="border-t border-ink pt-1">{{ $audit->finalizer?->name ?? ' ' }}</div></div>
    </div>
</x-print.document>
