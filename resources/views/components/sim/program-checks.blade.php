@props(['checks', 'print' => false, 'columns' => false])
{{-- Pemeriksaan V-1–V-5 laporan cakupan program U-06: V-1/V-2 memblokir, V-3–V-5 peringatan (boleh final bila diberi catatan). --}}
<ul {{ $attributes->class(['space-y-2' => ! $columns, 'grid gap-2 lg:grid-cols-2' => $columns, 'text-sm' => ! $print, 'text-xs' => $print]) }}>
    @foreach ($checks as $check)
        @php($tone = $check->passed() ? 'success' : ($check->blocking ? 'danger' : 'warning'))
        <li class="flex items-start gap-3 rounded-xl border border-line px-3 py-2">
            <span class="mt-0.5 font-mono text-xs font-bold text-muted">{{ $check->code }}</span>
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-semibold text-ink">{{ $check->title }}</span>
                    <x-ui.chip :tone="$tone">{{ $check->passed() ? 'Lolos' : ($check->blocking ? 'Gagal · memblokir final' : 'Peringatan') }}</x-ui.chip>
                </div>
                @if (! $check->passed())
                    <ul class="mt-1 list-disc space-y-0.5 pl-5 text-ink-2">
                        @foreach ($check->details as $detail)
                            <li>{{ $detail }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </li>
    @endforeach
</ul>
