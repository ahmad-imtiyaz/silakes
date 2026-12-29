{{-- Penugasan yang dilepas mutasi atau akhir masa kerja (perlu pengganti). Variabel: $shifts, $unitId, $emptyText --}}
<x-ui.card padding="p-0" class="overflow-hidden">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
        <div>
            <h2 class="text-base font-extrabold text-primary-900">Penugasan yang perlu pengganti</h2>
            <p class="text-xs text-muted">{{ $shifts->count() }} penugasan dilepas saat ditetapkan. Tunjuk pengganti di Jadwal &amp; Shift.</p>
        </div>
        @if ($canOpenSchedule && $shifts->isNotEmpty())
            <a href="{{ route('sim.hr.schedule', [$workspace, 'unit' => $unitId, 'tab' => 'kekosongan']) }}" wire:navigate class="text-sm font-semibold text-primary hover:text-primary-700">Buka daftar kekosongan</a>
        @endif
    </div>
    @if ($shifts->isEmpty())
        <p class="px-5 py-6 text-center text-sm text-muted">{{ $emptyText }}</p>
    @else
        <ul class="divide-y divide-line text-sm">
            @foreach ($shifts as $shift)
                <li wire:key="released-{{ $shift->id }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-2.5">
                    <div>
                        <div class="font-semibold text-ink">{{ $shift->shift_date->translatedFormat('D, d M Y') }} · {{ $shift->shiftType->name }} {{ $shift->shiftType->timeRange() }}</div>
                        <div class="text-xs text-muted">{{ $shift->serviceUnit?->name }}{{ $shift->replacement?->employee ? ' · pengganti '.$shift->replacement->employee->name : '' }}</div>
                    </div>
                    <x-ui.chip :tone="$shift->status->color()">{{ $shift->status->label() }}</x-ui.chip>
                </li>
            @endforeach
        </ul>
    @endif
</x-ui.card>
