<x-print.document title="Indikator Monitoring Laboratorium" :subtitle="config('app.name').' · '.$term->name.' · Panduan Bab 9.1'">
    <p class="mb-3 text-xs text-muted">
        {{ $snapshot ? 'Angka ditetapkan '.$snapshot->set_at->translatedFormat('d M Y H.i').' oleh '.($snapshot->setter?->name ?? '–').'.' : 'Angka dihitung langsung dari data SILAKES per '.now()->translatedFormat('d M Y').' (belum ditetapkan).' }}
        Target merupakan target mutu internal yang diusulkan untuk ditetapkan Universitas Ivet.
    </p>
    <table class="w-full border-collapse text-left text-xs">
        <thead>
            <tr class="bg-surface">
                @foreach (['No.', 'Indikator', 'Target', 'Capaian', 'Status', 'Sumber bukti'] as $head)
                    <th class="border border-line px-2 py-1.5 font-semibold text-ink">{{ $head }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                @php($i = $row['indicator'])
                @php($r = $row['result'])
                <tr style="break-inside: avoid">
                    <td class="border border-line px-2 py-1.5 text-center">{{ $i->position }}</td>
                    <td class="border border-line px-2 py-1.5">{{ $i->name }}<br><span class="text-muted">{{ $r->note }}</span></td>
                    <td class="border border-line px-2 py-1.5">{{ $i->target_text }}</td>
                    <td class="whitespace-nowrap border border-line px-2 py-1.5 font-semibold">
                        {{ $r->result === null ? '–' : ($i->isCount() ? angka($r->result, 0).'×' : angka($r->result, 2).'%') }}
                        @if ($r->denominator)<br><span class="font-normal text-muted">{{ $r->numerator }} / {{ $r->denominator }}</span>@endif
                    </td>
                    <td class="border border-line px-2 py-1.5">{{ $r->outcome->label() }}</td>
                    <td class="border border-line px-2 py-1.5">{{ $i->source_text }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="mt-10 flex justify-end text-xs">
        <div class="w-56 text-center">Kepala Laboratorium<div class="h-16"></div><div class="border-t border-ink pt-1">&nbsp;</div></div>
    </div>
</x-print.document>
