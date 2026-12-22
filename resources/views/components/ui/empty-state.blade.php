@props(['title', 'description' => null, 'image' => 'kosong-data'])

<div {{ $attributes->class('flex flex-col items-center justify-center px-6 py-10 text-center') }}>
    <x-ui.image :name="$image" alt="" class="h-32 w-48 object-contain" width="192" height="128" />
    <h3 class="mt-4 text-base font-bold text-ink">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-md text-sm text-muted">{{ $description }}</p>
    @endif
    @if ($slot->isNotEmpty())
        <div class="mt-4">{{ $slot }}</div>
    @endif
</div>
