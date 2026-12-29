{{--
    Grafik suhu satu titik pantau (U-05C Tahap 3): garis bacaan sensor, pita rentang batas, titik merah untuk bacaan
    di luar batas, belah ketupat untuk catatan manual, dan label hanya pada suhu tertinggi/terendah yang menyimpang.
    Arahkan kursor (atau fokus lalu tombol panah) untuk melihat jam dan suhu tiap bacaan; tabel bacaan ada di halaman.
    points: list of [at => Carbon, value => float, manual => bool, note => ?string]
--}}
@props(['points' => [], 'min', 'max', 'from', 'to', 'static' => false])

@php
    $W = 760; $H = 250; $L = 48; $R = 16; $T = 28; $B = 30;
    $min = (float) $min; $max = (float) $max;
    $values = array_column($points, 'value');
    $lo = min($min, ...($values ?: [$min]));
    $hi = max($max, ...($values ?: [$max]));
    $pad = max(1.0, ($hi - $lo) * 0.15);
    $lo -= $pad; $hi += $pad;
    $step = collect([0.5, 1, 2, 5, 10, 20])->first(fn ($s) => ($hi - $lo) / $s <= 6) ?? 20;
    $lo = floor($lo / $step) * $step; $hi = ceil($hi / $step) * $step;
    $fromTs = $from->getTimestamp(); $range = max(1, $to->getTimestamp() - $fromTs);
    $x = fn ($at) => round($L + ($at->getTimestamp() - $fromTs) / $range * ($W - $L - $R), 1);
    $y = fn ($v) => round($T + ($hi - $v) / ($hi - $lo) * ($H - $T - $B), 1);
    $fmt = fn ($v) => number_format((float) $v, 1, ',', '.');
    $out = fn ($v) => $v < $min || $v > $max;

    // Garis sensor diputus bila ada jeda bacaan lebih dari 90 menit.
    $segments = []; $current = []; $prev = null;
    foreach ($points as $p) {
        if ($p['manual']) { continue; }
        if ($prev !== null && $p['at']->getTimestamp() - $prev->getTimestamp() > 5400) { $segments[] = $current; $current = []; }
        $current[] = $x($p['at']).','.$y($p['value']);
        $prev = $p['at'];
    }
    if ($current !== []) { $segments[] = $current; }

    // Sumbu waktu: tiap 4 jam untuk rentang ≤ 36 jam, tiap hari untuk rentang lebih panjang.
    $ticksX = [];
    if ($range <= 36 * 3600) {
        for ($t = $from->copy()->startOfHour()->addHours((4 - $from->hour % 4) % 4); $t->lessThanOrEqualTo($to); $t = $t->copy()->addHours(4)) {
            if ($t->greaterThanOrEqualTo($from)) { $ticksX[] = [$x($t), $t->format('H.i')]; }
        }
    } else {
        for ($t = $from->copy()->startOfDay()->addDay(); $t->lessThanOrEqualTo($to); $t = $t->copy()->addDay()) {
            $ticksX[] = [$x($t), $t->translatedFormat('d M')];
        }
    }

    $outside = array_values(array_filter($points, fn ($p) => $out($p['value'])));
    $peak = collect($outside)->filter(fn ($p) => $p['value'] > $max)->sortByDesc('value')->first();
    $trough = collect($outside)->filter(fn ($p) => $p['value'] < $min)->sortBy('value')->first();

    $hover = array_map(fn ($p) => [
        'x' => $x($p['at']), 'y' => $y($p['value']),
        't' => $p['at']->translatedFormat('D, d M · H.i'),
        'v' => $fmt($p['value']).' °C',
        'm' => $p['manual'], 'o' => $out($p['value']),
        'n' => $p['note'],
    ], $points);
    $summary = count($points).' bacaan, '.count($outside).' di luar batas '.$fmt($min).'–'.$fmt($max).' °C';
@endphp

