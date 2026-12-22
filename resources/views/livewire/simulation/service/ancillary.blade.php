<div wire:poll.15s>
    <x-ui.page-header title="Pelayanan penunjang" description="Permintaan laboratorium, radiologi, dan farmasi dari poli/IGD. Hasil berupa teks fiktif dari paket data dosen." />

    <div class="mb-5 inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
        @foreach (['active' => 'Perlu diproses', 'done' => 'Selesai', 'all' => 'Semua'] as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $status === $key ? 'true' : 'false' }}" wire:click="$set('status', '{{ $key }}')" @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $status === $key, 'text-ink-2 hover:text-primary-700' => $status !== $key])>{{ $label }}</button>
        @endforeach
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        @if ($this->orders->isEmpty())
            <x-ui.empty-state title="Tidak ada permintaan" description="Permintaan pemeriksaan dari petugas pelayanan akan muncul di sini." />
        @else
            <ul class="divide-y divide-line">
                @foreach ($this->orders as $order)
                    <li class="flex flex-wrap items-center gap-4 px-5 py-4" wire:key="o-{{ $order->id }}">
                        <div class="grid size-11 shrink-0 place-items-center rounded-xl bg-teal-bg text-teal-text">
                            <flux:icon :icon="match ($order->serviceUnit->type) { \App\Enums\ServiceUnitType::Radiology => 'viewfinder-circle', \App\Enums\ServiceUnitType::Pharmacy => 'archive-box', default => 'beaker' }" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-ink">{{ $order->serviceType->name }} <span class="font-normal text-muted">· {{ $order->serviceUnit->name }}</span></div>
                            <div class="mt-0.5 text-xs text-muted">{{ $order->visit->patient->name }} ({{ $order->visit->patient->rm_number }}) · dari {{ $order->visit->serviceUnit->name }} · diminta {{ $order->requested_at->translatedFormat('d M H:i') }}</div>
                            @if ($order->result_text)
                                <p class="mt-2 rounded-lg bg-surface p-2 text-sm text-ink-2">{{ $order->result_text }}</p>
                            @endif
                        </div>
                        <x-ui.chip :tone="$order->status->color()" dot>{{ $order->status->label() }}</x-ui.chip>
                        @if ($canProcess)
                            @if ($order->status === \App\Enums\AncillaryOrderStatus::Requested)
                                <flux:button size="sm" variant="outline" icon="play" wire:click="startOrder({{ $order->id }})">Proses</flux:button>
                            @elseif ($order->status === \App\Enums\AncillaryOrderStatus::Processing)
                                <flux:button size="sm" variant="primary" icon="document-check" wire:click="completeOrder({{ $order->id }})">Kirim hasil</flux:button>
                            @endif
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>
</div>
