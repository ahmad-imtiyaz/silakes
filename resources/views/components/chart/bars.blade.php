{{--
    Batang horizontal berurutan (satu warna). Nilai tertulis di ujung batang; baris bisa menjadi tautan
    ke data sumber. items: list of [label, value, display, href?, hint?]
    stacked: label & angka di atas, batang selebar kartu di bawahnya (untuk kartu sempit).
    scale: nilai penuh batang (mis. 100 untuk persen); kosong = nilai terbesar.
--}}
@props(['items' => [], 'empty' => 'Belum ada data pada periode ini.', 'labelWidth' => 'w-36', 'stacked' => false, 'scale' => null])

@php
    $max = $scale !== null ? (float) $scale : max(1, ...array_map(fn ($i) => (float) $i['value'], $items ?: [['value' => 0]]));
@endphp

@if (collect($items)->sum('value') <= 0)
    <p class="py-6 text-center text-sm text-muted">{{ $empty }}</p>
@else
    <ul {{ $attributes->class('space-y-1') }} role="list">
        @foreach ($items as $item)
            @php
                $width = (float) $item['value'] > 0 ? max(1.5, (float) $item['value'] / $max * 100) : 0;
                $tag = ! empty($item['href']) ? 'a' : 'div';
            @endphp
            <li>
                <{{ $tag }} @if ($tag === 'a') href="{{ $item['href'] }}" wire:navigate @endif
                    title="{{ $item['hint'] ?? $item['label'].': '.$item['display'] }}"
                    @class([
                        'group rounded-lg px-2',
                        'flex min-h-9 items-center gap-3 py-1' => ! $stacked,
                        'block py-1.5' => $stacked,
                        'hover:bg-primary-50/60 focus-visible:bg-primary-50/60 focus-visible:outline-none' => $tag === 'a',
                    ])>
                    @if ($stacked)
                        <span class="flex items-baseline justify-between gap-3 text-sm">
                            <span class="truncate text-ink-2">{{ $item['label'] }}</span>
                            <span class="shrink-0 font-semibold tabular-nums text-ink">{{ $item['display'] }}</span>
                        </span>
                        <span class="mt-1.5 block h-2.5 w-full rounded-r-[4px] bg-primary-50" aria-hidden="true">
                            <span class="block h-2.5 rounded-r-[4px] bg-primary transition-opacity duration-150 group-hover:opacity-80 motion-reduce:transition-none" style="width: {{ $width }}%"></span>
                        </span>
                    @else
                        <span class="{{ $labelWidth }} shrink-0 truncate text-sm text-ink-2">{{ $item['label'] }}</span>
                        <span class="flex h-3 flex-1 items-center" aria-hidden="true">
                            <span class="block h-3 rounded-r-[4px] bg-primary transition-opacity duration-150 group-hover:opacity-80 motion-reduce:transition-none" style="width: {{ $width }}%"></span>
                        </span>
                        <span class="w-24 shrink-0 text-right text-sm font-semibold tabular-nums text-ink">{{ $item['display'] }}</span>
                    @endif
                </{{ $tag }}>
            </li>
        @endforeach
    </ul>
@endif
