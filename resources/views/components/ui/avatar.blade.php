@props(['user', 'size' => 'size-9'])

@if ($user->avatar_path)
    <img src="{{ Storage::disk('public')->url($user->avatar_path) }}" alt="Foto {{ $user->name }}" {{ $attributes->class([$size, 'rounded-full object-cover']) }}>
@else
    <span {{ $attributes->class([$size, 'grid shrink-0 place-items-center rounded-full bg-primary-100 text-sm font-bold text-primary-700']) }} aria-hidden="true">
        {{ $user->initials() }}
    </span>
@endif
