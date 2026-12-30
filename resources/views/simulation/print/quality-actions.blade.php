{{-- Daftar tindak lanjut perbaikan + hasil verifikasi U-04 (rancangan 21). --}}
<x-sim.print title="Daftar Tindak Lanjut Perbaikan" :facility="$facility" wide footer="Daftar latihan; data mutu fiktif.">
    <h1 class="font-display text-2xl font-extrabold text-primary-900">Daftar Tindak Lanjut Perbaikan</h1>
    <p class="mb-6 text-sm text-muted">{{ $filterLabel }}{{ $source ? ' · sumber '.$source->label() : '' }} · {{ $actions->count() }} tindakan · dicetak {{ now()->translatedFormat('d M Y H.i') }}</p>

    <table class="w-full border-collapse text-xs">
        <thead>
            <tr class="border-b-2 border-ink text-left">
                <th class="py-1.5 pr-2">No.</th><th class="pr-2">Sumber</th><th class="pr-2">Tindakan</th><th class="pr-2">Unit / PJ</th><th class="pr-2">Tenggat</th><th class="pr-2">Bukti</th><th class="pr-2">Hasil verifikasi</th><th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($actions as $a)
                <tr class="border-b border-line align-top">
                    <td class="py-1.5 pr-2 font-mono">{{ $a->action_number }}</td>
                    <td class="pr-2">{{ $a->source_type->label() }}{{ $a->source_label ? ' · '.$a->source_label : '' }}</td>
                    <td class="pr-2">{{ $a->title }} <span class="text-muted">({{ $a->kind->label() }})</span></td>
                    <td class="pr-2">{{ $a->unit?->name }}<br>{{ $a->pic?->name }}</td>
                    <td class="pr-2">{{ $a->due_on->translatedFormat('d M Y') }}{{ $a->isOverdue() ? ' · lewat' : '' }}</td>
                    <td class="pr-2">{{ $a->evidence ?? '–' }}{{ $a->evidence_at ? ' ('.$a->evidence_at->translatedFormat('d M Y').')' : '' }}</td>
                    <td class="pr-2">{{ $a->effectiveness_note ?? '–' }}{{ $a->closed_on ? ' ('.$a->closed_on->translatedFormat('d M Y').')' : '' }}</td>
                    <td>{{ $a->status->label() }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="py-3 text-center text-muted">Tidak ada tindakan.</td></tr>
            @endforelse
        </tbody>
    </table>
</x-sim.print>
