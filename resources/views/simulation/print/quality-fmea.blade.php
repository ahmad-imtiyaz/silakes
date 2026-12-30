{{-- Lembar FMEA U-04 (rancangan 21). --}}
<x-sim.print :title="'Lembar '.$fmea->fmea_number" :facility="$facility" wide footer="Lembar FMEA latihan; data mutu fiktif.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Lembar FMEA {{ $fmea->fmea_number }}</h1>
    <p class="mb-4 text-sm text-muted">{{ $fmea->process }} · {{ $fmea->status->label() }}{{ $fmea->change_effective_on ? ' · perubahan berlaku '.$fmea->change_effective_on->translatedFormat('d M Y') : '' }}</p>
    <table class="mb-4 w-full text-sm">
        <tr><td class="w-40 py-0.5 text-muted">Ruang lingkup</td><td>{{ $fmea->scope ?: '–' }}</td></tr>
        <tr><td class="py-0.5 text-muted">Tim</td><td>{{ $fmea->team ?: '–' }}</td></tr>
        <tr><td class="py-0.5 text-muted">Prioritas</td><td>RPN ≥ {{ \App\Simulation\Quality\FmeaPriority::RPN_THRESHOLD }} atau S ≥ {{ \App\Simulation\Quality\FmeaPriority::SEVERITY_THRESHOLD }}</td></tr>
    </table>

    <table class="w-full border-collapse text-xs">
        <thead>
            <tr class="border-b-2 border-ink text-left">
                <th class="py-1.5 pr-2">#</th><th class="pr-2">Langkah</th><th class="pr-2">Mode kegagalan</th><th class="pr-2">Dampak</th><th class="pr-2">Sebab</th><th class="pr-2">Kontrol</th><th class="px-1 text-center">S</th><th class="px-1 text-center">O</th><th class="px-1 text-center">D</th><th class="px-1 text-center">RPN</th><th class="pr-2">Tindakan</th><th class="text-center">RPN sesudah</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($fmea->modes->sortBy('position') as $m)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-2">{{ $m->position }}</td>
                    <td class="pr-2">{{ $m->process_step }}</td>
                    <td class="pr-2">{{ $m->failure_mode }}</td>
                    <td class="pr-2">{{ $m->effect }}</td>
                    <td class="pr-2">{{ $m->cause }}</td>
                    <td class="pr-2">{{ $m->controls ?: '–' }}</td>
                    <td class="px-1 text-center">{{ $m->severity }}</td>
                    <td class="px-1 text-center">{{ $m->occurrence }}</td>
                    <td class="px-1 text-center">{{ $m->detection }}</td>
                    <td class="px-1 text-center font-bold">{{ $m->rpn }}{{ $m->requiresAction() ? ' *' : '' }}</td>
                    <td class="pr-2">
                        @forelse ($actionsByMode[$m->id] ?? [] as $a)
                            <div>{{ $a->action_number }} {{ $a->title }} · {{ $a->pic?->name }} ({{ $a->status->label() }})</div>
                        @empty
                            –
                        @endforelse
                    </td>
                    <td class="text-center">{{ $m->after_rpn ?? '–' }}</td>
                </tr>
            @empty
                <tr><td colspan="12" class="py-3 text-center text-muted">Belum ada mode kegagalan.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="mt-2 text-xs text-muted">* prioritas, wajib punya tindakan mitigasi.</p>
</x-sim.print>
