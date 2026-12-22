@props(['padding' => 'p-6', 'hover' => false])

<div {{ $attributes->class(['card', $padding, 'card-hover' => $hover]) }}>
    {{ $slot }}
</div>
