<div>
    <x-ui.page-header title="Inventaris Alat"
        description="Daftar alat lab per unit praktik (Lampiran 2): lokasi, jumlah, kondisi, dan penanggung jawab. Setiap alat punya label QR; memindainya membuka kartu alat untuk melapor kerusakan.">
        <x-slot:actions>
            <flux:button variant="outline" icon="qr-code" :href="route($routePrefix.'.labels', $labelQuery)" target="_blank">Cetak label QR</flux:button>
            @if ($canManage)
                <flux:button variant="primary" icon="plus" wire:click="openItemForm">Tambah alat</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @unless ($canManage)
        <div class="mb-5 flex items-center gap-3 rounded-2xl bg-primary-50 px-4 py-3 text-sm text-primary-700">
            <flux:icon.eye variant="mini" /> <span><strong>Mode lihat.</strong> Inventaris dikelola laboran.</span>
        </div>
    @endunless

    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @foreach (\App\Enums\ItemCondition::cases() as $condition)
            @php($active = $conditionFilter === $condition->value)
            <button type="button" wire:click="filterCondition('{{ $condition->value }}')" aria-pressed="{{ $active ? 'true' : 'false' }}"
                @class(['card flex items-center justify-between gap-3 p-4 text-left transition duration-150 hover:shadow-card-hover', 'ring-2 ring-primary' => $active])>
                <span>
                    <span class="block text-sm text-muted">{{ $condition->label() }}</span>
                    <span class="font-display text-2xl font-extrabold text-ink">{{ $conditionCounts[$condition->value] ?? 0 }}</span>
                    <span class="text-xs text-muted">jenis alat</span>
                </span>
                <x-ui.chip :tone="$condition->color()" dot>{{ $condition->label() }}</x-ui.chip>
            </button>
        @endforeach
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="w-full sm:w-72">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama, kode, atau merek" aria-label="Cari alat" />
        </div>
        <select wire:model.live="unitFilter" aria-label="Saring unit" class="h-10 rounded-lg border border-line bg-white px-3 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200">
            <option value="">Semua unit</option>
            @foreach ($units as $unit)
                <option value="{{ $unit->id }}">{{ $unit->code }} · {{ \Illuminate\Support\Str::limit($unit->name, 30) }}</option>
            @endforeach
        </select>
        <select wire:model.live="roomFilter" aria-label="Saring ruang" class="h-10 rounded-lg border border-line bg-white px-3 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200">
            <option value="">Semua ruang</option>
            @foreach ($rooms as $room)
                <option value="{{ $room->id }}">{{ $room->name }}</option>
            @endforeach
        </select>
        @if ($search !== '' || $unitFilter !== '' || $roomFilter !== '' || $conditionFilter !== '')
            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="resetFilters">Hapus saringan</flux:button>
        @endif
        <span class="ml-auto text-sm text-muted">{{ $items->total() }} jenis · {{ number_format($totalQuantity, 0, ',', '.') }} unit</span>
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="search, unitFilter, roomFilter, filterCondition, resetFilters, gotoPage, nextPage, previousPage" class="transition-opacity">
        @if ($items->isEmpty())
            <x-ui.card>
                <x-ui.empty-state image="kosong-alat" title="Tidak ada alat yang cocok" description="Ubah kata pencarian atau saringan. Alat baru ditambahkan lewat tombol Tambah alat.">
                    <flux:button variant="outline" wire:click="resetFilters">Hapus saringan</flux:button>
                </x-ui.empty-state>
            </x-ui.card>
        @else
            <div class="card overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Alat</th>
                            <th class="px-5 py-3">Unit</th>
                            <th class="px-5 py-3">Lokasi</th>
                            <th class="px-5 py-3 text-right">Jumlah</th>
                            <th class="px-5 py-3">Kondisi</th>
                            <th class="px-5 py-3">Penanggung jawab</th>
                            <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($items as $item)
                            <tr wire:key="it-{{ $item->id }}" class="hover:bg-surface/60">
                                <td class="whitespace-nowrap px-5 py-3 font-mono text-xs font-semibold text-ink-2">{{ $item->code }}</td>
                                <td class="px-5 py-3">
                                    <a href="{{ route($routePrefix.'.show', $item) }}" wire:navigate class="font-semibold text-ink hover:text-primary">{{ $item->name }}</a>
                                    <span class="block max-w-xs truncate text-xs text-muted">{{ $item->specification }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($item->unit)
                                        <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-ink-2 ring-1 ring-line"><span class="size-2 rounded-full" style="background: {{ $item->unit->color }}"></span>{{ $item->unit->code }}</span>
                                    @else
                                        <span class="text-xs text-muted">–</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $item->room?->name ?? '–' }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-ink">{{ $item->quantity }}</td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$item->condition->color()" dot>{{ $item->condition->label() }}</x-ui.chip></td>
                                <td class="px-5 py-3 text-ink-2">{{ $item->pic?->name ?? '–' }}</td>
                                <td class="px-5 py-3 text-right">
                                    <flux:button size="sm" variant="ghost" icon="arrow-right" :href="route($routePrefix.'.show', $item)" wire:navigate aria-label="Buka {{ $item->name }}">Buka</flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $items->links() }}</div>
        @endif
    </div>

    @if ($canManage)
        @include('livewire.lab._item-form')
    @endif
</div>
