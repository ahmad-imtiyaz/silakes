{{-- Daftar pemeriksaan keuangan Tahap 3 (PG-1–PG-4 daftar gaji, LK-1–LK-8 laporan keuangan). checks: list<FinanceCheck>. --}}
@props(['checks', 'notes' => true])

<ul {{ $attributes->class('divide-y divide-line') }}>
    @foreach ($checks as $check)
        @php
            $passed = $check->passed();
            [$tone, $label, $icon] = match (true) {
                $passed => ['success', 'Lolos', 'check-circle'],
                $check->severity === \App\Simulation\Finance\FinanceCheck::BLOCK => ['danger', 'Memblokir', 'x-circle'],
                $check->severity === \App\Simulation\Finance\FinanceCheck::WARNING => ['warning', 'Peringatan', 'exclamation-triangle'],
                default => ['info', 'Info', 'information-circle'],
            };
            $iconColor = ['success' => 'text-success', 'danger' => 'text-danger', 'warning' => 'text-warning', 'info' => 'text-sky'][$tone];
        @endphp
        <li class="flex gap-3 px-5 py-3" wire:key="check-{{ $check->code }}">
            <flux:icon :icon="$icon" class="mt-0.5 size-5 shrink-0 {{ $iconColor }}" />
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-mono text-xs font-bold text-ink-2">{{ $check->code }}</span>
                    <span class="text-sm font-semibold text-ink">{{ $check->title }}</span>
                    <x-ui.chip :tone="$tone">{{ $label }}</x-ui.chip>
                </div>
                @if (! $passed)
                    <ul class="mt-1 list-disc space-y-0.5 pl-5 text-sm text-ink-2">
                        @foreach (array_slice($check->details, 0, 8) as $detail)
                            <li>{{ $detail }}</li>
                        @endforeach
                        @if (count($check->details) > 8)
                            <li class="text-muted">… dan {{ count($check->details) - 8 }} lainnya</li>
                        @endif
                    </ul>
                @endif
                @if ($notes && $check->note)
                    <p class="mt-1 rounded-lg bg-surface px-3 py-1.5 text-xs text-ink-2">Catatan: {{ $check->note }}</p>
                @endif
            </div>
        </li>
    @endforeach
</ul>
