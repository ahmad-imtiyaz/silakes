{{--
    Kolom tren per hari (satu warna) dengan garis rata-rata putus-putus. Angka tiap hari muncul saat
    kolom disorot kursor atau difokus keyboard; semua angka juga tersedia di tabel rekap.
    series: [YYYY-MM-DD => angka]
--}}
@props(['series' => [], 'unit' => 'kunjungan', 'money' => false, 'height' => 'h-48'])

@php
    $values = array_values($series);
    $count = count($values);
    $max = $count > 0 ? max($values) : 0;
    // Batas atas sumbu dibulatkan ke angka "bersih" agar garis bantu mudah dibaca.
    $step = $max <= 0 ? 1 : 10 ** floor(log10($max));
    $top = $max <= 0 ? 4 : ceil($max / ($step / 2)) * ($step / 2);
    $ticks = [$top, $top / 2, 0];
    $average = $count > 0 ? array_sum($values) / $count : 0;
    $fmt = fn ($v) => $money ? rupiah($v) : \App\Simulation\Reports\ReportTable::number((float) $v, 1);
    $labelEvery = max(1, (int) ceil($count / 6));
@endphp

<div {{ $attributes->class('flex gap-3') }}>
    <div class="{{ $height }} flex w-12 shrink-0 flex-col justify-between text-right text-xs tabular-nums text-muted" aria-hidden="true">
        @foreach ($ticks as $tick)
            <span class="-my-2">{{ $money ? \App\Simulation\Reports\ReportTable::number($tick / 1000000, 1).' jt' : \App\Simulation\Reports\ReportTable::number($tick, 1) }}</span>
        @endforeach
    </div>
    <div class="min-w-0 flex-1">
        <div class="{{ $height }} relative border-b border-line">
            <div class="absolute inset-x-0 top-0 border-t border-line" aria-hidden="true"></div>
            <div class="absolute inset-x-0 top-1/2 border-t border-line" aria-hidden="true"></div>
            @if ($average > 0)
                <div class="pointer-events-none absolute inset-x-0 z-10 border-t-[1.5px] border-dashed border-ink-2/70" style="bottom: {{ $average / $top * 100 }}%">
                    <span class="absolute -top-5 right-0 rounded bg-white/90 px-1 text-xs font-medium text-ink-2">Rata-rata {{ $fmt($average) }}/hari</span>
                </div>
            @endif
            <div class="absolute inset-0 flex items-end gap-[2px]">
                @foreach ($series as $date => $value)
                    @php($day = \Carbon\CarbonImmutable::parse($date))
                    <div tabindex="0" class="group relative flex h-full flex-1 items-end justify-center outline-none"
                        aria-label="{{ $day->translatedFormat('l, d M Y') }}: {{ $fmt($value) }} {{ $money ? '' : $unit }}">
                        <div class="w-full max-w-6 rounded-t-[4px] bg-primary transition-opacity duration-150 group-hover:opacity-75 group-focus:opacity-75 motion-reduce:transition-none" style="height: {{ $top > 0 ? $value / $top * 100 : 0 }}%"></div>
                        <div class="pointer-events-none absolute bottom-full left-1/2 z-20 mb-1 hidden -translate-x-1/2 whitespace-nowrap rounded-lg bg-ink px-2.5 py-1.5 text-xs text-white shadow-lg group-hover:block group-focus:block">
                            <strong class="block text-sm">{{ $fmt($value) }} {{ $money ? '' : $unit }}</strong>
                            <span class="text-white/80">{{ $day->translatedFormat('D, d M Y') }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="mt-1 flex gap-[2px] text-xs text-muted" aria-hidden="true">
            @foreach (array_keys($series) as $i => $date)
                <span class="flex-1 overflow-visible whitespace-nowrap text-center">{{ $i % $labelEvery === 0 || $i === $count - 1 ? \Carbon\CarbonImmutable::parse($date)->translatedFormat('d M') : '' }}</span>
            @endforeach
        </div>
    </div>
</div>
