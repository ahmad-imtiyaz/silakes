{{-- Label status. tone: info | success | warning | danger | gray | teal | sky (sama dengan Enum::color()). --}}
@props(['tone' => 'gray', 'dot' => false])

@php
    $tones = [
        'info' => 'bg-primary-50 text-primary-700 ring-primary-200',
        'success' => 'bg-success-bg text-success-text ring-success/20',
        'warning' => 'bg-warning-bg text-warning-text ring-warning/30',
        'danger' => 'bg-danger-bg text-danger-text ring-danger/20',
        'teal' => 'bg-teal-bg text-teal-text ring-teal/20',
        'sky' => 'bg-sky-bg text-sky ring-sky/20',
        'gray' => 'bg-zinc-100 text-ink-2 ring-line',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset whitespace-nowrap', $tones[$tone] ?? $tones['gray']]) }}>
    @if ($dot)
        <span class="size-1.5 rounded-full bg-current" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
