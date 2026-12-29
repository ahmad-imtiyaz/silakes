{{--
    Umpan balik otomatis untuk mahasiswa (rancangan 17 bagian B): cuplikan kunci jawaban yang dibekukan saat
    hasil kerja dikumpulkan, tampil setelah sesi ditutup. $feedback = App\Grading\AutoFeedback::for().
    open: rincian langsung terbuka (halaman praktikum) atau dilipat (halaman Nilai).
--}}
@props(['feedback', 'open' => true])

@php($statuses = \App\Grading\AutoFeedback::STUDENT_STATUSES)
<details {{ $attributes->class(['group']) }} @if ($open) open @endif>
    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 [&::-webkit-details-marker]:hidden">
        <span class="min-w-0">
            <span class="flex items-center gap-2 text-base font-extrabold text-primary-900"><flux:icon.sparkles class="size-5 text-primary-500" /> Umpan balik otomatis</span>
            <span class="mt-0.5 block text-xs text-muted">{{ count($feedback['rows']) }} pemeriksaan dari paket data · dibekukan saat hasil dikumpulkan, {{ $feedback['taken_at']->translatedFormat('d M Y H:i') }}</span>
        </span>
        <span class="flex flex-wrap items-center gap-1.5">
            @foreach ($statuses as $key => $meta)
                @if (($feedback['tally'][$key] ?? 0) > 0)
                    <x-ui.chip :tone="$meta['tone']">{{ $feedback['tally'][$key] }} {{ mb_strtolower($meta['label']) }}</x-ui.chip>
                @endif
            @endforeach
            <flux:icon.chevron-down class="size-4 text-muted transition group-open:rotate-180" />
        </span>
    </summary>

    <p class="mt-3 rounded-lg bg-primary-50 px-3 py-2 text-xs text-primary-700">
        Umpan balik ini dibuat otomatis dengan mencocokkan data simulasi kelompok dengan hasil yang diharapkan paket data. Nilai tetap ditentukan dosen lewat rubrik.
    </p>

    <ul class="mt-3 divide-y divide-line rounded-xl border border-line">
        @foreach ($feedback['rows'] as $row)
            @php($meta = $statuses[$row['status']] ?? $statuses['manual'])
            <li @class(['px-4 py-3', 'bg-danger-bg/40' => $row['status'] === 'mismatch'])>
                <div class="flex items-start justify-between gap-3">
                    <p class="text-sm font-semibold text-ink"><span class="mr-1.5 font-mono text-xs font-normal text-muted">{{ $row['unit'] }}</span>{{ $row['title'] }}</p>
                    <x-ui.chip :tone="$meta['tone']" class="shrink-0">{{ $meta['label'] }}</x-ui.chip>
                </div>
                <dl class="mt-1.5 grid gap-x-6 gap-y-1 text-xs sm:grid-cols-2">
                    <div><dt class="text-muted">Hasil kelompok</dt><dd class="font-medium text-ink">{{ $row['actual'] }}</dd></div>
                    <div><dt class="text-muted">Yang diharapkan</dt><dd class="text-ink-2">{{ $row['expected'] }}</dd></div>
                </dl>
            </li>
        @endforeach
    </ul>
</details>
