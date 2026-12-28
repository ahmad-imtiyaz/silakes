<div>
    <x-ui.page-header :title="'Tagihan Pemasok '.$invoice->invoice_number" :back="route('sim.finance.invoices', [$workspace, 'tab' => 'register'])" back-label="Kembali ke Belanja & Utang Pemasok"
        :description="$invoice->supplier->name.' · no. tagihan pemasok '.$invoice->supplier_invoice_number.' · pesanan '.$invoice->order->po_number">
        <x-slot:actions>
            @if ($invoice->payment)
                <flux:button icon="printer" :href="route('sim.finance.payment.print', [$workspace, $invoice->payment->id])" target="_blank">Cetak bukti kas keluar</flux:button>
            @endif
            @if ($canReturn)
                <flux:button variant="danger" icon="arrow-uturn-left" wire:click="openReturn">Kembalikan ke pemasok</flux:button>
            @endif
            @if ($canSubmit)
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan pembayaran tagihan {{ $invoice->invoice_number }} ke Pemberi Persetujuan?">Ajukan pembayaran</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openReject">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openApprove">Setujui pembayaran</flux:button>
            @endif
            @if ($canPay)
                <flux:button variant="primary" icon="banknotes" wire:click="openPay">Bayar</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$invoice->status->color()" dot>{{ $invoice->status->label() }}</x-ui.chip>
        <span>{{ $nextStep }}</span>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-muted">Pemasok</dt><dd class="font-semibold text-ink">{{ $invoice->supplier->name }}</dd></div>
                <div><dt class="text-xs text-muted">Pesanan / gudang</dt><dd class="font-semibold text-ink"><span class="font-mono">{{ $invoice->order->po_number }}</span> · {{ $invoice->order->location->name }}</dd></div>
                <div><dt class="text-xs text-muted">Dibebankan ke</dt><dd class="font-semibold text-ink">{{ $invoice->order->location->costCenter?->label() ?? 'Pusat biaya belum dipasang' }}</dd></div>
                <div><dt class="text-xs text-muted">Tanggal tagihan</dt><dd class="font-semibold text-ink">{{ $invoice->invoice_date->translatedFormat('d M Y') }}</dd></div>
                <div><dt class="text-xs text-muted">Jatuh tempo</dt><dd @class(['font-semibold', 'text-danger-text' => $invoice->isOverdue(), 'text-ink' => ! $invoice->isOverdue()])>{{ $invoice->due_date->translatedFormat('d M Y') }}@if ($invoice->isOverdue()) · lewat jatuh tempo @endif</dd></div>
                <div><dt class="text-xs text-muted">Total tagihan</dt><dd class="font-display text-xl font-extrabold text-primary-800">{{ rupiah($invoice->total_amount) }}</dd></div>
            </dl>
            @if ($invoice->notes)<p class="mt-3 text-sm text-ink-2">Catatan: {{ $invoice->notes }}</p>@endif
        </x-ui.card>
        <x-ui.card>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-muted">Dicatat</dt><dd class="text-right text-ink-2">{{ $invoice->recorder?->name ?? '–' }}@if ($recorderRole)<br><span class="text-xs text-muted">{{ $recorderRole }}</span>@endif</dd></div>
                @if ($invoice->submitted_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Diajukan</dt><dd class="text-ink-2">{{ $invoice->submitted_at->translatedFormat('d M Y H:i') }}</dd></div>
                @endif
                @if ($invoice->decided_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Diputuskan</dt><dd class="text-right text-ink-2">{{ $invoice->decider?->name ?? '–' }}<br><span class="text-xs text-muted">{{ $invoice->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @if ($invoice->decision_note)<div class="rounded-lg bg-surface p-2 text-xs text-ink-2">Catatan keputusan: {{ $invoice->decision_note }}</div>@endif
                @endif
                @if ($invoice->returned_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Dikembalikan</dt><dd class="text-ink-2">{{ $invoice->returned_at->translatedFormat('d M Y H:i') }}</dd></div>
                    <div class="rounded-lg bg-danger-bg p-2 text-xs text-danger-text">Alasan: {{ $invoice->return_reason }}</div>
                @endif
                @if ($invoice->payment)
                    <div class="rounded-lg bg-success-bg p-3 text-success-text">
                        <div class="font-mono font-semibold">{{ $invoice->payment->payment_number }}</div>
                        <div class="text-xs">{{ $invoice->payment->paid_at->translatedFormat('d M Y H:i') }} · {{ $invoice->payment->method->label() }}@if ($invoice->payment->reference) · {{ $invoice->payment->reference }}@endif</div>
                        <div class="text-xs">Dibayar oleh {{ $invoice->payment->payer?->name ?? '–' }}</div>
                    </div>
                @endif
            </dl>
        </x-ui.card>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
            <div>
                <h2 class="text-base font-extrabold text-primary-900">Pencocokan pesanan, penerimaan, dan tagihan</h2>
                <p class="text-xs text-muted">C-1 harga tagihan = harga pesanan · C-2 jumlah tagihan ≤ diterima − sudah ditagih di tagihan lain · C-3 pemasok tagihan = pemasok pesanan.</p>
            </div>
            <x-ui.chip :tone="$match->isMatched() ? 'success' : 'danger'" dot>{{ $match->isMatched() ? 'Cocok' : 'Tidak cocok' }}</x-ui.chip>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-5 py-2.5">Barang</th>
                        <th class="px-3 py-2.5 text-right">Dipesan</th>
                        <th class="px-3 py-2.5 text-right">Harga pesanan</th>
                        <th class="px-3 py-2.5 text-right">Diterima (lolos)</th>
                        <th class="px-3 py-2.5 text-right">Ditagih lain</th>
                        <th class="px-3 py-2.5 text-right">Ditagih</th>
                        <th class="px-3 py-2.5 text-right">Harga tagihan</th>
                        <th class="px-3 py-2.5 text-right">Jumlah harga</th>
                        <th class="px-3 py-2.5 text-center">C-1</th>
                        <th class="px-5 py-2.5 text-center">C-2</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($match->lines as $line)
                        <tr wire:key="match-{{ $line->orderLine->id }}" @class(['bg-danger-bg/40' => ! $line->isMatched()])>
                            <td class="min-w-44 px-5 py-3"><div class="font-medium text-ink">{{ $line->item?->name }}</div><div class="font-mono text-xs text-muted">{{ $line->item?->code }} · {{ $line->item?->base_unit }}</div></td>
                            <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($line->orderedQuantity, 0, ',', '.') }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ rupiah($line->orderPrice) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($line->receivedQuantity, 0, ',', '.') }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($line->invoicedElsewhere, 0, ',', '.') }}</td>
                            <td @class(['px-3 py-3 text-right tabular-nums font-semibold', 'text-danger-text' => ! $line->quantityOk, 'text-ink' => $line->quantityOk])>{{ number_format($line->quantity, 0, ',', '.') }}</td>
                            <td @class(['px-3 py-3 text-right tabular-nums font-semibold', 'text-danger-text' => ! $line->priceOk, 'text-ink' => $line->priceOk])>{{ rupiah($line->unitPrice) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums text-ink">{{ rupiah($line->amount) }}</td>
                            <td class="px-3 py-3 text-center">
                                @if ($line->priceOk)<flux:icon.check-circle class="mx-auto size-5 text-success" aria-label="Harga cocok" />@else<flux:icon.x-circle class="mx-auto size-5 text-danger" aria-label="Harga tidak cocok" />@endif
                            </td>
                            <td class="px-5 py-3 text-center">
                                @if ($line->quantityOk)<flux:icon.check-circle class="mx-auto size-5 text-success" aria-label="Jumlah cocok" />@else<flux:icon.x-circle class="mx-auto size-5 text-danger" aria-label="Jumlah tidak cocok" />@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t-2 border-line bg-surface">
                    <tr class="font-semibold"><td colspan="7" class="px-5 py-2.5 text-right">Total tagihan</td><td class="px-3 py-2.5 text-right tabular-nums">{{ rupiah($invoice->total_amount) }}</td><td colspan="2"></td></tr>
                    <tr><td colspan="10" class="px-5 py-2.5 text-sm">
                        @if ($match->supplierOk)
                            <span class="inline-flex items-center gap-1 text-success-text"><flux:icon.check-circle class="size-4" /> C-3 Pemasok tagihan sama dengan pemasok pesanan ({{ $invoice->supplier->name }}).</span>
                        @else
                            <span class="inline-flex items-center gap-1 text-danger-text"><flux:icon.x-circle class="size-4" /> C-3 Pemasok tagihan berbeda dengan pemasok pesanan.</span>
                        @endif
                    </td></tr>
                </tfoot>
            </table>
        </div>
        @if (! $match->isMatched() && $invoice->isPayable())
            <div class="border-t border-line bg-danger-bg/50 px-5 py-3 text-sm text-danger-text">
                <div class="mb-1 font-semibold">Yang tidak cocok:</div>
                <ul class="list-disc space-y-0.5 pl-5">
                    @foreach ($match->problems() as $problem)
                        <li>{{ $problem }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </x-ui.card>

    @if ($canReturn)
        <flux:modal name="return-invoice" class="w-full max-w-md">
            <form wire:submit="returnInvoice" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Kembalikan tagihan ke pemasok</h2>
                    <p class="text-sm text-muted">Tagihan {{ $invoice->invoice_number }} tidak dibayar dan tidak lagi dihitung sebagai utang. Tagihan perbaikan dari pemasok dicatat sebagai tagihan baru.</p>
                </div>
                <flux:textarea wire:model="reason" label="Alasan pengembalian" rows="3" placeholder="mis. Harga kasa tidak sesuai pesanan" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Kembalikan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canDecide)
        <flux:modal name="approve-invoice" class="w-full max-w-md">
            <form wire:submit="approve" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Setujui pembayaran {{ $invoice->invoice_number }}</h2>
                    <p class="text-sm text-muted">{{ rupiah($invoice->total_amount) }} kepada {{ $invoice->supplier->name }}. Hasil pencocokan: {{ $match->isMatched() ? 'cocok' : 'tidak cocok' }}.</p>
                </div>
                <flux:textarea wire:model="reason" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Setujui</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="reject-invoice" class="w-full max-w-md">
            <form wire:submit="reject" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Tolak pembayaran {{ $invoice->invoice_number }}</h2>
                <flux:textarea wire:model="reason" label="Alasan penolakan" rows="3" placeholder="mis. Lengkapi faktur asli dulu" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Tolak</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canPay)
        <flux:modal name="pay-invoice" class="w-full max-w-md">
            <form wire:submit="pay" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Bayar tagihan {{ $invoice->invoice_number }}</h2>
                    <p class="text-sm text-muted">Dibayar sekali lunas {{ rupiah($invoice->total_amount) }} dengan bukti kas keluar (BKK). Simulasi: tidak ada uang yang benar-benar ditransfer.</p>
                </div>
                <flux:select wire:model="method" label="Cara bayar">
                    @foreach ($methods as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="reference" label="Rujukan transfer fiktif (opsional)" placeholder="mis. TRF-SIM-0001" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="banknotes">Bayar & catat BKK</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
