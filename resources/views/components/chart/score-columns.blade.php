{{--
    Kolom nilai 0–100 per kategori, mis. rata-rata nilai per CPMK (deck hal. 7). Angka tertulis di atas
    kolom. Kolom terendah diberi warna lebih muda agar capaian yang masih lemah mudah terlihat; ini hanya
    perbandingan antarkolom, bukan batas lulus (batas capaian sengaja tidak dibuat, rancangan 17).
    items: list of [label, value (?float), display, hint?]; value null = belum ada nilai.
--}}
@props(['items' => [], 'height' => 'h-36', 'empty' => 'Belum ada nilai.', 'lowLabel' => 'Rata-rata paling rendah'])

@php
    $values = array_values(array_filter(array_column($items, 'value'), fn ($v) => $v !== null));
    $lowest = count($values) > 1 && max($values) > min($values) ? min($values) : null;
@endphp

@if ($values === [])
    <p class="py-6 text-center text-sm text-muted">{{ $empty }}</p>
@else
    <div {{ $attributes }}>
        <div class="{{ $height }} relative mt-5 border-b border-line">
            <div class="absolute inset-x-0 top-0 border-t border-dashed border-line" aria-hidden="true"></div>
            <div class="absolute inset-x-0 top-1/2 border-t border-dashed border-line" aria-hidden="true"></div>
            <span class="absolute -top-2 -left-1 bg-white pr-1 text-[11px] tabular-nums text-muted" aria-hidden="true">100</span>
            <span class="absolute top-1/2 -left-1 -translate-y-1/2 bg-white pr-1 text-[11px] tabular-nums text-muted" aria-hidden="true">50</span>
            <ul class="absolute inset-y-0 right-0 left-7 flex items-end gap-3" role="list">
                @foreach ($items as $item)
                    @php($value = $item['value'])
                    @php($low = $value !== null && $value === $lowest)
                    <li class="group relative h-full flex-1" title="{{ $item['hint'] ?? $item['label'].': '.$item['display'] }}">
                        <span class="sr-only">{{ $item['label'] }}: {{ $item['display'] }}{{ $low ? ' (terendah)' : '' }}</span>
                        @if ($value !== null)
                            <span aria-hidden="true" class="absolute inset-x-0 text-center text-xs font-bold tabular-nums text-ink" style="bottom: calc({{ min(100, max(0, $value)) }}% + 2px)">{{ $item['display'] }}</span>
                            <span aria-hidden="true" @class([
                                'absolute inset-x-0 bottom-0 mx-auto block w-full max-w-12 rounded-t-[4px] transition-opacity duration-150 group-hover:opacity-80 motion-reduce:transition-none',
                                'bg-primary-300' => $low,
                                'bg-primary' => ! $low,
                            ]) style="height: {{ min(100, max(1.5, $value)) }}%"></span>
                        @else
                            <span aria-hidden="true" class="absolute inset-x-0 bottom-1 text-center text-[11px] text-muted">–</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="mt-1.5 flex gap-3 pl-7 text-xs text-muted" aria-hidden="true">
            @foreach ($items as $item)
                <span class="flex-1 truncate text-center">{{ $item['label'] }}</span>
            @endforeach
        </div>
        @if ($lowest !== null)
            <p class="mt-2 flex items-center gap-1.5 text-xs text-muted"><span class="inline-block size-2.5 rounded-sm bg-primary-300"></span> {{ $lowLabel }}</p>
        @endif
    </div>
@endif
