<div>
    <x-ui.page-header :title="'Pesanan '.$order->po_number" :back="route('sim.logistics.receipts', $workspace)" back-label="Kembali ke Penerimaan"
        :description="$order->supplier->name.' · gudang tujuan '.$order->location->name.' · dipesan '.$order->ordered_at->translatedFormat('d M Y').($order->expected_at ? ' · janji datang '.$order->expected_at->translatedFormat('d M Y') : '').($order->is_history ? ' · dokumen riwayat sebelum saldo awal' : '')">
        <x-slot:actions>
            <x-ui.chip :tone="$order->status->color()" dot>{{ $order->status->label() }}</x-ui.chip>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($lastReceipt)
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-success/30 bg-success-bg p-4 text-sm text-success-text">
            <div class="flex items-center gap-2"><flux:icon.check-circle class="size-5" /> Bukti penerimaan <strong class="font-mono">{{ $lastReceipt->receipt_number }}</strong> terbit.</div>
            <flux:button size="sm" icon="printer" :href="route('sim.logistics.receipt.print', [$workspace, $lastReceipt->id])" target="_blank">Cetak bukti penerimaan</flux:button>
        </div>
    @endif

    <x-ui.card padding="p-0" class="mb-6 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-5 py-2.5">Barang</th>
                        <th class="px-5 py-2.5 text-right">Dipesan</th>
                        <th class="px-5 py-2.5 text-right">Sudah diterima (lolos)</th>
                        <th class="px-5 py-2.5 text-right">Sisa pesanan</th>
                        <th class="px-5 py-2.5 text-right">Harga satuan</th>
                        <th class="px-5 py-2.5 text-right">Nilai pesanan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($order->lines as $line)
                        <tr wire:key="po-line-{{ $line->id }}">
                            <td class="px-5 py-3">
                                <div class="font-semibold text-ink">{{ $line->item->name }}</div>
                                <div class="font-mono text-xs text-muted">{{ $line->item->code }}@if ($line->item->conversionLabel()) · {{ $line->item->conversionLabel() }}@endif</div>
                            </td>
                            <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ $line->item->quantityLabel($line->quantity) }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ number_format($line->received_quantity, 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums {{ $line->remaining() > 0 ? 'text-warning-text' : 'text-success-text' }}">{{ number_format($line->remaining(), 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-ink-2">{{ rupiah($line->unit_price) }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-ink">{{ rupiah($line->quantity * (float) $line->unit_price) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-line bg-surface text-sm font-semibold">
                    <tr>
                        <td colspan="5" class="px-5 py-2.5 text-right text-ink-2">Total nilai pesanan</td>
                        <td class="px-5 py-2.5 text-right text-ink">{{ rupiah($order->total()) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
        @if ($order->notes)
            <p class="border-t border-line px-5 py-3 text-xs text-muted">Catatan pesanan: {{ $order->notes }}</p>
        @endif
    </x-ui.card>

    @if ($canReceive)
        <h2 class="mb-3 text-lg font-extrabold text-primary-900">Terima barang</h2>
        <x-ui.card class="mb-8">
            <form wire:submit="scan" class="mb-5 flex flex-wrap items-end gap-3 border-b border-line pb-5">
                <div class="w-full max-w-sm"><flux:input wire:model="scanCode" label="Pindai label barang (opsional)" icon="qr-code" placeholder="Pindai atau ketik kode, lalu Enter" autocomplete="off" /></div>
                <flux:button type="submit" icon="magnifying-glass">Cocokkan</flux:button>
                @if ($scanResult)
                    <div @class(['flex min-h-10 flex-1 items-center gap-2 rounded-xl px-3 py-2 text-sm', 'bg-success-bg text-success-text' => $scanResult['tone'] === 'success', 'bg-warning-bg text-warning-text' => $scanResult['tone'] === 'warning', 'bg-danger-bg text-danger-text' => $scanResult['tone'] === 'danger']) role="status">
                        <flux:icon :icon="$scanResult['tone'] === 'success' ? 'check-circle' : 'exclamation-triangle'" class="size-5 shrink-0" />
                        <span>{{ $scanResult['text'] }}</span>
                    </div>
                @endif
            </form>
            <form wire:submit="receive" class="space-y-5">
                <div class="flex items-start gap-3 rounded-xl bg-primary-50 p-3 text-sm text-primary-700">
                    <flux:icon.clipboard-document-check class="mt-0.5 size-5 shrink-0" />
                    <p>Isi <strong>jumlah datang</strong> dan <strong>jumlah lolos</strong> pemeriksaan. Selisihnya tercatat sebagai <strong>ditolak</strong> dan wajib diberi keterangan kondisi. Barang berkedaluwarsa wajib nomor bets dan tanggal kedaluwarsa; bila datang dalam beberapa bets, klik <em>+ bets</em>. Kosongkan baris barang yang tidak datang.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[960px] text-left text-sm">
                        <thead class="text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="pb-2 pr-3">Barang</th>
                                <th class="w-32 pb-2 pr-3">Diisi dalam</th>
                                <th class="w-24 pb-2 pr-3">Datang</th>
                                <th class="w-24 pb-2 pr-3">Lolos</th>
                                <th class="w-20 pb-2 pr-3">Ditolak</th>
                                <th class="pb-2 pr-3">Kondisi / alasan ditolak</th>
                                <th class="w-36 pb-2 pr-3">No. bets</th>
                                <th class="w-40 pb-2 pr-3">Kedaluwarsa</th>
                                <th class="w-10 pb-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @php($seen = [])
                            @foreach ($entries as $index => $entry)
                                @php($line = $lines[$entry['line_id']])
                                @php($first = ! in_array($entry['line_id'], $seen, true))
                                @php($seen[] = $entry['line_id'])
                                <tr wire:key="entry-{{ $index }}-{{ $entry['line_id'] }}" @class(['align-top', 'bg-primary-50' => $highlightLineId === $entry['line_id']])>
                                    <td class="py-2 pr-3">
                                        @if ($first)
                                            <div class="font-semibold text-ink">{{ $line->item->name }}</div>
                                            <div class="text-xs text-muted">sisa {{ $line->item->quantityLabel($line->remaining()) }}</div>
                                            @if ($line->item->is_asset)
                                                <div class="mt-1"><x-ui.chip tone="sky">Barang aset</x-ui.chip></div>
                                            @else
                                                <button type="button" wire:click="addBatch({{ $line->id }})" class="mt-1 text-xs font-semibold text-primary hover:underline">+ bets</button>
                                            @endif
                                        @else
                                            <div class="pl-3 text-xs text-muted">↳ bets tambahan</div>
                                        @endif
                                    </td>
                                    <td class="py-2 pr-3">
                                        @if ($line->item->conversionLabel())
                                            <flux:select wire:model="entries.{{ $index }}.unit" size="sm" aria-label="Satuan isian {{ $line->item->name }}">
                                                <flux:select.option value="base">{{ $line->item->base_unit }}</flux:select.option>
                                                <flux:select.option value="package">{{ $line->item->package_unit }} (isi {{ $line->item->package_size }})</flux:select.option>
                                            </flux:select>
                                        @else
                                            <span class="inline-flex min-h-8 items-center text-ink-2">{{ $line->item->base_unit }}</span>
                                        @endif
                                    </td>
                                    <td class="py-2 pr-3"><flux:input wire:model="entries.{{ $index }}.delivered" type="number" min="0" size="sm" aria-label="Jumlah datang {{ $line->item->name }}" /></td>
                                    <td class="py-2 pr-3"><flux:input wire:model="entries.{{ $index }}.accepted" type="number" min="0" size="sm" aria-label="Jumlah lolos {{ $line->item->name }}" /></td>
                                    <td class="py-2 pr-3"><span class="inline-flex min-h-8 items-center font-semibold tabular-nums text-danger-text" x-text="Math.max(0, (Number($wire.entries[{{ $index }}]?.delivered) || 0) - (Number($wire.entries[{{ $index }}]?.accepted) || 0)) || ''"></span></td>
                                    <td class="py-2 pr-3"><flux:input wire:model="entries.{{ $index }}.condition_note" size="sm" placeholder="mis. sobek" aria-label="Kondisi {{ $line->item->name }}" /></td>
                                    @if ($line->item->is_asset)
                                        <td colspan="2" class="py-2 pr-3 text-xs text-sky"><span class="inline-flex min-h-8 items-center">Tanpa bets: setiap unit lolos menjadi satu aset AST- di {{ $order->location->name }}, lalu ditempatkan lewat menu Aset & Penyusutan</span></td>
                                    @elseif ($line->item->has_expiry)
                                        <td class="py-2 pr-3"><flux:input wire:model="entries.{{ $index }}.batch_number" size="sm" placeholder="mis. KSA-2712C" aria-label="Nomor bets {{ $line->item->name }}" /></td>
                                        <td class="py-2 pr-3"><flux:input wire:model="entries.{{ $index }}.expires_on" type="date" size="sm" aria-label="Kedaluwarsa {{ $line->item->name }}" /></td>
                                    @else
                                        <td colspan="2" class="py-2 pr-3 text-xs text-muted"><span class="inline-flex min-h-8 items-center">Tanpa kedaluwarsa: bets memakai no. penerimaan (FIFO)</span></td>
                                    @endif
                                    <td class="py-2">
                                        @unless ($first)
                                            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeEntry({{ $index }})" aria-label="Hapus bets tambahan" />
                                        @endunless
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="deliveryNote" label="No. surat jalan pemasok (fiktif)" placeholder="mis. SJ-0021" />
                    <div class="sm:col-span-2"><flux:input wire:model="notes" label="Catatan (opsional)" /></div>
                </div>
                <div class="flex justify-end gap-2">
                    <flux:button variant="ghost" wire:click="resetForm">Kosongkan</flux:button>
                    <flux:button type="submit" variant="primary" icon="inbox-arrow-down">Simpan penerimaan &amp; terbitkan bukti</flux:button>
                </div>
            </form>
        </x-ui.card>
    @elseif ($order->status->isOpen())
        <div class="mb-8 flex items-start gap-3 rounded-2xl border border-line bg-surface p-4 text-sm text-ink-2">
            <flux:icon.lock-closed class="mt-0.5 size-5 shrink-0 text-muted" />
            <p>Barang pesanan ini diterima oleh <strong>{{ $order->location->category?->role()->label() ?? 'petugas gudang' }}</strong>. Anda bisa melihat isi pesanan dan riwayat penerimaannya.</p>
        </div>
    @endif

    <h2 class="mb-3 text-lg font-extrabold text-primary-900">Riwayat penerimaan pesanan ini</h2>
    <x-ui.card padding="p-0" class="overflow-hidden">
        @if ($receipts->isEmpty())
            <x-ui.empty-state title="Belum ada barang yang diterima untuk pesanan ini" description="Sisa pesanan = jumlah dipesan − jumlah lolos yang sudah diterima." />
        @else
            <div class="divide-y divide-line">
                @foreach ($receipts as $receipt)
                    <div wire:key="history-{{ $receipt->id }}" class="p-5">
                        <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="font-mono font-semibold text-primary-800">{{ $receipt->receipt_number }}</span>
                                <span class="text-sm text-muted">· {{ $receipt->received_at->translatedFormat('d M Y H:i') }} · {{ $receipt->receiver?->name ?? '–' }}@if ($receipt->delivery_note) · surat jalan {{ $receipt->delivery_note }}@endif</span>
                            </div>
                            <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.receipt.print', [$workspace, $receipt->id])" target="_blank">Cetak bukti</flux:button>
                        </div>
                        <table class="w-full text-left text-xs">
                            <thead class="text-muted">
                                <tr><th class="py-1 pr-3">Barang</th><th class="py-1 pr-3">Bets</th><th class="py-1 pr-3">Kedaluwarsa</th><th class="py-1 pr-3 text-right">Datang</th><th class="py-1 pr-3 text-right">Lolos</th><th class="py-1 pr-3 text-right">Ditolak</th><th class="py-1">Kondisi</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($receipt->lines as $line)
                                    <tr>
                                        <td class="py-1 pr-3 text-ink">{{ $line->item->name }}</td>
                                        <td class="py-1 pr-3 font-mono">
                                            @if ($line->item->is_asset)
                                                @foreach ($line->assets as $asset)<a class="text-primary-700 hover:underline" href="{{ route('sim.logistics.asset', [$workspace, $asset->id]) }}" wire:navigate>{{ $asset->asset_number }}</a>@if (! $loop->last), @endif @endforeach
                                            @else
                                                {{ $line->batch_number ?? '–' }}
                                            @endif
                                        </td>
                                        <td class="py-1 pr-3">{{ $line->expires_on?->translatedFormat('d M Y') ?? '–' }}</td>
                                        <td class="py-1 pr-3 text-right tabular-nums">{{ number_format($line->delivered_quantity, 0, ',', '.') }}</td>
                                        <td class="py-1 pr-3 text-right font-semibold tabular-nums text-success-text">{{ number_format($line->accepted_quantity, 0, ',', '.') }}</td>
                                        <td class="py-1 pr-3 text-right tabular-nums {{ $line->rejected_quantity > 0 ? 'font-semibold text-danger-text' : 'text-muted' }}">{{ number_format($line->rejected_quantity, 0, ',', '.') }}</td>
                                        <td class="py-1 text-ink-2">{{ $line->condition_note ?? '–' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        @endif
    </x-ui.card>
</div>
