{{-- Tabel rekap nilai, dipakai di layar dan versi cetak. $recap: App\Grading\GradeRecap --}}
@php($n = fn ($v) => \App\Grading\GradeRecap::number($v))
<table class="w-full text-left text-sm print:text-[11px]">
    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted print:text-[10px]">
        <tr>
            <th class="px-3 py-2.5">No</th>
            <th class="px-3 py-2.5">NIM</th>
            <th class="px-3 py-2.5">Nama</th>
            <th class="px-3 py-2.5">Kelompok</th>
            <th class="px-3 py-2.5">Hadir</th>
            @foreach ($recap->criteria as $criterion)
                <th class="px-2 py-2.5 text-center" title="{{ $criterion->name }}">K{{ $loop->iteration }}<span class="block font-normal normal-case">{{ $n((float) $criterion->weight) }}%</span></th>
            @endforeach
            <th class="px-3 py-2.5 text-right">Rubrik</th>
            <th class="px-3 py-2.5 text-right">Akhir</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-line">
        @foreach ($recap->rows as $row)
            <tr class="break-inside-avoid">
                <td class="px-3 py-2 text-muted">{{ $row['no'] }}</td>
                <td class="px-3 py-2 font-mono text-xs whitespace-nowrap">{{ $row['nim'] ?? '–' }}</td>
                <td class="px-3 py-2 font-semibold text-ink">{{ $row['name'] }}</td>
                <td class="px-3 py-2 whitespace-nowrap text-ink-2">{{ $row['group'] }}</td>
                <td class="px-3 py-2">
                    @if ($row['present'])
                        <span class="text-success-text">Hadir</span>
                    @else
                        <span class="text-danger-text">Tidak</span>
                    @endif
                </td>
                @foreach ($row['scores'] as $score)
                    <td class="px-2 py-2 text-center text-ink-2">{{ $score ?? '–' }}</td>
                @endforeach
                <td class="px-3 py-2 text-right text-ink-2">{{ $n($row['rubric_score']) }}</td>
                <td class="px-3 py-2 text-right">
                    @if ($row['final'] !== null)
                        <span class="font-display text-base font-extrabold text-primary">{{ $n($row['final']) }}</span>
                        @if ($row['adjusted'] !== null)
                            <span class="block text-[11px] text-warning-text" title="{{ $row['reason'] }}">disesuaikan</span>
                        @endif
                    @else
                        <span class="text-xs text-muted">{{ $row['status'] }}</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </tbody>
</table>
