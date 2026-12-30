<x-print.document title="Rencana Tindak Lanjut Temuan" :subtitle="config('app.name').' · '.$scope.' · format Lampiran 4'" landscape>
    @if ($plans->isEmpty())
        <p class="py-10 text-center text-sm text-muted">Tidak ada RTL pada saringan ini.</p>
    @else
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="bg-surface">
                    @foreach (['No.', 'Temuan/Kesenjangan', 'Risiko/Dampak', 'Tindakan Korektif', 'PIC', 'Target Waktu', 'Bukti Penyelesaian'] as $head)
                        <th class="border border-line px-2 py-1.5 font-semibold text-ink">{{ $head }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($plans as $plan)
                    <tr style="break-inside: avoid">
                        <td class="whitespace-nowrap border border-line px-2 py-1.5">{{ $loop->iteration }}<br><span class="font-mono text-muted">{{ $plan->number }}</span></td>
                        <td class="border border-line px-2 py-1.5">{{ $plan->finding }}@if ($plan->source_label)<br><span class="text-muted">{{ $plan->source_label }}</span>@endif</td>
                        <td class="border border-line px-2 py-1.5">{{ $plan->risk ?? '–' }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $plan->corrective_action ?? '–' }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $plan->pic?->name ?? '–' }}</td>
                        <td class="whitespace-nowrap border border-line px-2 py-1.5">{{ $plan->due_on?->translatedFormat('d M Y') ?? '–' }}</td>
                        <td class="border border-line px-2 py-1.5">{{ $plan->evidence ?? '–' }}<br><span class="text-muted">{{ $plan->status->label() }}{{ $plan->verified_at ? ' · diverifikasi '.$plan->verified_at->translatedFormat('d M Y') : '' }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-print.document>
