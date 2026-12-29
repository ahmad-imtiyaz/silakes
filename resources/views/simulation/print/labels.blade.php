{{-- Lembar label kode batang U-05C (Tahap 3, rancangan 18 bagian A): label simulasi di atas dan bawah lembar,
     setiap stiker bertuliskan "SIMULASI". --}}
<x-sim.print :title="$title" :facility="$facility" wide footer="Label latihan untuk barang fiktif.">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $title }}</h1>
            <p class="text-sm text-muted">{{ $description }}</p>
        </div>
        <div class="text-sm text-muted">{{ count($labels) }} label</div>
    </div>

    @if ($labels === [])
        <p class="rounded-xl bg-surface p-6 text-center text-sm text-muted">Tidak ada label yang cocok dengan saringan ini.</p>
    @else
        <div class="grid grid-cols-3 gap-3">
            @foreach ($labels as $label)
                <div class="break-inside-avoid rounded-lg border border-dashed border-zinc-400 p-2.5">
                    <div class="flex items-center justify-between gap-2 text-[9px] font-extrabold tracking-widest text-warning-text"><span>SIMULASI</span><span class="font-mono font-semibold tracking-normal text-muted">{{ $label['tag'] }}</span></div>
                    <div class="mt-0.5 truncate text-xs font-bold text-ink">{{ $label['title'] }}</div>
                    <div class="mt-1 h-12 [&>svg]:h-full [&>svg]:w-full">{!! \App\Support\Barcode::svg($label['code'], 40) !!}</div>
                    <div class="mt-0.5 text-center font-mono text-[11px] font-semibold">{{ $label['code'] }}</div>
                    @if ($label['lines'] !== [])
                        <div class="mt-1 space-y-0.5 text-[10px] text-ink-2">
                            @foreach ($label['lines'] as $line)<div class="truncate">{{ $line }}</div>@endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</x-sim.print>
