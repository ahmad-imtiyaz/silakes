@props(['title', 'description' => null, 'back' => null, 'backLabel' => 'Kembali'])

<div {{ $attributes->class('mb-6 flex flex-wrap items-end justify-between gap-4') }}>
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" wire:navigate class="mb-2 inline-flex items-center gap-1 text-sm font-medium text-primary hover:text-primary-700">
                <flux:icon.arrow-left variant="micro" /> {{ $backLabel }}
            </a>
        @endif
        <h1 class="text-2xl font-extrabold tracking-tight text-primary-900">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 text-sm text-muted">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
