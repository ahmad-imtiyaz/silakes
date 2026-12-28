<div>
    <x-ui.page-header :title="'Permintaan '.$transfer->transfer_number" :back="route('sim.logistics.distribution', $workspace)" back-label="Kembali ke Permintaan & Distribusi"
        :description="$transfer->destination->name.' meminta ke '.$transfer->source->name.' · diajukan '.$transfer->requested_at->translatedFormat('d M Y H:i')">
        <x-slot:actions>
            @if ($printable)
                <flux:button icon="printer" :href="route('sim.logistics.transfer.print', [$workspace, $transfer->id])" target="_blank">Cetak bukti serah terima</flux:button>
            @endif
            @if ($canCancel)
                <flux:button variant="ghost" icon="x-circle" wire:click="openCancel">Batalkan</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openReject">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openApprove">Setujui</flux:button>
            @endif
            @if ($canShip)
                <flux:button variant="primary" icon="truck" wire:click="openShip">Kirim barang</flux:button>
            @endif
            @if ($canReceive)
                <flux:button variant="primary" icon="inbox-arrow-down" wire:click="openReceive">Terima kiriman</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$transfer->status->color()" dot>{{ $transfer->status->label() }}</x-ui.chip>
        <span>{{ $nextStep }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Barang</th>
                                <th class="px-5 py-2.5 text-right">Diminta</th>
                                <th class="px-5 py-2.5 text-right">Disetujui</th>
                                <th class="px-5 py-2.5 text-right">Dikirim</th>
                                @if ($available !== [])
                                    <th class="px-5 py-2.5 text-right">Stok layak di gudang</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($transfer->lines as $line)
                                <tr wire:key="line-{{ $line->id }}">
                                    <td class="px-5 py-3">
                                        <div class="font-semibold text-ink">{{ $line->item->name }}</div>
                                        <div class="font-mono text-xs text-muted">{{ $line->item->code }}</div>
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap tabular-nums text-ink-2">{{ $line->item->quantityLabel($line->requested_quantity) }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums {{ $line->approved_quantity !== null && $line->approved_quantity < $line->requested_quantity ? 'font-semibold text-warning-text' : 'text-ink-2' }}">{{ $line->approved_quantity === null ? '–' : number_format($line->approved_quantity, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums text-ink">{{ $line->shipped_quantity > 0 ? number_format($line->shipped_quantity, 0, ',', '.') : '–' }}</td>
                                    @if ($available !== [])
                                        @php($stock = $available[$line->id] ?? 0)
                                        <td class="px-5 py-3 text-right tabular-nums {{ $stock < ($line->approved_quantity ?? $line->requested_quantity) ? 'font-semibold text-danger-text' : 'text-ink-2' }}">{{ number_format($stock, 0, ',', '.') }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>

            <div>
                <h2 class="mb-3 text-lg font-extrabold text-primary-900">Bets yang dikirim</h2>
                <x-ui.card padding="p-0" class="overflow-hidden">
                    @if ($shipments->isEmpty())
                        <x-ui.empty-state title="Barang belum dikirim" description="Saat gudang mengirim, sistem memilih bets otomatis: kedaluwarsa terdekat dulu (FEFO), lalu yang masuk lebih awal (FIFO)." />
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                    <tr>
                                        <th class="px-5 py-2.5">Barang</th>
                                        <th class="px-5 py-2.5">No. bets</th>
                                        <th class="px-5 py-2.5">Kedaluwarsa</th>
                                        <th class="px-5 py-2.5 text-right">Jumlah</th>
                                        <th class="px-5 py-2.5 text-right">Harga satuan</th>
                                        <th class="px-5 py-2.5 text-right">Nilai</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($shipments as $move)
                                        <tr wire:key="ship-{{ $move->id }}">
                                            <td class="px-5 py-3 text-ink">{{ $move->item->name }}</td>
                                            <td class="whitespace-nowrap px-5 py-3 font-mono text-ink">{{ $move->batch->batch_number }}</td>
                                            <td class="px-5 py-3 text-ink-2">{{ $move->batch->expires_on?->translatedFormat('d M Y') ?? 'tanpa kedaluwarsa' }}</td>
                                            <td class="px-5 py-3 text-right tabular-nums font-semibold text-ink">{{ number_format(-$move->quantity, 0, ',', '.') }}</td>
                                            <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ rupiah($move->unit_cost) }}</td>
                                            <td class="px-5 py-3 text-right tabular-nums text-ink">{{ rupiah(-$move->quantity * (float) $move->unit_cost) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-ui.card>
            </div>
        </div>

        <x-ui.card>
            <h2 class="mb-4 text-base font-extrabold text-primary-900">Riwayat langkah</h2>
            <ol class="space-y-4 text-sm">
                <li class="flex gap-3">
                    <flux:icon.pencil-square class="mt-0.5 size-5 shrink-0 text-primary" />
                    <div>
                        <div class="font-semibold text-ink">Diajukan</div>
                        <div class="text-xs text-muted">{{ $transfer->requested_at->translatedFormat('d M Y H:i') }} · {{ $transfer->requester?->name ?? 'Paket data' }}@if ($requesterRole) ({{ $requesterRole }})@endif</div>
                        @if ($transfer->notes)<div class="mt-1 text-xs text-ink-2">“{{ $transfer->notes }}”</div>@endif
                    </div>
                </li>
                @if ($transfer->decided_at)
                    <li class="flex gap-3">
                        @if ($transfer->status === \App\Enums\StockTransferStatus::Rejected)
                            <flux:icon.no-symbol class="mt-0.5 size-5 shrink-0 text-danger" />
                        @else
                            <flux:icon.check-badge class="mt-0.5 size-5 shrink-0 text-success" />
                        @endif
                        <div>
                            <div class="font-semibold text-ink">{{ $transfer->status === \App\Enums\StockTransferStatus::Rejected ? 'Ditolak' : 'Disetujui' }}</div>
                            <div class="text-xs text-muted">{{ $transfer->decided_at->translatedFormat('d M Y H:i') }} · {{ $transfer->decider?->name ?? 'Paket data' }}</div>
                            @if ($transfer->decision_note)<div class="mt-1 text-xs text-ink-2">Alasan: {{ $transfer->decision_note }}</div>@endif
                        </div>
                    </li>
                @endif
                @if ($transfer->shipped_at)
                    <li class="flex gap-3">
                        <flux:icon.truck class="mt-0.5 size-5 shrink-0 text-sky" />
                        <div>
                            <div class="font-semibold text-ink">Dikirim dari {{ $transfer->source->name }}</div>
                            <div class="text-xs text-muted">{{ $transfer->shipped_at->translatedFormat('d M Y H:i') }} · {{ $transfer->shipper?->name ?? 'Paket data' }}</div>
                            @if ($transfer->ship_note)<div class="mt-1 text-xs text-ink-2">Catatan: {{ $transfer->ship_note }}</div>@endif
                        </div>
                    </li>
                @endif
                @if ($transfer->received_at)
                    <li class="flex gap-3">
                        <flux:icon.inbox-arrow-down class="mt-0.5 size-5 shrink-0 text-success" />
                        <div>
                            <div class="font-semibold text-ink">Diterima di {{ $transfer->destination->name }}</div>
                            <div class="text-xs text-muted">{{ $transfer->received_at->translatedFormat('d M Y H:i') }} · {{ $transfer->receiver?->name ?? 'Paket data' }}</div>
                            @if ($transfer->receive_note)<div class="mt-1 text-xs text-ink-2">Catatan: {{ $transfer->receive_note }}</div>@endif
                        </div>
                    </li>
                @endif
                @if ($transfer->cancelled_at)
                    <li class="flex gap-3">
                        <flux:icon.x-circle class="mt-0.5 size-5 shrink-0 text-muted" />
                        <div>
                            <div class="font-semibold text-ink">Dibatalkan</div>
                            <div class="text-xs text-muted">{{ $transfer->cancelled_at->translatedFormat('d M Y H:i') }}</div>
                            <div class="mt-1 text-xs text-ink-2">Alasan: {{ $transfer->cancel_reason }}</div>
                        </div>
                    </li>
                @endif
            </ol>
        </x-ui.card>
    </div>

    @if ($canDecide)
        {{-- Setujui --}}
        <flux:modal name="approve" class="w-full max-w-lg">
            <form wire:submit="approve" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Setujui permintaan</h2>
                    <p class="text-sm text-muted">Jumlah disetujui boleh lebih kecil dari permintaan; bila begitu, tulis alasannya.</p>
                </div>
                @foreach ($transfer->lines as $line)
                    <div wire:key="approve-{{ $line->id }}" class="grid grid-cols-5 items-center gap-3">
                        <div class="col-span-3 text-sm">
                            <div class="font-semibold text-ink">{{ $line->item->name }}</div>
                            <div class="text-xs text-muted">diminta {{ $line->item->quantityLabel($line->requested_quantity) }} · stok layak gudang {{ number_format($available[$line->id] ?? 0, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-span-2"><flux:input wire:model="quantities.{{ $line->id }}" type="number" min="0" :max="$line->requested_quantity" aria-label="Jumlah disetujui {{ $line->item->name }}" /></div>
                    </div>
                @endforeach
                <flux:textarea wire:model="note" label="Alasan (wajib bila dikurangi)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Setujui</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canDecide)
        {{-- Tolak --}}
        <flux:modal name="reject" class="w-full max-w-md">
            <form wire:submit="reject" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Tolak permintaan</h2>
                <flux:textarea wire:model="note" label="Alasan penolakan" rows="3" placeholder="mis. Stok unit masih cukup untuk sepekan" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Tolak permintaan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canShip)
        {{-- Kirim --}}
        <flux:modal name="ship" class="w-full max-w-lg">
            <form wire:submit="ship" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Kirim barang ke {{ $transfer->destination->name }}</h2>
                    <p class="text-sm text-muted">Bets dipilih otomatis (FEFO, lalu FIFO). Saldo gudang langsung berkurang; saldo unit bertambah setelah unit menerima.</p>
                </div>
                @foreach ($transfer->lines as $line)
                    <div wire:key="ship-form-{{ $line->id }}" class="grid grid-cols-5 items-center gap-3">
                        <div class="col-span-3 text-sm">
                            <div class="font-semibold text-ink">{{ $line->item->name }}</div>
                            <div class="text-xs text-muted">disetujui {{ $line->item->quantityLabel((int) $line->approved_quantity) }} · stok layak {{ number_format($available[$line->id] ?? 0, 0, ',', '.') }}</div>
                        </div>
                        <div class="col-span-2"><flux:input wire:model="quantities.{{ $line->id }}" type="number" min="0" :max="(int) $line->approved_quantity" aria-label="Jumlah dikirim {{ $line->item->name }}" /></div>
                    </div>
                @endforeach
                <flux:textarea wire:model="note" label="Catatan (wajib bila dikirim kurang dari yang disetujui)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="truck">Kirim</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canReceive)
        {{-- Terima --}}
        <flux:modal name="receive" class="w-full max-w-md">
            <form wire:submit="receive" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Terima kiriman</h2>
                    <p class="text-sm text-muted">Periksa barang sesuai daftar bets yang dikirim. Kiriman diterima utuh dan saldo {{ $transfer->destination->name }} bertambah.</p>
                </div>
                <flux:textarea wire:model="note" label="Catatan serah terima (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Terima kiriman</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canCancel)
        {{-- Batalkan --}}
        <flux:modal name="cancel" class="w-full max-w-md">
            <form wire:submit="cancel" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Batalkan permintaan</h2>
                <flux:textarea wire:model="note" label="Alasan pembatalan" rows="3" placeholder="mis. Salah memilih barang" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Kembali</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Batalkan permintaan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
