@props([
    'title',
    'description',
])

<div class="flex w-full flex-col gap-1">
    <h1 class="text-2xl font-extrabold text-primary-900">{{ $title }}</h1>
    <p class="text-sm text-muted">{{ $description }}</p>
</div>
