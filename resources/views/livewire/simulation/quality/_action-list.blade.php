{{-- Daftar tindak lanjut tertaut ke satu sumber U-04. Butuh $actions, $workspace. --}}
@if ($actions->isEmpty())
    <p class="text-sm text-muted">Belum ada tindak lanjut.</p>
@else
    <ul class="divide-y divide-line">
        @foreach ($actions as $action)
            <li class="py-2.5 text-sm" wire:key="act-{{ $action->id }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <a href="{{ route('sim.quality.actions', $workspace) }}?cari={{ $action->action_number }}&status=" wire:navigate class="font-mono font-semibold text-primary-700 hover:underline">{{ $action->action_number }}</a>
                    <span class="flex flex-wrap gap-1">
                        <x-ui.chip :tone="$action->status->color()" dot>{{ $action->status->label() }}</x-ui.chip>
                        @if ($action->isOverdue())<x-ui.chip tone="danger">Lewat tenggat</x-ui.chip>@endif
                    </span>
                </div>
                <div class="mt-0.5 text-ink-2">{{ $action->title }}</div>
                <div class="text-xs text-muted">{{ $action->kind->label() }} · PJ {{ $action->pic?->name ?? '–' }} · tenggat {{ $action->due_on->translatedFormat('d M Y') }}</div>
            </li>
        @endforeach
    </ul>
@endif
