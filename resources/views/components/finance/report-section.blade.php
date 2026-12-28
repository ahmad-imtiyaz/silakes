{{-- Satu bagian laporan keuangan (FinanceReportSection). Dipakai layar dan cetak agar angkanya sama dengan ekspor. --}}
@props(['section', 'print' => false])
@if ($print)
    <h2 class="mb-2 mt-6 font-display text-base font-extrabold text-primary-900">{{ $section->title }}</h2>
    <table class="w-full border-collapse text-left text-xs">
        <thead>
            <tr class="border-b-2 border-line text-muted">
                @foreach ($section->columns as $i => $column)
                    <th @class(['py-1.5 pr-3', 'text-right' => $section->isMoney($i)])>{{ $column }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($section->rows as $row)
                <tr class="border-b border-line align-top">
                    @foreach ($row as $i => $value)
                        <td @class(['py-1.5 pr-3', 'whitespace-nowrap text-right' => $section->isMoney($i)])>{{ $section->display($i, $value) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($section->columns) }}" class="py-3 text-center text-muted">{{ $section->empty }}</td></tr>
            @endforelse
        </tbody>
        @if ($section->footer !== null && $section->rows !== [])
            <tfoot>
                <tr class="border-t-2 border-line font-semibold">
                    @foreach ($section->footer as $i => $value)
                        <td @class(['py-2 pr-3', 'whitespace-nowrap text-right' => $section->isMoney($i)])>{{ $section->display($i, $value) }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
@else
    <x-ui.card padding="p-0" {{ $attributes->class('overflow-hidden') }}>
        <div class="border-b border-line px-5 py-3">
            <h2 class="text-base font-extrabold text-primary-900">{{ $section->title }}</h2>
            @isset($hint)<p class="text-xs text-muted">{{ $hint }}</p>@endisset
        </div>
        @if ($section->rows === [])
            <p class="px-5 py-6 text-center text-sm text-muted">{{ $section->empty }}</p>
        @else
            {{-- Tabel panjang digulir di dalam kartu (judul kolom tetap terlihat); cetak & ekspor tetap memuat semua baris. --}}
            @php($long = count($section->rows) > 15)
            @php($compact = count($section->columns) >= 8)
            @php($cell = $compact ? 'px-3 py-2.5 first:pl-4 last:pr-4' : 'px-4 py-2.5 first:pl-5 last:pr-5')
            <div @class(['overflow-x-auto', 'max-h-[34rem] overflow-y-auto' => $long])>
                <table @class(['w-full text-left', 'text-[13px]' => $compact, 'text-sm' => ! $compact])>
                    <thead @class(['bg-surface text-xs font-semibold uppercase tracking-wide text-muted', 'sticky top-0 z-10 shadow-[0_1px_0_var(--color-line)]' => $long])>
                        <tr>
                            @foreach ($section->columns as $i => $column)
                                <th @class([$cell, 'text-right' => $section->isMoney($i)])>{{ $column }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($section->rows as $r => $row)
                            <tr wire:key="{{ \Illuminate\Support\Str::slug($section->title) }}-{{ $r }}">
                                @foreach ($row as $i => $value)
                                    @php($text = $section->display($i, $value))
                                    <td @class([$cell, 'whitespace-nowrap text-right tabular-nums' => $section->isMoney($i), 'whitespace-nowrap' => mb_strlen($text) <= 20, 'text-danger-text' => $section->isMoney($i) && is_numeric($value) && $value < 0, 'text-ink' => $i === 0, 'text-ink-2' => $i > 0])>{{ $text }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    @if ($section->footer !== null)
                        <tfoot @class(['border-t-2 border-line bg-surface font-semibold', 'sticky bottom-0 shadow-[0_-1px_0_var(--color-line)]' => $long])>
                            <tr>
                                @foreach ($section->footer as $i => $value)
                                    <td @class([$cell, 'whitespace-nowrap text-right tabular-nums' => $section->isMoney($i)])>{{ $section->display($i, $value) }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        @endif
    </x-ui.card>
@endif
