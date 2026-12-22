{{--
    Satu keseluruhan dibagi beberapa bagian (≤ 6), mis. status tempat tidur saat ini.
    parts: list of [label, value, class (warna blok), text (warna teks di dalam blok)]
--}}
@props(['parts' => [], 'unit' => ''])

@php
    $total = array_sum(array_map(fn ($p) => $p['value'], $parts));
    $summary = collect($parts)->map(fn ($p) => $p['label'].' '.$p['value'])->implode(', ');
@endphp

<div {{ $attributes }}>
    @if ($total <= 0)
        <p class="py-4 text-center text-sm text-muted">Belum ada data.</p>
    @else
        <div class="flex h-7 gap-[2px]" role="img" aria-label="{{ $summary }}">
            @foreach ($parts as $part)
                @continue($part['value'] <= 0)
                @php($share = $part['value'] / $total * 100)
                <div class="{{ $part['class'] }} flex items-center overflow-hidden rounded-[4px] px-2" style="width: {{ $share }}%" title="{{ $part['label'] }}: {{ $part['value'] }} {{ $unit }}">
                    @if ($share >= 14)
                        <span class="{{ $part['text'] }} text-xs font-bold">{{ $part['value'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>
        <ul class="mt-3 grid grid-cols-2 gap-x-4 gap-y-1.5 text-sm" role="list">
            @foreach ($parts as $part)
                <li class="flex items-center gap-2">
                    <span class="{{ $part['class'] }} size-3 shrink-0 rounded-sm" aria-hidden="true"></span>
                    <span class="text-ink-2">{{ $part['label'] }}</span>
                    <span class="ml-auto font-semibold tabular-nums text-ink">{{ $part['value'] }}</span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
