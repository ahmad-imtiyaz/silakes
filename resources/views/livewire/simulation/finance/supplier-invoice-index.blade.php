<div>
    <x-ui.page-header title="Belanja & Utang Pemasok" description="Tagihan pemasok dicocokkan dengan pesanan dan penerimaan barang dari logistik (harga, jumlah, pemasok). Tagihan yang cocok diajukan → disetujui Pemberi Persetujuan → dibayar dengan bukti kas keluar. Yang belum dibayar menjadi utang.">
        <x-slot:actions>
            @if (in_array($tab, ['register', 'utang'], true))
                <flux:button icon="printer" :href="route('sim.finance.invoices.print', [$workspace, 'tab' => $tab, 'status' => $status])" target="_blank">Cetak {{ $tab === 'utang' ? 'daftar utang' : 'register' }}</flux:button>
            @endif
            @if ($canManage)
                <flux:button variant="primary" icon="plus" wire:click="openManual">Catat tagihan lain</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
        <x-ui.stat label="Utang pemasok" :value="rupiah($totals['amount'])" icon="document-text" tone="warning" :hint="$totals['count'].' tagihan belum dibayar'" />
        <x-ui.stat label="Lewat jatuh tempo" :value="rupiah($totals['overdue_amount'])" icon="exclamation-triangle" :tone="$totals['overdue_count'] > 0 ? 'danger' : 'success'" :hint="$totals['overdue_count'].' tagihan'" />
        <x-ui.stat label="Menunggu persetujuan" :value="$waiting" icon="clock" hint="Tagihan yang diajukan" />
        <x-ui.stat label="Belanja dibayar {{ $year }}" :value="rupiah($paidThisYear)" icon="banknotes" tone="success" hint="Bukti kas keluar (BKK)" />
    </div>

    @if ($waiting > 0 && $canApprove)
        <div class="mb-5 flex items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-800">
            <flux:icon.bell-alert class="size-5 shrink-0" />
            <span>{{ $waiting }} tagihan menunggu persetujuan pembayaran Anda. Buka tab <strong>Register tagihan</strong>.</span>
        </div>
    @endif

    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (\App\Livewire\Simulation\Finance\SupplierInvoiceIndex::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                    {{ $label }}
                </button>
            @endforeach
        </div>
        @if ($tab === 'register')
            <div class="w-52">
                <flux:select wire:model.live="status" aria-label="Status tagihan">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach ($statuses as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
    </div>

    <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>

    @if ($tab === 'masuk')
        <div class="mb-4 rounded-2xl border border-warning/40 bg-warning-bg p-4 text-sm text-warning-text">
            <strong>Tagihan tiruan.</strong> Dokumen di bawah ini dianggap dikirim pemasok fiktif. Catat ke register, lalu periksa kecocokannya dengan pesanan dan penerimaan sebelum diajukan untuk dibayar.
        </div>
        @forelse ($incoming as $index => $doc)
            <x-ui.card class="mb-4" wire:key="incoming-{{ $index }}">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="grid size-11 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon.document-text class="size-6" /></div>
                        <div>
                            <div class="font-semibold text-ink">{{ $doc->supplier?->name ?? 'Pemasok tidak ditemukan' }}</div>
                            <div class="text-xs text-muted">No. tagihan <span class="font-mono">{{ $doc->number }}</span> · untuk pesanan <span class="font-mono">{{ $doc->orderNumber }}</span> · tanggal {{ $doc->date->translatedFormat('d M Y') }} · jatuh tempo {{ $doc->dueDate->translatedFormat('d M Y') }}</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($doc->recorded)
                            <x-ui.chip :tone="$doc->recorded->status->color()" dot>{{ $doc->recorded->invoice_number }} · {{ $doc->recorded->status->label() }}</x-ui.chip>
                            <flux:button size="sm" variant="outline" icon="arrow-right" :href="route('sim.finance.invoice', [$workspace, $doc->recorded->id])" wire:navigate>Buka</flux:button>
                        @else
                            <x-ui.chip tone="gray" dot>Belum dicatat</x-ui.chip>
                            @if ($canManage && $doc->order)
                                <flux:button size="sm" variant="primary" icon="pencil-square" wire:click="openIncoming({{ $index }})">Catat tagihan</flux:button>
                            @endif
                        @endif
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr class="border-b border-line"><th class="py-2 pr-3">Barang</th><th class="py-2 pr-3 text-right">Jumlah</th><th class="py-2 pr-3 text-right">Harga satuan</th><th class="py-2 text-right">Jumlah harga</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($doc->lines as $line)
                                <tr>
                                    <td class="py-2 pr-3 text-ink">{{ $line['item']?->name ?? 'Barang tidak dikenal' }}</td>
                                    <td class="whitespace-nowrap py-2 pr-3 text-right tabular-nums text-ink-2">{{ number_format($line['quantity'], 0, ',', '.') }} {{ $line['item']?->base_unit }}</td>
                                    <td class="py-2 pr-3 text-right tabular-nums text-ink-2">{{ rupiah($line['unit_price']) }}</td>
                                    <td class="py-2 text-right tabular-nums text-ink">{{ rupiah($line['amount']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot><tr class="border-t-2 border-line font-semibold"><td colspan="3" class="py-2 pr-3 text-right">Total tagihan</td><td class="py-2 text-right tabular-nums">{{ rupiah($doc->total()) }}</td></tr></tfoot>
                    </table>
                </div>
                @if ($doc->notes)<p class="mt-2 text-xs text-muted">{{ $doc->notes }}</p>@endif
            </x-ui.card>
        @empty
            <x-ui.card><x-ui.empty-state title="Tidak ada tagihan masuk" description="Paket data skenario ini tidak berisi tagihan tiruan. Tagihan lain bisa dicatat dengan tombol Catat tagihan lain." /></x-ui.card>
        @endforelse
    @elseif ($tab === 'register')
        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($register->isEmpty())
                <x-ui.empty-state title="Belum ada tagihan di register" description="Tagihan yang dicatat dari tab Tagihan masuk akan muncul di sini, lengkap dengan hasil pencocokan dan statusnya." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Register</th><th class="px-4 py-2.5">Pemasok / pesanan</th><th class="px-4 py-2.5">Tanggal</th><th class="whitespace-nowrap px-4 py-2.5">Jatuh tempo</th><th class="px-4 py-2.5 text-right">Total</th><th class="px-4 py-2.5">Pencocokan</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5"><span class="sr-only">Aksi</span></th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($register as $invoice)
                                <tr wire:key="invoice-{{ $invoice->id }}">
                                    <td class="px-5 py-3"><a href="{{ route('sim.finance.invoice', [$workspace, $invoice->id]) }}" wire:navigate class="whitespace-nowrap font-mono font-semibold text-primary-800 hover:underline">{{ $invoice->invoice_number }}</a><div class="whitespace-nowrap font-mono text-xs text-muted">{{ $invoice->supplier_invoice_number }}</div></td>
                                    <td class="min-w-48 px-4 py-3"><div class="text-ink">{{ $invoice->supplier->name }}</div><div class="font-mono text-xs text-muted">{{ $invoice->order->po_number }}</div></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $invoice->invoice_date->translatedFormat('d M Y') }}</td>
                                    <td @class(['whitespace-nowrap px-4 py-3', 'font-semibold text-danger-text' => $invoice->isOverdue(), 'text-ink-2' => ! $invoice->isOverdue()])>{{ $invoice->due_date->translatedFormat('d M Y') }}</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums text-ink">{{ rupiah($invoice->total_amount) }}</td>
                                    <td class="px-4 py-3"><x-ui.chip :tone="$matches[$invoice->id] ? 'success' : 'danger'">{{ $matches[$invoice->id] ? 'Cocok' : 'Tidak cocok' }}</x-ui.chip></td>
                                    <td class="whitespace-nowrap px-4 py-3"><x-ui.chip :tone="$invoice->status->color()" dot>{{ $invoice->status->label() }}</x-ui.chip></td>
                                    <td class="px-4 py-3 text-right"><flux:button size="sm" variant="ghost" icon="arrow-right" :href="route('sim.finance.invoice', [$workspace, $invoice->id])" wire:navigate aria-label="Buka {{ $invoice->invoice_number }}" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @elseif ($tab === 'utang')
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Utang pemasok</h2>
                <p class="text-xs text-muted">Tagihan yang sudah dicatat dan belum dibayar, tidak termasuk yang dikembalikan ke pemasok. Urut jatuh tempo terdekat.</p>
            </div>
            @if ($outstanding->isEmpty())
                <x-ui.empty-state title="Tidak ada utang pemasok" description="Semua tagihan yang dicatat sudah dibayar atau dikembalikan ke pemasok." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Register</th><th class="px-4 py-2.5">Pemasok</th><th class="px-4 py-2.5">Jatuh tempo</th><th class="px-4 py-2.5">Keterangan</th><th class="px-4 py-2.5 text-right">Jumlah</th><th class="px-4 py-2.5">Status</th><th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($outstanding as $invoice)
                                @php($days = (int) today()->diffInDays($invoice->due_date, false))
                                <tr wire:key="payable-{{ $invoice->id }}" @class(['bg-danger-bg/40' => $invoice->isOverdue()])>
                                    <td class="px-5 py-3"><div class="whitespace-nowrap font-mono font-semibold text-primary-800">{{ $invoice->invoice_number }}</div><div class="whitespace-nowrap font-mono text-xs text-muted">{{ $invoice->order->po_number }}</div></td>
                                    <td class="px-4 py-3 text-ink">{{ $invoice->supplier->name }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $invoice->due_date->translatedFormat('d M Y') }}</td>
                                    <td class="px-4 py-3">
                                        @if ($days < 0)
                                            <x-ui.chip tone="danger">Lewat {{ abs($days) }} hari</x-ui.chip>
                                        @elseif ($days === 0)
                                            <x-ui.chip tone="warning">Jatuh tempo hari ini</x-ui.chip>
                                        @else
                                            <span class="text-xs text-muted">{{ $days }} hari lagi</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums text-ink">{{ rupiah($invoice->total_amount) }}</td>
                                    <td class="px-4 py-3"><x-ui.chip :tone="$invoice->status->color()" dot>{{ $invoice->status->label() }}</x-ui.chip></td>
                                    <td class="px-5 py-3 text-right"><flux:button size="sm" variant="outline" icon="arrow-right" :href="route('sim.finance.invoice', [$workspace, $invoice->id])" wire:navigate>Buka</flux:button></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t-2 border-line bg-surface font-semibold">
                            <tr><td colspan="4" class="px-5 py-2.5 text-right">Jumlah utang</td><td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah($totals['amount']) }}</td><td colspan="2"></td></tr>
                        </tfoot>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @else
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Belanja yang sudah dibayar</h2>
                <p class="text-xs text-muted">Setiap pembayaran punya bukti kas keluar (BKK) dan menjadi realisasi anggaran pusat biaya gudang tujuan pesanan.</p>
            </div>
            @if ($payments->isEmpty())
                <x-ui.empty-state title="Belum ada pembayaran" description="Tagihan yang cocok dan disetujui dibayar dari halaman detail tagihan." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Bukti kas keluar</th><th class="px-4 py-2.5">Tanggal bayar</th><th class="px-4 py-2.5">Pemasok</th><th class="px-4 py-2.5">Tagihan / pesanan</th><th class="px-4 py-2.5">Cara bayar</th><th class="px-4 py-2.5 text-right">Jumlah</th><th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($payments as $payment)
                                <tr wire:key="payment-{{ $payment->id }}">
                                    <td class="whitespace-nowrap px-5 py-3 font-mono font-semibold text-primary-800">{{ $payment->payment_number }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $payment->paid_at->translatedFormat('d M Y H:i') }}</td>
                                    <td class="px-4 py-3 text-ink">{{ $payment->invoice->supplier->name }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-2">{{ $payment->invoice->invoice_number }} · {{ $payment->invoice->order->po_number }}</td>
                                    <td class="px-4 py-3 text-ink-2">{{ $payment->method->label() }}@if ($payment->reference)<div class="font-mono text-xs text-muted">{{ $payment->reference }}</div>@endif</td>
                                    <td class="px-4 py-3 text-right font-semibold tabular-nums text-ink">{{ rupiah($payment->amount) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.finance.payment.print', [$workspace, $payment->id])" target="_blank" aria-label="Cetak {{ $payment->payment_number }}" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @endif

    @if ($canManage)
        <flux:modal name="record-invoice" class="w-full max-w-3xl">
            <form wire:submit="recordInvoice" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Catat tagihan pemasok</h2>
                    <p class="text-sm text-muted">Salin isian sesuai dokumen tagihan pemasok, termasuk harganya. Pencocokan dengan pesanan dan penerimaan tampil setelah dicatat.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select wire:model.live="orderId" label="Untuk pesanan">
                        <flux:select.option value="">— pilih pesanan —</flux:select.option>
                        @foreach ($orders as $option)
                            <flux:select.option value="{{ $option->id }}">{{ $option->po_number }} · {{ $option->supplier->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:input wire:model="invoiceNumber" label="Nomor tagihan dari pemasok" />
                    <flux:input wire:model="invoiceDate" type="date" label="Tanggal tagihan" />
                    <flux:input wire:model="dueDate" type="date" label="Jatuh tempo" />
                </div>
                @if ($formOrder)
                    <p class="text-xs text-muted">Pemasok tagihan: <strong>{{ $formOrder->supplier->name }}</strong> (selalu sama dengan pemasok pesanan).</p>
                    <div class="space-y-2">
                        <div class="grid grid-cols-12 gap-2 text-xs font-semibold uppercase tracking-wide text-muted">
                            <div class="col-span-6">Barang (dipesan / diterima)</div>
                            <div class="col-span-3">Jumlah ditagih</div>
                            <div class="col-span-3">Harga satuan (Rp)</div>
                        </div>
                        @foreach ($formOrder->lines as $line)
                            <div wire:key="invoice-line-{{ $line->id }}" class="grid grid-cols-12 items-center gap-2">
                                <div class="col-span-6 text-sm">
                                    <div class="font-semibold text-ink">{{ $line->item->name }}</div>
                                    <div class="text-xs text-muted">dipesan {{ number_format($line->quantity, 0, ',', '.') }} · diterima {{ number_format($line->received_quantity, 0, ',', '.') }} {{ $line->item->base_unit }} · harga pesanan {{ rupiah($line->unit_price) }}</div>
                                </div>
                                <div class="col-span-3"><flux:input wire:model="invoiceLines.{{ $line->id }}.quantity" type="number" min="0" size="sm" aria-label="Jumlah ditagih {{ $line->item->name }}" /></div>
                                <div class="col-span-3"><flux:input wire:model="invoiceLines.{{ $line->id }}.unit_price" type="number" min="0" step="0.01" size="sm" aria-label="Harga satuan {{ $line->item->name }}" /></div>
                            </div>
                        @endforeach
                    </div>
                @endif
                <flux:textarea wire:model="invoiceNotes" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="document-plus">Catat ke register</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
