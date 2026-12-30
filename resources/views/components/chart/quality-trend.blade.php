{{--
    Tren capaian indikator mutu: satu kolom per periode (rekap RS tervalidasi) dengan garis target putus-putus.
    Kolom tercapai berwarna utama, tidak tercapai merah muda; periode tanpa angka diberi tanda "–".
    points: list of ['label' => string, 'value' => ?float, 'achieved' => ?bool, 'note' => string]
--}}
@props(['points' => [], 'target' => 0.0, 'operator' => '≥', 'unit' => '%', 'height' => 'h-44'])

@php
    $values = array_filter(array_column($points, 'value'), fn ($v) => $v !== null);
    $peak = max([...$values, (float) $target, 1]);
    $top = min(100, max(1, ceil($peak * 1.15 / 5) * 5));
    if ($peak > $top) {
        $top = ceil($peak);
    }
    $fmt = fn (float $v) => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',').($unit === '%' ? '%' : '');
@endphp

<div {{ $attributes->class('flex gap-3') }}>
    <div class="{{ $height }} flex w-10 shrink-0 flex-col justify-between text-right text-xs tabular-nums text-muted" aria-hidden="true">
        <span class="-my-2">{{ $fmt($top) }}</span><span class="-my-2">{{ $fmt($top / 2) }}</span><span class="-my-2">0</span>
    </div>
    <div class="min-w-0 flex-1">
        <div class="{{ $height }} relative border-b border-line">
            <div class="absolute inset-x-0 top-0 border-t border-line" aria-hidden="true"></div>
            <div class="absolute inset-x-0 top-1/2 border-t border-line" aria-hidden="true"></div>
            <div class="pointer-events-none absolute inset-x-0 z-10 border-t-2 border-dashed border-primary-800/70" style="bottom: {{ min(100, $target / $top * 100) }}%">
                <span class="absolute -top-5 right-0 rounded bg-white/90 px-1 text-xs font-semibold text-primary-800">Target {{ $operator }} {{ $fmt((float) $target) }}</span>
            </div>
            <div class="absolute inset-0 flex items-end gap-3 px-2">
                @foreach ($points as $point)
                    <div tabindex="0" class="group relative flex h-full flex-1 flex-col items-center justify-end outline-none"
                        aria-label="{{ $point['label'] }}: {{ $point['value'] === null ? 'belum ada angka tervalidasi' : $fmt($point['value']).($point['achieved'] ? ', tercapai' : ', tidak tercapai') }}">
                        <span class="mb-1 text-xs font-semibold tabular-nums text-ink-2">{{ $point['value'] === null ? '–' : $fmt($point['value']) }}</span>
                        @if ($point['value'] !== null)
                            <div @class(['w-full max-w-12 rounded-t-md transition group-hover:opacity-80 group-focus:ring-2 group-focus:ring-primary-200', 'bg-primary-500' => $point['achieved'], 'bg-danger/70' => ! $point['achieved']])
                                style="height: {{ max(1.5, $point['value'] / $top * 100) }}%"></div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
        <div class="mt-1 flex gap-3 px-2 text-center text-xs text-muted">
            @foreach ($points as $point)
                <span class="flex-1 truncate">{{ $point['label'] }}</span>
            @endforeach
        </div>
        <div class="mt-2 flex flex-wrap gap-4 text-xs text-muted" aria-hidden="true">
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-primary-500"></span>Tercapai</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-danger/70"></span>Tidak tercapai</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-0 w-4 border-t-2 border-dashed border-primary-800/70"></span>Target</span>
        </div>
    </div>
</div>
