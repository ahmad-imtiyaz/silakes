<div>
    <x-ui.page-header title="Perencanaan & Pengadaan" description="Unit pemakai mengusulkan kebutuhan → Petugas Pengadaan menyusun rencana kebutuhan dari saldo, konsumsi, dan usulan unit → Pemberi Persetujuan menyetujui → pesanan ke pemasok.">
        <x-slot:actions>
            @if ($tab === 'usulan' && $canPropose)
                <flux:button variant="primary" icon="plus" wire:click="openProposal">Tambah usulan</flux:button>
            @elseif ($tab === 'rencana' && $canProcure)
                <flux:button variant="primary" icon="calculator" wire:click="openPlan">Susun rencana kebutuhan</flux:button>
            @elseif ($tab === 'ulang' && $canProcure && ! $reorderDraft)
                <flux:button variant="primary" icon="arrow-path-rounded-square" wire:click="prepareReorder" wire:confirm="Susun usulan pemesanan ulang dari semua barang yang mencapai titik pesan ulang?">Susun usulan pemesanan ulang</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-3 sm:grid-cols-4">
        @foreach ([['Usulan unit', 'Unit Pemakai', 'pencil-square'], ['Rencana kebutuhan', 'Petugas Pengadaan', 'calculator'], ['Disetujui / ditolak', 'Pemberi Persetujuan', 'check-badge'], ['Pesanan ke pemasok', 'Petugas Pengadaan', 'shopping-cart']] as $i => [$step, $who, $icon])
            <div class="flex items-center gap-3 rounded-2xl border border-line bg-white p-3">
                <div class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon :icon="$icon" class="size-5" /></div>
                <div class="min-w-0">
                    <div class="text-sm font-semibold text-ink">{{ $i + 1 }}. {{ $step }}</div>
                    <div class="text-xs text-muted">{{ $who }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (\App\Livewire\Simulation\Logistics\ProcurementIndex::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                    {{ $label }}
                </button>
            @endforeach
        </div>
        @if ($tab === 'usulan')
            <div class="w-48"><flux:input type="month" wire:model.live="month" aria-label="Bulan usulan" /></div>
        @elseif ($tab === 'rencana' || $tab === 'ulang')
            <div class="w-48">
                <flux:select wire:model.live="status" aria-label="Status rencana">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach ($planStatuses as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @else
            <div class="w-48">
                <flux:select wire:model.live="status" aria-label="Status pesanan">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach ($orderStatuses as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
    </div>

    @if ($tab === 'usulan')
        @if ($lockedBy)
            <div class="mb-4 flex items-start gap-3 rounded-2xl border border-warning/40 bg-warning-bg p-4 text-sm text-warning-text">
                <flux:icon.lock-closed class="mt-0.5 size-5 shrink-0" />
                <span>Usulan {{ $monthDate->translatedFormat('F Y') }} terkunci karena rencana kebutuhan <strong>{{ $lockedBy->plan_number }}</strong> sudah {{ mb_strtolower($lockedBy->status->label()) }}.</span>
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            <x-ui.card padding="p-0" class="overflow-hidden lg:col-span-2">
                <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
                <div class="border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">Usulan unit untuk {{ $monthDate->translatedFormat('F Y') }}</h2>
                </div>
                @if ($proposals->isEmpty())
                    <x-ui.empty-state title="Belum ada usulan untuk bulan ini" description="Unit pemakai mengusulkan perkiraan kebutuhan per barang. Usulan dipakai di rumus rencana kebutuhan bersama saldo dan konsumsi bulan lalu." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr>
                                    <th class="px-5 py-2.5">Barang</th>
                                    <th class="px-5 py-2.5">Unit</th>
                                    <th class="px-5 py-2.5 text-right">Jumlah</th>
                                    <th class="px-5 py-2.5">Catatan</th>
                                    <th class="px-5 py-2.5"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($proposals as $proposal)
                                    <tr wire:key="proposal-{{ $proposal->id }}" class="align-top">
                                        <td class="px-5 py-3"><div class="font-semibold text-ink">{{ $proposal->item->name }}</div><div class="font-mono text-xs text-muted">{{ $proposal->item->code }}</div></td>
                                        <td class="px-5 py-3 text-ink-2">{{ $proposal->location->name }}<div class="text-xs text-muted">{{ $proposal->proposer?->name ?? '–' }}</div></td>
                                        <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums font-semibold text-ink">{{ $proposal->item->quantityLabel($proposal->quantity) }}</td>
                                        <td class="px-5 py-3 text-ink-2">{{ $proposal->note ?? '–' }}</td>
                                        <td class="px-5 py-3 text-right whitespace-nowrap">
                                            @if ($canPropose && ! $lockedBy)
                                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="editProposal({{ $proposal->id }})" aria-label="Ubah usulan {{ $proposal->item->name }}" />
                                                <flux:button size="sm" variant="ghost" icon="trash" wire:click="deleteProposal({{ $proposal->id }})" wire:confirm="Hapus usulan {{ $proposal->item->name }} dari {{ $proposal->location->name }}?" aria-label="Hapus usulan {{ $proposal->item->name }}" />
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card>
                <h2 class="mb-1 text-base font-extrabold text-primary-900">Total usulan per barang</h2>
                <p class="mb-4 text-xs text-muted">Angka ini yang dipakai rumus rencana kebutuhan sebagai "usulan unit".</p>
                @forelse ($proposalTotals as $total)
                    <div class="flex items-center justify-between gap-3 border-b border-line py-2 text-sm last:border-0">
                        <div class="min-w-0"><div class="truncate font-semibold text-ink">{{ $total['item']->name }}</div><div class="text-xs text-muted">{{ $total['units'] }} unit mengusulkan</div></div>
                        <div class="whitespace-nowrap tabular-nums font-semibold text-primary-800">{{ $total['item']->quantityLabel($total['quantity']) }}</div>
                    </div>
                @empty
                    <p class="text-sm text-muted">Belum ada usulan.</p>
                @endforelse
            </x-ui.card>
        </div>
    @elseif ($tab === 'rencana' || $tab === 'ulang')
        @if ($tab === 'ulang')
            @include('livewire.simulation.logistics._reorder-board')
        @endif
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($tab === 'ulang')
                <div class="border-b border-line px-5 py-3"><h2 class="text-base font-extrabold text-primary-900">Usulan pemesanan ulang</h2></div>
            @endif
            @if ($plans->isEmpty())
                @if ($tab === 'ulang')
                    <x-ui.empty-state title="Belum ada usulan pemesanan ulang" description="Susun usulan bila ada barang yang mencapai titik pesan ulang. Usulan lalu diajukan, disetujui Pemberi Persetujuan, dan dijadikan pesanan seperti rencana kebutuhan." />
                @else
                    <x-ui.empty-state title="Belum ada rencana kebutuhan" description="Petugas Pengadaan menyusun rencana kebutuhan per bulan. Jumlah usulan dihitung otomatis: max(konsumsi bulan lalu, usulan unit) + stok minimum − saldo." />
                @endif
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">{{ $tab === 'ulang' ? 'No. usulan' : 'No. rencana' }}</th>
                                <th class="px-5 py-2.5">{{ $tab === 'ulang' ? 'Disusun bulan' : 'Bulan' }}</th>
                                <th class="px-5 py-2.5 text-right">Barang perlu dipesan</th>
                                <th class="px-5 py-2.5 text-right">Perkiraan nilai</th>
                                <th class="px-5 py-2.5">Disusun</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($plans as $plan)
                                <tr wire:key="plan-{{ $plan->id }}">
                                    <td class="px-5 py-3 font-mono font-semibold text-primary-800">{{ $plan->plan_number }}</td>
                                    <td class="px-5 py-3 text-ink">{{ $plan->period->translatedFormat('F Y') }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink">{{ $plan->lines->where('proposed_quantity', '>', 0)->count() }} dari {{ $plan->lines->count() }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ rupiah($plan->total()) }}</td>
                                    <td class="px-5 py-3 text-xs text-muted">{{ $plan->calculated_at?->translatedFormat('d M Y H:i') }}<br>{{ $plan->preparer?->name ?? '–' }}</td>
                                    <td class="px-5 py-3">
                                        <x-ui.chip :tone="$plan->status->color()" dot>{{ $plan->status->label() }}</x-ui.chip>
                                        @if ($plan->orders_count > 0)<div class="mt-1 text-xs text-muted">{{ $plan->orders_count }} pesanan</div>@endif
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <flux:button size="sm" variant="ghost" icon-trailing="chevron-right" :href="route('sim.logistics.plan', [$workspace, $plan->id])" wire:navigate>Buka</flux:button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $plans->links() }}</div>
            @endif
        </x-ui.card>
    @else
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($orders->isEmpty())
                <x-ui.empty-state title="Belum ada pesanan yang cocok" description="Pesanan dibuat Petugas Pengadaan dari rencana kebutuhan yang sudah disetujui: satu pesanan untuk satu pemasok dan satu gudang tujuan." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">No. pesanan</th>
                                <th class="px-5 py-2.5">Pemasok · gudang</th>
                                <th class="px-5 py-2.5">Barang (diterima / dipesan)</th>
                                <th class="px-5 py-2.5 text-right">Nilai</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($orders as $order)
                                <tr wire:key="order-{{ $order->id }}" class="align-top">
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono font-semibold text-primary-800">{{ $order->po_number }}</span>
                                            @if ($order->is_history)<x-ui.chip tone="gray">Riwayat</x-ui.chip>@endif
                                        </div>
                                        <div class="text-xs text-muted">Dipesan {{ $order->ordered_at->translatedFormat('d M Y') }}</div>
                                        @if ($order->expected_at)
                                            <div @class(['text-xs', 'font-semibold text-danger-text' => $order->status->isOpen() && $order->expected_at->lt(today()), 'text-muted' => ! ($order->status->isOpen() && $order->expected_at->lt(today()))])>
                                                Janji datang {{ $order->expected_at->translatedFormat('d M Y') }}{{ $order->status->isOpen() && $order->expected_at->lt(today()) ? ' · terlambat' : '' }}
                                            </div>
                                        @endif
                                        <div class="text-xs text-muted">{{ $order->plan ? 'dari '.$order->plan->plan_number : ($order->is_history ? 'sebelum saldo awal (paket data)' : 'paket data') }}</div>
                                    </td>
                                    <td class="px-5 py-3"><div class="font-semibold text-ink">{{ $order->supplier->name }}</div><div class="text-xs text-muted">{{ $order->location->name }}</div></td>
                                    <td class="px-5 py-3 text-ink-2">
                                        @foreach ($order->lines as $line)
                                            <div>{{ $line->item->name }}: <span class="tabular-nums">{{ number_format($line->received_quantity, 0, ',', '.') }} / {{ $line->item->quantityLabel($line->quantity) }}</span></div>
                                        @endforeach
                                    </td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ rupiah($order->total()) }}</td>
                                    <td class="px-5 py-3">
                                        <x-ui.chip :tone="$order->status->color()" dot>{{ $order->status->label() }}</x-ui.chip>
                                        @if ($order->close_reason)<div class="mt-1 max-w-48 text-xs text-muted">{{ $order->close_reason }}</div>@endif
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.order.print', [$workspace, $order->id])" target="_blank" aria-label="Cetak pesanan {{ $order->po_number }}" />
                                        @if ($canProcure && $order->status->isOpen())
                                            <flux:button size="sm" variant="ghost" icon="lock-closed" wire:click="openClose({{ $order->id }})">Tutup</flux:button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $orders->links() }}</div>
            @endif
        </x-ui.card>
    @endif

    @if ($canPropose)
        {{-- Formulir usulan unit --}}
        <flux:modal name="proposal-form" class="w-full max-w-lg">
            <form wire:submit="saveProposal" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $proposalId ? 'Ubah usulan kebutuhan' : 'Usulan kebutuhan unit' }}</h2>
                    <p class="text-sm text-muted">Satu usulan per unit per barang per bulan. Usulan bulan yang sudah diajukan rencananya tidak bisa diubah lagi.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model="proposalUnit" label="Unit pemakai">
                        @foreach ($units as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input type="month" wire:model="proposalMonth" label="Untuk bulan" :min="$firstMonth" />
                </div>
                <flux:select wire:model.live="proposalItem" label="Barang">
                    <flux:select.option value="">– Pilih barang –</flux:select.option>
                    @foreach ($items as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->code }} · {{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model="proposalQuantity" type="number" min="1" label="Jumlah" />
                    <flux:select wire:model="proposalUnitType" label="Satuan">
                        <flux:select.option value="base">{{ $selectedItem?->base_unit ?? 'satuan dasar' }}</flux:select.option>
                        @if ($selectedItem?->conversionLabel())
                            <flux:select.option value="package">{{ $selectedItem->package_unit }} (isi {{ $selectedItem->package_size }})</flux:select.option>
                        @endif
                    </flux:select>
                </div>
                <flux:textarea wire:model="proposalNote" label="Alasan / catatan (opsional)" rows="2" placeholder="mis. Perkiraan kunjungan IGD naik (simulasi)" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan usulan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canProcure)
        {{-- Formulir susun rencana --}}
        <flux:modal name="plan-form" class="w-full max-w-md">
            <form wire:submit="preparePlan" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Susun rencana kebutuhan</h2>
                    <p class="text-sm text-muted">Sistem menghitung semua barang aktif: <strong>max(konsumsi bulan lalu, usulan unit) + stok minimum − saldo layak</strong> (bila negatif → 0). Jumlah usulan masih bisa diubah dengan alasan sebelum diajukan.</p>
                </div>
                <flux:input type="month" wire:model="planMonth" label="Untuk bulan" :min="$firstMonth" />
                <flux:textarea wire:model="planNotes" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="calculator">Hitung rencana</flux:button>
                </div>
            </form>
        </flux:modal>

        {{-- Tutup pesanan --}}
        <flux:modal name="close-order" class="w-full max-w-md">
            <form wire:submit="closeOrder" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Tutup pesanan {{ $closingOrder?->po_number }}</h2>
                    <p class="text-sm text-muted">Sisa pesanan yang belum diterima tidak akan dikirim pemasok. Setelah ditutup, barang dari pesanan ini tidak bisa diterima lagi.</p>
                </div>
                @if ($closingOrder)
                    <ul class="space-y-1 rounded-xl bg-surface p-3 text-sm">
                        @foreach ($closingOrder->lines as $line)
                            <li class="flex justify-between gap-3"><span>{{ $line->item->name }}</span><span class="tabular-nums text-muted">sisa {{ $line->item->quantityLabel($line->remaining()) }}</span></li>
                        @endforeach
                    </ul>
                @endif
                <flux:textarea wire:model="closeReason" label="Alasan" rows="3" placeholder="mis. Pemasok kehabisan stok (simulasi)" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Tutup pesanan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
