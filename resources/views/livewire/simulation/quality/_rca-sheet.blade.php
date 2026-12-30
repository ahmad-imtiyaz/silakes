{{-- Isi lembar RCA (baca saja / cetak). --}}
<div class="space-y-4 text-sm">
    @if ($rca->team)
        <div><div class="text-xs text-muted">Tim RCA</div><div>{{ $rca->team }}</div></div>
    @endif
    <div>
        <div class="mb-1 text-xs text-muted">Kronologi</div>
        <ol class="space-y-1">
            @forelse ($rca->timeline ?? [] as $row)
                <li class="flex gap-3"><span class="w-32 shrink-0 font-mono text-xs text-muted">{{ \Carbon\Carbon::parse($row['time'])->translatedFormat('d M Y H.i') }}</span><span>{{ $row['event'] }}</span></li>
            @empty
                <li class="text-muted">–</li>
            @endforelse
        </ol>
    </div>
    <div>
        <div class="mb-1 text-xs text-muted">Faktor penyebab & bukti</div>
        <ul class="space-y-1">
            @forelse ($rca->causes ?? [] as $cause)
                <li><strong>{{ \App\Simulation\Quality\RcaCauses::label($cause['category']) }}:</strong> {{ $cause['description'] }} <span class="text-muted">(bukti: {{ $cause['evidence'] }})</span></li>
            @empty
                <li class="text-muted">–</li>
            @endforelse
        </ul>
    </div>
    <div>
        <div class="mb-1 text-xs text-muted">Analisis "mengapa"</div>
        <ol class="list-decimal space-y-0.5 pl-5">
            @forelse ($rca->whys ?? [] as $why)
                <li>{{ $why }}</li>
            @empty
                <li class="list-none text-muted">–</li>
            @endforelse
        </ol>
    </div>
    <div><div class="text-xs text-muted">Akar masalah</div><div class="font-semibold">{{ $rca->root_cause ?: '–' }}</div></div>
    <div><div class="text-xs text-muted">Rekomendasi</div><div class="whitespace-pre-line">{{ $rca->recommendation ?: '–' }}</div></div>
    @if ($rca->finalized_at)
        <div class="text-xs text-muted">Final {{ $rca->finalized_at->translatedFormat('d M Y H.i') }}</div>
    @endif
</div>
