@props(['session', 'href'])

<a href="{{ $href }}" wire:navigate {{ $attributes->class('card card-hover group flex flex-col gap-4 p-5') }}>
    <div class="flex items-start justify-between gap-3">
        <div class="grid size-12 shrink-0 place-items-center rounded-xl bg-primary-50 text-center leading-none text-primary-700">
            <span class="text-lg font-extrabold">{{ $session->starts_at->format('d') }}</span>
            <span class="text-[10px] font-semibold uppercase">{{ $session->starts_at->translatedFormat('M') }}</span>
        </div>
        <x-ui.chip :tone="$session->status->color()" dot>{{ $session->status->label() }}</x-ui.chip>
    </div>
    <div class="min-w-0">
        <h3 class="line-clamp-2 font-bold text-ink group-hover:text-primary-700">{{ $session->scenario->title }}</h3>
        <p class="mt-1 text-sm text-muted">{{ $session->practicumClass->course->name }} · Kelas {{ $session->practicumClass->name }}</p>
    </div>
    <div class="mt-auto flex flex-wrap gap-x-4 gap-y-1 text-xs text-ink-2">
        <span class="inline-flex items-center gap-1"><flux:icon.clock variant="micro" class="text-primary-500" /> {{ $session->starts_at->translatedFormat('l') }}, {{ $session->starts_at->format('H:i') }}–{{ $session->ends_at->format('H:i') }}</span>
        @if ($session->room)
            <span class="inline-flex items-center gap-1"><flux:icon.map-pin variant="micro" class="text-primary-500" /> {{ $session->room->name }}</span>
        @endif
    </div>
    {{ $slot }}
</a>