<div {{ $attributes->class('relative') }}
    @unless ($static)
        x-data="{ pts: @js($hover), i: null,
            get p() { return this.i === null ? { x: 0, y: 0, o: false } : this.pts[this.i]; },
            pick(e) { const r = this.$refs.svg.getBoundingClientRect(); const vx = (e.clientX - r.left) / r.width * {{ $W }}; let best = null, d = 1e9;
                this.pts.forEach((p, k) => { const dd = Math.abs(p.x - vx); if (dd < d) { d = dd; best = k; } }); this.i = best; },
            step(n) { if (! this.pts.length) return; this.i = this.i === null ? (n > 0 ? 0 : this.pts.length - 1) : Math.min(this.pts.length - 1, Math.max(0, this.i + n)); } }"
    @endunless>
    @if ($points === [])
        <p class="py-10 text-center text-sm text-muted">Belum ada bacaan pada rentang ini.</p>
    @else
        <svg x-ref="svg" viewBox="0 0 {{ $W }} {{ $H }}" class="block h-auto w-full select-none" role="img" aria-label="Grafik suhu: {{ $summary }}"
            @unless ($static) tabindex="0" @pointermove="pick($event)" @pointerleave="i = null" @keydown.right.prevent="step(1)" @keydown.left.prevent="step(-1)" @blur="i = null" @endunless
            style="outline: none">
            {{-- Pita rentang batas --}}
            <rect x="{{ $L }}" y="{{ $y($max) }}" width="{{ $W - $L - $R }}" height="{{ max(0, $y($min) - $y($max)) }}" class="fill-success-bg" />
            @foreach ([$max, $min] as $limit)
                <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ $y($limit) }}" y2="{{ $y($limit) }}" class="stroke-success" stroke-width="1" stroke-dasharray="4 3" />
            @endforeach
            <text x="{{ $W - $R - 4 }}" y="{{ $y($max) - 4 }}" text-anchor="end" class="fill-success-text" font-size="11" font-weight="600">Batas atas {{ $fmt($max) }} °C</text>
            <text x="{{ $W - $R - 4 }}" y="{{ $y($min) + 13 }}" text-anchor="end" class="fill-success-text" font-size="11" font-weight="600">Batas bawah {{ $fmt($min) }} °C</text>

            {{-- Sumbu & garis bantu --}}
            @for ($v = $lo; $v <= $hi + 0.0001; $v += $step)
                <line x1="{{ $L }}" x2="{{ $W - $R }}" y1="{{ $y($v) }}" y2="{{ $y($v) }}" class="stroke-line" stroke-width="1" @if (abs($v - $lo) > 0.0001) stroke-opacity="0.6" @endif />
                <text x="{{ $L - 8 }}" y="{{ $y($v) + 4 }}" text-anchor="end" class="fill-muted" font-size="11">{{ $fmt($v) }}</text>
            @endfor
            @foreach ($ticksX as [$tx, $tl])
                <line x1="{{ $tx }}" x2="{{ $tx }}" y1="{{ $H - $B }}" y2="{{ $H - $B + 4 }}" class="stroke-muted" stroke-width="1" />
                <text x="{{ $tx }}" y="{{ $H - $B + 17 }}" text-anchor="middle" class="fill-muted" font-size="11">{{ $tl }}</text>
            @endforeach
            <text x="{{ $L - 8 }}" y="12" text-anchor="end" class="fill-muted" font-size="11">°C</text>

            {{-- Garis sensor --}}
            @foreach ($segments as $segment)
                @if (count($segment) === 1)
                    <circle cx="{{ explode(',', $segment[0])[0] }}" cy="{{ explode(',', $segment[0])[1] }}" r="2.5" class="fill-primary" />
                @else
                    <polyline points="{{ implode(' ', $segment) }}" fill="none" class="stroke-primary" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" />
                @endif
            @endforeach

            {{-- Bacaan di luar batas (titik merah bercincin putih) dan catatan manual (belah ketupat) --}}
            @foreach ($points as $p)
                @if ($p['manual'])
                    @php($cx = $x($p['at']))
                    @php($cy = $y($p['value']))
                    <path d="M {{ $cx }} {{ $cy - 6 }} L {{ $cx + 6 }} {{ $cy }} L {{ $cx }} {{ $cy + 6 }} L {{ $cx - 6 }} {{ $cy }} Z" stroke="white" stroke-width="2" class="{{ $out($p['value']) ? 'fill-danger' : 'fill-ink-2' }}" />
                @elseif ($out($p['value']))
                    <circle cx="{{ $x($p['at']) }}" cy="{{ $y($p['value']) }}" r="4.5" stroke="white" stroke-width="2" class="fill-danger" />
                @endif
            @endforeach

            @foreach (array_filter([$peak ? [$peak, 'Tertinggi'] : null, $trough ? [$trough, 'Terendah'] : null]) as [$p, $word])
                @php($lx = min($W - $R - 60, max($L + 60, $x($p['at']))))
                @php($ly = $word === 'Tertinggi' ? $y($p['value']) - 10 : $y($p['value']) + 20)
                <text x="{{ $lx }}" y="{{ $ly }}" text-anchor="middle" class="fill-ink" font-size="12" font-weight="700">{{ $word }} {{ $fmt($p['value']) }} °C · {{ $p['at']->format('H.i') }}</text>
            @endforeach

            @unless ($static)
                {{-- <template x-if> tidak berlaku di dalam SVG, jadi garis bantu memakai x-show + titik aman `p`. --}}
                <g x-show="i !== null" style="display: none">
                    <line :x1="p.x" :x2="p.x" y1="{{ $T }}" y2="{{ $H - $B }}" class="stroke-ink-2" stroke-width="1" stroke-dasharray="3 3" />
                    <circle :cx="p.x" :cy="p.y" r="5" stroke="white" stroke-width="2" :class="p.o ? 'fill-danger' : 'fill-primary'" />
                </g>
            @endunless
        </svg>

        @unless ($static)
            <div x-show="i !== null" x-cloak class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-lg border border-line bg-white px-2.5 py-1.5 text-xs shadow-card"
                :style="i !== null && `left: ${Math.min(88, Math.max(12, pts[i].x / {{ $W }} * 100))}%; top: calc(${pts[i].y / {{ $H }} * 100}% - 10px)`">
                <template x-if="i !== null">
                    <div class="whitespace-nowrap">
                        <div class="text-muted" x-text="pts[i].t"></div>
                        <div class="font-semibold tabular-nums text-ink"><span x-text="pts[i].v"></span> <span class="font-normal text-muted" x-text="pts[i].m ? '· manual' : '· sensor'"></span></div>
                        <div x-show="pts[i].o" class="font-semibold text-danger-text">Di luar batas</div>
                        <div x-show="pts[i].n" class="max-w-56 truncate text-ink-2" x-text="pts[i].n"></div>
                    </div>
                </template>
            </div>
        @endunless

        <div class="mt-2 flex flex-wrap items-center gap-x-5 gap-y-1 text-xs text-ink-2">
            <span class="inline-flex items-center gap-1.5"><span class="h-0.5 w-5 rounded bg-primary"></span>Bacaan sensor (tiap 30 menit)</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rotate-45 bg-ink-2"></span>Catatan manual</span>
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-full bg-danger"></span>Di luar batas</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-5 rounded-sm border border-dashed border-success bg-success-bg"></span>Rentang batas {{ $fmt($min) }}–{{ $fmt($max) }} °C</span>
        </div>
    @endif
</div>
