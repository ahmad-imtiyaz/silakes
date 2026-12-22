{{-- Tabel laporan U-03 (ReportTable): ringkasan, tabel, baris total, dan definisi. Dipakai di layar & cetak. --}}
@props(['table', 'print' => false])

@php
    use App\Simulation\Reports\ReportTable;
    $alignRight = fn (string $format) => $format !== 'text';
@endphp

<div {{ $attributes }}>
    @if ($table->summary !== [])
        <dl @class(['mb-5 grid gap-3', 'grid-cols-2 sm:grid-cols-3 xl:grid-cols-5' => ! $print, 'grid-cols-3' => $print])>
            @foreach ($table->summary as $item)
                <div @class(['rounded-xl border border-line px-4 py-3', 'bg-surface/60' => ! $print])>
                    <dt class="text-xs text-muted">{{ $item['label'] }}</dt>
                    <dd class="mt-0.5 text-lg font-bold text-ink">{{ ReportTable::format($item['value'], $item['format']) }}</dd>
                </div>
            @endforeach
        </dl>
    @endif

    <div @class(['overflow-hidden rounded-xl border border-line' => ! $print])>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">{{ $table->title }}</caption>
                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        @foreach ($table->columns as $column)
                            <th scope="col" @class(['px-4 py-2.5', 'text-right' => $alignRight($column['format'])])>{{ $column['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($table->rows as $row)
                        <tr>
                            @foreach ($table->columns as $column)
                                <td @class(['px-4 py-2.5', 'text-right tabular-nums whitespace-nowrap' => $alignRight($column['format']), 'text-ink' => $loop->first, 'text-ink-2' => ! $loop->first])>{{ ReportTable::format($row[$column['key']] ?? null, $column['format']) }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($table->columns) }}" class="px-4 py-8 text-center text-muted">Belum ada data pada periode dan saringan ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($table->total !== null)
                    <tfoot>
                        <tr class="border-t-2 border-line bg-surface/60 font-bold text-ink">
                            @foreach ($table->columns as $column)
                                <td @class(['px-4 py-3', 'text-right tabular-nums whitespace-nowrap' => $alignRight($column['format'])])>{{ ReportTable::format($table->total[$column['key']] ?? null, $column['format']) }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    @if ($table->notes !== [])
        <div class="mt-4">
            <h3 class="text-sm font-bold text-ink">Definisi & sumber</h3>
            <ul class="mt-1 list-disc space-y-1 pl-5 text-xs text-muted">
                @foreach ($table->notes as $note)
                    <li>{{ $note }}</li>
                @endforeach
            </ul>
            <p class="mt-2 text-xs text-muted">Tanda “–” berarti tidak dapat dihitung (mis. penyebutnya nol).</p>
        </div>
    @endif
</div>
