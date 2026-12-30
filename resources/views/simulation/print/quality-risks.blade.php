{{-- Register risiko U-04 (rancangan 21). --}}
<x-sim.print title="Register Risiko" :facility="$facility" wide footer="Register latihan; data mutu fiktif.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Register Risiko</h1>
    <p class="mb-6 text-sm text-muted">{{ $risks->count() }} risiko · skor = kemungkinan × dampak (1–25) · dicetak {{ now()->translatedFormat('d M Y H.i') }}</p>

    <table class="w-full border-collapse text-xs">
        <thead>
            <tr class="border-b-2 border-ink text-left">
                <th class="py-1.5 pr-2">No.</th><th class="pr-2">Unit / proses</th><th class="pr-2">Risiko · sebab · dampak</th><th class="pr-2">Pengendalian</th><th class="pr-2">Awal</th><th class="pr-2">Mitigasi</th><th class="pr-2">Residual</th><th>PJ</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($risks as $r)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-2 font-mono">{{ $r->risk_number }}</td>
                    <td class="pr-2">{{ $r->unit->name }}<br><span class="text-muted">{{ $r->process }}</span></td>
                    <td class="pr-2"><strong>{{ $r->risk }}</strong><br>Sebab: {{ $r->cause }}<br>Dampak: {{ $r->impact_text }}</td>
                    <td class="pr-2">{{ $r->existing_controls ?: '–' }}</td>
                    <td class="pr-2 whitespace-nowrap">{{ $r->likelihood }}×{{ $r->impact }} = {{ $r->score }}<br>{{ $r->level->label() }}</td>
                    <td class="pr-2">
                        @forelse ($actionsByRisk[$r->id] ?? [] as $a)
                            <div>{{ $a->action_number }} {{ $a->title }} ({{ $a->status->label() }})</div>
                        @empty
                            –
                        @endforelse
                    </td>
                    <td class="pr-2 whitespace-nowrap">{{ $r->residual_level ? $r->residual_likelihood.'×'.$r->residual_impact.' = '.$r->residual_score : '–' }}@if ($r->residual_level)<br>{{ $r->residual_level->label() }} · {{ $r->residual_status->label() }}@endif</td>
                    <td>{{ $r->owner?->name }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-3 text-center text-muted">Belum ada risiko.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-sim.print>
