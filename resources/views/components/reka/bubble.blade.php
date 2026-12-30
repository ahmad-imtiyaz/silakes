{{-- Balon ucapan REKA. tail = arah ekor balon (bottom | left | right). --}}
@props(['tail' => 'bottom'])

<div {{ $attributes->class('reka-bubble rounded-2xl border border-line bg-white px-4 py-3 text-sm leading-relaxed text-ink-2 shadow-card') }} data-tail="{{ $tail }}">
    {{ $slot }}
</div>
