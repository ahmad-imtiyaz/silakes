@props(['label', 'value', 'icon' => 'chart-bar', 'tone' => 'primary', 'hint' => null])

@php
    $tones = [
        'primary' => 'bg-primary-50 text-primary',
        'teal' => 'bg-teal-bg text-teal',
        'sky' => 'bg-sky-bg text-sky',
        'warning' => 'bg-warning-bg text-warning-text',
        'success' => 'bg-success-bg text-success-text',
        'danger' => 'bg-danger-bg text-danger-text',
    ];
@endphp

<div {{ $attributes->class('card flex items-center gap-4 p-5') }}>
    <div @class(['grid size-12 shrink-0 place-items-center rounded-xl', $tones[$tone] ?? $tones['primary']])>
        <flux:icon :icon="$icon" class="size-6" />
    </div>
    <div class="min-w-0">
        <div class="text-sm text-muted">{{ $label }}</div>
        <div class="font-display text-2xl font-extrabold text-ink">{{ $value }}</div>
        @if ($hint)
            <div class="text-xs text-muted">{{ $hint }}</div>
        @endif
    </div>
</div>
