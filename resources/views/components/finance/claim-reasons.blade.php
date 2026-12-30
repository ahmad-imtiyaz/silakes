@props(['reasons' => []])

{{-- Pemeriksaan verifikator tiruan VK-1–VK-5: daftar {code, passed, message}. --}}
<ul {{ $attributes->merge(['class' => 'space-y-1 text-xs']) }}>
    @foreach ($reasons as $reason)
        <li class="flex items-start gap-1.5">
            @if ($reason['passed'] ?? false)
                <flux:icon.check-circle variant="mini" class="mt-px size-4 shrink-0 text-success" />
            @else
                <flux:icon.x-circle variant="mini" class="mt-px size-4 shrink-0 text-danger" />
            @endif
            <span @class(['text-ink-2' => $reason['passed'] ?? false, 'font-semibold text-danger-text' => ! ($reason['passed'] ?? false)])>
                <span class="font-mono">{{ $reason['code'] ?? '' }}</span> {{ $reason['message'] ?? '' }}
            </span>
        </li>
    @endforeach
</ul>
