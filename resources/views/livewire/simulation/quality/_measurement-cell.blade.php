{{-- Satu pengukuran (unit sumber) beserta tombolnya. Butuh $m, $indicator, $period, $canRecord, $canManage. --}}
<div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line bg-white px-3 py-2" wire:key="m-{{ $m->id }}">
    <div class="min-w-0">
        <div class="text-xs font-semibold text-ink">{{ $m->unit->name }}</div>
        <div class="text-xs text-muted tabular-nums">
            A {{ $m->numerator === null ? '–' : angka((float) $m->numerator, 2) }} · B {{ $m->denominator === null ? '–' : angka((float) $m->denominator, 2) }}
            · <span class="font-semibold text-ink-2">{{ \App\Simulation\Quality\Achievement::format($m->result === null ? null : (float) $m->result, $indicator->unit_label) }}</span>
            @if (! $m->data_complete)
                · data belum lengkap
            @endif
        </div>
    </div>
    <div class="flex flex-wrap items-center gap-1.5">
        <x-ui.chip :tone="$m->outcome->color()">{{ $m->outcome->label() }}</x-ui.chip>
        <x-ui.chip :tone="$m->status->color()" dot>{{ $m->status->label() }}</x-ui.chip>
        @unless ($m->isValidated())
            @if ($canRecord && ! $indicator->isAuto())
                <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="openMeasurement({{ $indicator->id }}, {{ $period->start->format('Ymd') }}, {{ $m->sim_quality_unit_id }})" aria-label="Ubah pengukuran {{ $m->unit->name }}" />
            @endif
            @if ($canManage && $period->isFinished())
                <flux:button size="xs" variant="primary" icon="check" wire:click="validateMeasurement({{ $m->id }})" wire:loading.attr="disabled">Validasi</flux:button>
            @endif
            @if ($canRecord && ! $m->is_history)
                <flux:button size="xs" variant="ghost" icon="trash" wire:click="deleteMeasurement({{ $m->id }})" wire:confirm="Hapus draf pengukuran {{ $m->unit->name }}?" aria-label="Hapus draf {{ $m->unit->name }}" />
            @endif
        @else
            @if ($canManage && ! $m->is_history)
                <flux:button size="xs" variant="ghost" icon="lock-open" wire:click="openUnvalidate({{ $m->id }})">Buka</flux:button>
            @endif
        @endunless
    </div>
</div>
