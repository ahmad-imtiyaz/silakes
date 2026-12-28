<div>
    <x-ui.page-header title="Retur & Penarikan" description="Stok rusak, kedaluwarsa, atau ditarik pemasok ditahan ke Area Karantina sehingga tidak bisa dikirim atau dipakai. Tindak lanjutnya retur ke pemasok atau pemusnahan dengan persetujuan.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.logistics.holds.print', $workspace)" target="_blank">Cetak daftar stok tertahan</flux:button>
            @if ($manageable->isNotEmpty())
                <flux:button variant="primary" icon="hand-raised" wire:click="openHold">Tahan stok</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat class="h-full" label="Tertahan" :value="$counts['held']" icon="hand-raised" tone="warning" hint="di Area Karantina, menunggu tindak lanjut" />
        <x-ui.stat class="h-full" label="Pemusnahan diajukan" :value="$counts['disposal_requested']" icon="clock" tone="sky" hint="menunggu Pemberi Persetujuan" />
        <x-ui.stat class="h-full" label="Diretur ke pemasok" :value="$counts['returned']" icon="arrow-uturn-left" tone="success" hint="bukti retur RTR-" />
        <x-ui.stat class="h-full" label="Dimusnahkan" :value="$counts['disposed']" icon="fire" tone="danger" hint="bukti pemusnahan MUS-" />
    </div>

    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card>
            <div class="mb-3 flex items-center gap-2">
                <flux:icon.megaphone class="size-5 text-danger" />
                <h2 class="text-base font-extrabold text-primary-900">Pemberitahuan penarikan dari pemasok</h2>
                <x-ui.chip tone="gray">tiruan</x-ui.chip>
            </div>
            @forelse ($notices as $notice)
                <div class="mb-3 rounded-xl border border-danger/30 bg-danger-bg/50 p-4 text-sm last:mb-0">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <div class="font-mono text-xs font-semibold text-danger-text">{{ $notice['number'] }} · {{ $notice['date']->translatedFormat('d M Y') }}</div>
                            <div class="font-semibold text-ink">{{ $notice['item']?->name ?? 'Barang tidak dikenal' }} · bets <span class="font-mono">{{ $notice['batch'] }}</span></div>
                            <div class="text-xs text-muted">dari {{ $notice['supplier']?->name ?? '–' }}</div>
                        </div>
                    </div>
                    <p class="mt-2 text-ink-2">{{ $notice['reason'] }}</p>
                    <div class="mt-3">
                        @if ($notice['batches']->isEmpty())
                            <div class="flex items-center gap-2 text-sm font-semibold text-success-text"><flux:icon.check-circle class="size-4" /> Bets ini sudah tidak ada di gudang maupun unit.</div>
                        @else
                            <div class="mb-1 text-xs font-semibold uppercase tracking-wide text-muted">Masih ada di</div>
                            <ul class="space-y-1">
                                @foreach ($notice['batches'] as $batch)
                                    <li class="flex items-center justify-between gap-3">
                                        <span>{{ $batch->location->name }}: <strong class="tabular-nums">{{ $notice['item']->quantityLabel($batch->quantity) }}</strong></span>
                                        @if (\App\Simulation\Logistics\LogisticsAccess::canManageAt($batch->location))
                                            <flux:button size="xs" variant="danger" icon="hand-raised" wire:click="openHoldBatch({{ $batch->id }})">Tahan</flux:button>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-muted">Tidak ada pemberitahuan penarikan.</p>
            @endforelse
        </x-ui.card>

        <x-ui.card>
            <div class="mb-3 flex items-center gap-2">
                <flux:icon.exclamation-triangle class="size-5 text-warning-text" />
                <h2 class="text-base font-extrabold text-primary-900">Bets kedaluwarsa yang belum ditahan</h2>
            </div>
            <p class="mb-3 text-xs text-muted">Bets ini sudah otomatis dilewati saat barang dikirim atau dipakai (FEFO), tetapi masih tercatat di rak. Tahan ke Area Karantina lalu retur atau musnahkan.</p>
            @forelse ($expired as $batch)
                <div class="flex items-center justify-between gap-3 border-b border-line py-2 text-sm last:border-0">
                    <div class="min-w-0">
                        <div class="font-semibold text-ink">{{ $batch->item->name }} · <span class="font-mono">{{ $batch->batch_number }}</span></div>
                        <div class="text-xs text-muted">{{ $batch->location->name }} · kedaluwarsa {{ $batch->expires_on->translatedFormat('d M Y') }} · {{ $batch->item->quantityLabel($batch->quantity) }}</div>
                    </div>
                    @if (\App\Simulation\Logistics\LogisticsAccess::canManageAt($batch->location))
                        <flux:button size="xs" icon="hand-raised" wire:click="openHoldBatch({{ $batch->id }})">Tahan</flux:button>
                    @endif
                </div>
            @empty
                <div class="flex items-center gap-2 text-sm font-semibold text-success-text"><flux:icon.check-circle class="size-4" /> Tidak ada bets kedaluwarsa di gudang maupun unit.</div>
            @endforelse
        </x-ui.card>
    </div>

    <div class="mb-4 inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
        @foreach (\App\Livewire\Simulation\Logistics\HoldIndex::VIEWS as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $view === $key ? 'true' : 'false' }}" wire:click="$set('view', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $view === $key, 'text-ink-2 hover:bg-primary-50' => $view !== $key])>
                {{ $label }}
            </button>
        @endforeach
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($holds->isEmpty())
            <x-ui.empty-state title="Belum ada stok tertahan" description="Stok yang ditahan pindah ke Area Karantina dengan nomor TTH-. Dari sana stok diretur ke pemasok atau dimusnahkan." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">No. tahan</th>
                            <th class="px-5 py-2.5">Barang · bets</th>
                            <th class="px-5 py-2.5">Asal</th>
                            <th class="px-5 py-2.5 text-right">Jumlah</th>
                            <th class="px-5 py-2.5">Penyebab</th>
                            <th class="px-5 py-2.5">Status · tindak lanjut</th>
                            <th class="px-5 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($holds as $hold)
                            @php($canResolve = $hold->status === \App\Enums\StockHoldStatus::Held && \App\Simulation\Logistics\LogisticsAccess::canManageCategory($hold->item->category))
                            <tr wire:key="hold-{{ $hold->id }}" class="align-top">
                                <td class="whitespace-nowrap px-5 py-3"><div class="font-mono font-semibold text-primary-800">{{ $hold->hold_number }}</div><div class="text-xs text-muted">{{ $hold->held_at->translatedFormat('d M Y H:i') }}</div></td>
                                <td class="px-5 py-3">
                                    <div class="font-semibold text-ink">{{ $hold->item->name }}</div>
                                    <div class="text-xs text-muted"><span class="font-mono">{{ $hold->batch_number }}</span> · kedaluwarsa {{ $hold->expires_on?->translatedFormat('d M Y') ?? '–' }}</div>
                                </td>
                                <td class="px-5 py-3 text-ink-2">{{ $hold->source->name }}</td>
                                <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums font-semibold text-ink">{{ $hold->item->quantityLabel($hold->quantity) }}</td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$hold->reason === \App\Enums\StockHoldReason::Damaged ? 'warning' : 'danger'">{{ $hold->reason->label() }}</x-ui.chip><div class="mt-1 max-w-56 text-xs text-ink-2">{{ $hold->cause }}</div></td>
                                <td class="px-5 py-3">
                                    <x-ui.chip :tone="$hold->status->color()" dot>{{ $hold->status->label() }}</x-ui.chip>
                                    @if ($hold->follow_up_number)
                                        <div class="mt-1 text-xs text-ink"><span class="font-mono">{{ $hold->follow_up_number }}</span>@if ($hold->supplier) · {{ $hold->supplier->name }}@endif</div>
                                    @elseif ($hold->status === \App\Enums\StockHoldStatus::DisposalRequested)
                                        <div class="mt-1 max-w-56 text-xs text-ink-2">{{ $hold->disposal_request_note }}</div>
                                    @elseif ($hold->decision_note)
                                        <div class="mt-1 max-w-56 text-xs text-muted">Pemusnahan ditolak: {{ $hold->decision_note }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    @if ($canResolve)
                                        <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="openReturn({{ $hold->id }})">Retur</flux:button>
                                        <flux:button size="sm" variant="ghost" icon="fire" wire:click="openDisposal({{ $hold->id }})">Ajukan musnah</flux:button>
                                    @endif
                                    @if ($canApprove && $hold->status === \App\Enums\StockHoldStatus::DisposalRequested)
                                        <flux:button size="sm" variant="ghost" icon="no-symbol" wire:click="openRejectDisposal({{ $hold->id }})">Tolak</flux:button>
                                        <flux:button size="sm" variant="primary" icon="check-badge" wire:click="openApproveDisposal({{ $hold->id }})">Setujui</flux:button>
                                    @endif
                                    @if ($hold->follow_up_number)
                                        <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.hold.print', [$workspace, $hold->id])" target="_blank">Bukti</flux:button>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $holds->links() }}</div>
        @endif
    </x-ui.card>

    @if ($manageable->isNotEmpty())
        <flux:modal name="hold-form" class="w-full max-w-lg">
            <form wire:submit="hold" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Tahan stok ke Area Karantina</h2>
                    <p class="text-sm text-muted">Stok yang ditahan tidak bisa dikirim atau dipakai. Penyebab "Kedaluwarsa" hanya untuk bets yang sudah lewat tanggal kedaluwarsanya.</p>
                </div>
                <flux:select wire:model.live="holdLocation" label="Lokasi asal">
                    @foreach ($manageable as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model="holdBatch" label="Barang · bets">
                    <flux:select.option value="">– Pilih bets –</flux:select.option>
                    @foreach ($locationBatches as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->item->name }} · {{ $option->batch_number }} (saldo {{ number_format($option->quantity, 0, ',', '.') }} {{ $option->item->base_unit }}{{ $option->expires_on ? ', ked. '.$option->expires_on->translatedFormat('d M Y') : '' }})</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="grid grid-cols-2 gap-4">
                    <flux:input wire:model="holdQuantity" type="number" min="1" label="Jumlah (satuan dasar)" />
                    <flux:select wire:model="holdReason" label="Jenis">
                        @foreach ($reasons as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
                <flux:textarea wire:model="holdCause" label="Penyebab" rows="2" placeholder="mis. Kemasan sobek saat pemeriksaan rak" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger" icon="hand-raised">Tahan stok</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canResolveAny)
        <flux:modal name="return-form" class="w-full max-w-md">
            <form wire:submit="returnStock" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Retur ke pemasok</h2>
                    <p class="text-sm text-muted">{{ $active?->item->name }} bets {{ $active?->batch_number }} ({{ $active ? $active->item->quantityLabel($active->quantity) : '' }}) keluar dari Area Karantina dengan bukti retur.</p>
                </div>
                <flux:select wire:model="returnSupplier" label="Pemasok">
                    <flux:select.option value="">– Pilih pemasok –</flux:select.option>
                    @foreach ($suppliers as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:textarea wire:model="note" label="Catatan (opsional)" rows="2" placeholder="mis. Diambil kurir pemasok" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="arrow-uturn-left">Retur</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="disposal-form" class="w-full max-w-md">
            <form wire:submit="requestDisposal" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Ajukan pemusnahan</h2>
                    <p class="text-sm text-muted">{{ $active?->item->name }} bets {{ $active?->batch_number }}. Stok baru keluar dari karantina setelah Pemberi Persetujuan menyetujui.</p>
                </div>
                <flux:textarea wire:model="note" label="Alasan / cara pemusnahan" rows="3" placeholder="mis. Dimusnahkan oleh pihak ketiga berizin (simulasi)" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Ajukan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canApprove)
        <flux:modal name="approve-disposal" class="w-full max-w-md">
            <form wire:submit="approveDisposal" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Setujui pemusnahan</h2>
                    <p class="text-sm text-muted">{{ $active?->item->name }} bets {{ $active?->batch_number }} ({{ $active ? $active->item->quantityLabel($active->quantity) : '' }}) keluar dari Area Karantina dengan bukti pemusnahan.</p>
                    @if ($active?->disposal_request_note)<p class="mt-2 rounded-lg bg-surface p-2 text-sm text-ink-2">Pengajuan: {{ $active->disposal_request_note }}</p>@endif
                </div>
                <flux:textarea wire:model="note" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Setujui pemusnahan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="reject-disposal" class="w-full max-w-md">
            <form wire:submit="rejectDisposal" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Tolak pemusnahan</h2>
                <flux:textarea wire:model="note" label="Alasan penolakan" rows="3" placeholder="mis. Pemasok meminta bets ini diretur" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Tolak</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
