@php($visit = $bill->visit)
<div>
    <x-ui.page-header :title="'Tagihan '.$bill->bill_number" :back="route('sim.billing', $workspace)" back-label="Tagihan & Kasir"
        :description="$visit->patient->name.' · '.$visit->visit_number.' · '.$bill->payer->name">
        <x-slot:actions>
            <x-ui.chip :tone="$bill->status->color()" dot>{{ $bill->status->label() }}</x-ui.chip>
            @if ($can['manage'])
                <flux:button icon="arrow-path" wire:click="refreshItems" :disabled="$pending === 0">Perbarui rincian @if ($pending > 0)({{ $pending }})@endif</flux:button>
                <flux:button variant="primary" icon="lock-closed" wire:click="finalize"
                    wire:confirm="Finalisasi tagihan ini? Setelah final, rincian tidak bisa ditambah lagi.">Finalisasi tagihan</flux:button>
            @endif
            @if ($can['pay'])
                <flux:button variant="primary" icon="banknotes" wire:click="openPayment">Terima pembayaran</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            {{-- Identitas kunjungan --}}
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <x-sim.patient :patient="$visit->patient" />
                    <a href="{{ route('sim.visit', [$workspace, $visit->id]) }}" wire:navigate class="text-sm font-medium text-primary hover:text-primary-700">Lihat kunjungan →</a>
                </div>
                <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-4">
                    <div><dt class="text-xs text-muted">Unit</dt><dd class="font-semibold text-ink">{{ $visit->serviceUnit->name }}</dd></div>
                    <div><dt class="text-xs text-muted">Dokter (fiktif)</dt><dd class="font-semibold text-ink">{{ $visit->doctor?->name ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Selesai / pulang</dt><dd class="font-semibold text-ink">{{ $visit->finished_at?->translatedFormat('d M Y H:i') ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Penjamin</dt><dd class="font-semibold text-ink">{{ $bill->payer->name }}</dd></div>
                </dl>
            </x-ui.card>

            {{-- Rincian --}}
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="px-5 pt-5 pb-3">
                    <h2 class="text-lg font-extrabold text-primary-900">Rincian layanan</h2>
                    <p class="text-xs text-muted">Dikelompokkan per jenis layanan. Harga diambil dari tarif yang berlaku <strong>saat layanan diberikan</strong> (dibekukan), bukan tarif hari ini.</p>
                </div>
                @if ($pending > 0)
                    <div class="mx-5 mb-3 rounded-xl bg-warning-bg p-3 text-sm text-warning-text">
                        Ada {{ $pending }} layanan selesai yang belum masuk tagihan. Klik <strong>Perbarui rincian</strong> sebelum finalisasi.
                    </div>
                @endif
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Layanan</th><th class="px-5 py-2.5 text-right">Jumlah</th><th class="px-5 py-2.5 text-right">Harga satuan</th><th class="px-5 py-2.5 text-right">Subtotal</th></tr>
                        </thead>
                        @foreach ($groups as $g => $group)
                            <tbody wire:key="g-{{ $g }}" class="divide-y divide-line border-t border-line">
                                <tr class="bg-primary-50/60">
                                    <th colspan="3" scope="rowgroup" class="px-5 py-2 text-xs font-bold uppercase tracking-wide text-primary-700">{{ $group->label() }}</th>
                                    <td class="px-5 py-2 text-right text-xs font-bold text-primary-700">Subtotal {{ rupiah($group->subtotal()) }}</td>
                                </tr>
                                @foreach ($group->items as $item)
                                    <tr wire:key="i-{{ $item->id }}">
                                        <td class="px-5 py-2.5 text-ink">{{ $item->description }}<div class="text-xs text-muted">{{ $item->visitService->performed_at?->translatedFormat('d M Y H:i') }}</div></td>
                                        <td class="px-5 py-2.5 text-right">{{ rtrim(rtrim(number_format((float) $item->qty, 2, ',', '.'), '0'), ',') }}</td>
                                        <td class="px-5 py-2.5 text-right">{{ rupiah($item->unit_price) }}</td>
                                        <td class="px-5 py-2.5 text-right font-semibold text-ink">{{ rupiah($item->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                        <tfoot>
                            @if ($approvedAdjustments != 0)
                                <tr class="border-t-2 border-line">
                                    <td colspan="3" class="px-5 py-2 text-right text-ink-2">Jumlah rincian</td>
                                    <td class="px-5 py-2 text-right text-ink-2">{{ rupiah($itemsTotal) }}</td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="px-5 py-2 text-right text-ink-2">Koreksi rincian disetujui</td>
                                    <td @class(['px-5 py-2 text-right', 'text-danger-text' => $approvedAdjustments < 0, 'text-ink-2' => $approvedAdjustments > 0])>{{ $approvedAdjustments > 0 ? '+' : '' }}{{ rupiah($approvedAdjustments) }}</td>
                                </tr>
                            @endif
                            <tr class="border-t-2 border-line bg-surface/60">
                                <td colspan="3" class="px-5 py-3 text-right font-bold text-ink">Total tagihan</td>
                                <td class="px-5 py-3 text-right text-base font-extrabold text-primary-800">{{ rupiah($bill->total_amount) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-ui.card>

            {{-- Koreksi rincian tagihan (KTG-) --}}
            @if ($bill->status !== \App\Enums\BillStatus::Open || $bill->adjustments->isNotEmpty())
                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="flex flex-wrap items-start justify-between gap-3 px-5 pt-5 pb-3">
                        <div>
                            <h2 class="text-lg font-extrabold text-primary-900">Koreksi rincian tagihan</h2>
                            <p class="text-xs text-muted">Rincian final tidak diubah. Kesalahan dicatat sebagai baris koreksi + atau − dengan alasan, dan baru mengubah total setelah disetujui Pemberi Persetujuan.</p>
                        </div>
                        @if ($can['adjust'])
                            <flux:button size="sm" icon="pencil-square" wire:click="openAdjustment">Ajukan koreksi</flux:button>
                        @endif
                    </div>
                    @if ($bill->adjustments->isEmpty())
                        <p class="px-5 pb-5 text-sm text-muted">Belum ada koreksi rincian.</p>
                    @else
                        <ul class="divide-y divide-line border-t border-line">
                            @foreach ($bill->adjustments as $adjustment)
                                <li wire:key="adj-{{ $adjustment->id }}" class="flex flex-wrap items-start justify-between gap-3 px-5 py-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-mono text-xs font-semibold text-ink">{{ $adjustment->adjustment_number }}</span>
                                            <x-ui.chip :tone="$adjustment->status->color()" dot>{{ $adjustment->status->label() }}</x-ui.chip>
                                        </div>
                                        <div class="mt-1 text-sm text-ink">{{ $adjustment->description }}@if ($adjustment->item)<span class="text-xs text-muted"> · rincian: {{ $adjustment->item->description }}</span>@endif</div>
                                        <div class="text-xs text-muted">Alasan: {{ $adjustment->reason }}</div>
                                        <div class="text-xs text-muted">Diajukan {{ $adjustment->requester?->name ?? '–' }}, {{ $adjustment->created_at->translatedFormat('d M Y H:i') }}@if ($adjustment->decided_at) · {{ $adjustment->status->label() }} oleh {{ $adjustment->decider?->name ?? '–' }}, {{ $adjustment->decided_at->translatedFormat('d M Y H:i') }}@endif</div>
                                        @if ($adjustment->decision_note)<div class="text-xs text-ink-2">Catatan keputusan: {{ $adjustment->decision_note }}</div>@endif
                                    </div>
                                    <div class="text-right">
                                        <div @class(['font-semibold tabular-nums', 'text-danger-text' => (float) $adjustment->amount < 0, 'text-ink' => (float) $adjustment->amount >= 0])>{{ (float) $adjustment->amount > 0 ? '+' : '' }}{{ rupiah($adjustment->amount) }}</div>
                                        @if ($can['decide'] && $adjustment->status === \App\Enums\BillAdjustmentStatus::Requested)
                                            <div class="mt-2 flex justify-end gap-1">
                                                <flux:button size="sm" variant="ghost" icon="no-symbol" wire:click="openRejectAdjustment({{ $adjustment->id }})">Tolak</flux:button>
                                                <flux:button size="sm" variant="primary" icon="check-badge" wire:click="openApproveAdjustment({{ $adjustment->id }})">Setujui</flux:button>
                                            </div>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @endif

            {{-- Pembayaran --}}
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="px-5 pt-5 pb-3">
                    <h2 class="text-lg font-extrabold text-primary-900">Pembayaran &amp; kuitansi</h2>
                    <p class="text-xs text-muted">Kesalahan catat (mis. pembayaran ganda) dikoreksi dengan baris negatif atas persetujuan Pimpinan atau Pemberi Persetujuan; pembayaran lama tidak dihapus.</p>
                </div>
                @if ($bill->payments->isEmpty())
                    <p class="px-5 pb-5 text-sm text-muted">Belum ada pembayaran.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Kuitansi</th><th class="px-5 py-2.5 whitespace-nowrap">Cara bayar</th><th class="px-5 py-2.5 text-right">Jumlah</th><th class="px-5 py-2.5">Petugas</th><th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($bill->payments->sortBy('id') as $payment)
                                    @php($isCorrection = (float) $payment->amount < 0)
                                    <tr wire:key="p-{{ $payment->id }}" @class(['bg-danger-bg/40' => $isCorrection])>
                                        <td class="px-5 py-2.5">
                                            <div class="font-mono text-xs font-semibold text-ink">{{ $payment->receipt_number }}</div>
                                            <div class="text-xs text-muted">{{ $payment->paid_at->translatedFormat('d M Y H:i') }}</div>
                                            @if ($isCorrection)
                                                <div class="mt-1 text-xs text-danger-text">Koreksi atas {{ $bill->payments->firstWhere('id', $payment->corrects_payment_id)?->receipt_number }}: {{ $payment->correction_reason }}</div>
                                            @elseif ($payment->corrections->isNotEmpty())
                                                <div class="mt-1 text-xs text-danger-text">Sudah dikoreksi</div>
                                            @endif
                                        </td>
                                        <td class="px-5 py-2.5">{{ $payment->method->label() }}</td>
                                        <td @class(['px-5 py-2.5 text-right font-semibold whitespace-nowrap', 'text-danger-text' => $isCorrection, 'text-ink' => ! $isCorrection])>{{ rupiah($payment->amount) }}</td>
                                        <td class="px-5 py-2.5 text-xs whitespace-nowrap">{{ $payment->receiver?->name ?? '–' }}@if ($payment->approver)<div class="text-muted">Disetujui {{ $payment->approver->name }}</div>@endif</td>
                                        <td class="px-5 py-2.5">
                                            <div class="flex justify-end gap-1">
                                                <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.billing.receipt', [$workspace, $payment->id])" target="_blank">Kuitansi</flux:button>
                                                @if ($can['correct'] && ! $isCorrection && $payment->corrections->isEmpty())
                                                    <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="openCorrection({{ $payment->id }})">Koreksi</flux:button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>

        {{-- Ringkasan --}}
        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-lg font-extrabold text-primary-900">Ringkasan</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Total tagihan</dt><dd class="font-semibold text-ink">{{ rupiah($bill->total_amount) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Sudah dibayar</dt><dd class="font-semibold text-success-text">{{ rupiah($bill->paid_amount) }}</dd></div>
                    @if ($bill->isOverpaid())
                        <div class="flex items-end justify-between border-t border-line pt-3"><dt class="font-bold text-danger-text">Kelebihan bayar</dt><dd class="text-2xl font-extrabold text-danger-text">{{ rupiah(-$bill->balance()) }}</dd></div>
                    @else
                        <div class="flex items-end justify-between border-t border-line pt-3"><dt class="font-bold text-ink">Sisa</dt><dd class="text-2xl font-extrabold text-primary-800">{{ rupiah($bill->balance()) }}</dd></div>
                    @endif
                </dl>
                @if ($bill->isOverpaid())
                    <p class="mt-4 rounded-xl bg-danger-bg p-3 text-xs text-danger-text">Yang dibayar melebihi total tagihan. Periksa kuitansi (mis. tercatat dua kali), lalu koreksi pembayaran yang salah dengan persetujuan.</p>
                @endif
                <p class="mt-4 rounded-xl bg-primary-50 p-3 text-xs text-primary-700">
                    @if ($selfPay)
                        Pasien <strong>umum</strong> membayar sendiri: pilih Tunai atau Non-tunai.
                    @else
                        Pasien dengan penjamin <strong>{{ $bill->payer->name }}</strong>: biaya dicatat sebagai <strong>Dijamin penjamin</strong> (klaim tiruan). Selisih yang ditanggung pasien dibayar tunai/non-tunai.
                    @endif
                </p>
            </x-ui.card>

            @unless ($selfPay)
                <x-ui.card>
                    <h2 class="text-lg font-extrabold text-primary-900">Status klaim penjamin</h2>
                    @if ($claimItems->isEmpty())
                        <p class="mt-2 text-sm text-muted">Belum masuk berkas klaim. Bagian penjamin diklaim Bagian Keuangan di menu Klaim Penjamin setelah tagihan final dan pembayaran cara penjamin dicatat.</p>
                    @else
                        <ul class="mt-3 space-y-3">
                            @foreach ($claimItems as $claimItem)
                                <li class="text-sm">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($canOpenClaims)
                                            <a href="{{ route('sim.finance.claim', [$workspace, $claimItem->sim_claim_id]) }}" wire:navigate class="font-mono font-semibold text-primary hover:underline">{{ $claimItem->claim?->claim_number }}</a>
                                        @else
                                            <span class="font-mono font-semibold text-ink">{{ $claimItem->claim?->claim_number }}</span>
                                        @endif
                                        <x-ui.chip :tone="$claimItem->claim?->status->color() ?? 'gray'">{{ $claimItem->claim?->status->label() }}</x-ui.chip>
                                        @if ($claimItem->result)
                                            <x-ui.chip :tone="$claimItem->result->color()">{{ $claimItem->result->label() }}</x-ui.chip>
                                        @endif
                                    </div>
                                    <div class="mt-1 text-xs text-muted">
                                        Bagian penjamin {{ rupiah($claimItem->guarantor_amount) }}@if ($claimItem->result) · disetujui {{ rupiah($claimItem->approved_amount) }}@endif
                                        @if ($claimItem->claim?->receipt_number && $claimItem->result === \App\Enums\ClaimResult::Eligible) · dibayar ({{ $claimItem->claim->receipt_number }})@endif
                                        @if ($claimItem->follow_up) · {{ $claimItem->follow_up->label() }}@endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            @endunless

            <x-ui.card>
                <h2 class="text-lg font-extrabold text-primary-900">Alur tagihan</h2>
                @php($order = ['open' => 0, 'final' => 1, 'partially_paid' => 1, 'paid' => 2, 'cancelled' => -1])
                @php($current = $order[$bill->status->value])
                <ol class="mt-4 space-y-4">
                    @foreach ([['Terbuka', 'Rincian dari layanan selesai', $bill->created_at], ['Final', 'Dikunci kasir, siap dibayar', $bill->finalized_at], ['Lunas', 'Sisa tagihan Rp0', $bill->status === \App\Enums\BillStatus::Paid ? $bill->payments->max('paid_at') : null]] as $i => [$label, $hint, $at])
                        <li class="flex items-start gap-3">
                            <span @class(['grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-primary text-white' => $current >= $i, 'bg-zinc-100 text-muted' => $current < $i])>
                                @if ($current >= $i)<flux:icon.check variant="micro" />@else{{ $i + 1 }}@endif
                            </span>
                            <div>
                                <div class="text-sm font-bold text-ink">{{ $label }}</div>
                                <div class="text-xs text-muted">{{ $at ? \Illuminate\Support\Carbon::parse($at)->translatedFormat('d M Y H:i') : $hint }}</div>
                            </div>
                        </li>
                    @endforeach
                </ol>
                @if ($bill->status === \App\Enums\BillStatus::PartiallyPaid)
                    <p class="mt-3 text-xs text-warning-text">Dibayar sebagian. Sisa {{ rupiah($bill->balance()) }} masih bisa dibayar kemudian.</p>
                @endif
            </x-ui.card>
        </div>
    </div>

    {{-- Terima pembayaran --}}
    <flux:modal name="payment" class="w-full max-w-md">
        <form wire:submit="pay" class="space-y-4" x-data="{ received: '' }">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Terima pembayaran</h2>
                <p class="text-sm text-muted">Sisa tagihan {{ rupiah($bill->balance()) }}. Boleh dibayar sebagian.</p>
            </div>
            <flux:select wire:model.live="method" label="Cara bayar">
                @foreach ($methods as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model.live.debounce.300ms="amount" type="number" min="1" step="1" label="Jumlah dibayar (Rp)" />
            <div x-show="$wire.method === 'cash'" x-cloak class="space-y-2 rounded-xl bg-surface p-3">
                <flux:input x-model="received" type="number" min="0" step="1" label="Uang diterima dari pasien (Rp)" description="Opsional, untuk menghitung kembalian." />
                <p class="text-sm text-ink-2" x-show="!received || Number(received) >= (Number($wire.amount) || 0)">Kembalian:
                    <strong class="text-primary-800" x-text="'Rp' + new Intl.NumberFormat('id-ID').format(Math.max(0, (Number(received) || 0) - (Number($wire.amount) || 0)))"></strong>
                </p>
                <p class="text-sm font-semibold text-danger-text" x-show="received && Number(received) < (Number($wire.amount) || 0)" x-cloak>
                    Uang kurang <span x-text="'Rp' + new Intl.NumberFormat('id-ID').format((Number($wire.amount) || 0) - Number(received))"></span>. Periksa lagi uang dari pasien, atau ubah jumlah dibayar (bayar sebagian).
                </p>
            </div>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary">Simpan &amp; terbitkan kuitansi</flux:button>
            </div>
        </form>
    </flux:modal>

    @if ($can['adjust'])
        <flux:modal name="adjustment" class="w-full max-w-lg">
            <form wire:submit="requestAdjustment" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Ajukan koreksi rincian</h2>
                    <p class="text-sm text-muted">Total sekarang {{ rupiah($bill->total_amount) }}. Koreksi berlaku setelah disetujui Pemberi Persetujuan.</p>
                </div>
                <flux:select wire:model="adjustItem" label="Rincian yang dikoreksi (opsional)">
                    <flux:select.option value="">— koreksi umum / layanan terlewat —</flux:select.option>
                    @foreach ($bill->items as $item)
                        <flux:select.option value="{{ $item->id }}">{{ $item->description }} ({{ rupiah($item->amount) }})</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:radio.group wire:model="adjustDirection" label="Jenis koreksi" variant="segmented">
                    <flux:radio value="minus" label="Kurangi tagihan" />
                    <flux:radio value="plus" label="Tambah tagihan" />
                </flux:radio.group>
                <flux:input wire:model="adjustAmount" type="number" min="1" step="1" label="Nilai koreksi (Rp)" />
                <flux:input wire:model="adjustDescription" label="Uraian" placeholder="mis. Kamar rawat inap kelebihan 1 hari" />
                <flux:textarea wire:model="adjustReason" label="Alasan" rows="2" placeholder="mis. Tanggal pulang di catatan bangsal 2 hari, bukan 3" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Ajukan koreksi</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($can['decide'])
        <flux:modal name="approve-adjustment" class="w-full max-w-md">
            <form wire:submit="approveAdjustment" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Setujui koreksi {{ $deciding?->adjustment_number }}</h2>
                    @if ($deciding)
                        <p class="text-sm text-muted">{{ $deciding->description }}: {{ rupiah($deciding->amount) }}. Total tagihan menjadi {{ rupiah((float) $bill->total_amount + (float) $deciding->amount) }}.</p>
                    @endif
                </div>
                <flux:textarea wire:model="decisionNote" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Setujui</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="reject-adjustment" class="w-full max-w-md">
            <form wire:submit="rejectAdjustment" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Tolak koreksi {{ $deciding?->adjustment_number }}</h2>
                <flux:textarea wire:model="decisionNote" label="Alasan penolakan" rows="3" placeholder="mis. Tidak ada bukti dari unit pelayanan" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Tolak koreksi</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    {{-- Koreksi pembayaran --}}
    <flux:modal name="correction" class="w-full max-w-md">
        <form wire:submit="correct" class="space-y-4">
            <div>
                <h2 class="text-lg font-extrabold text-primary-900">Koreksi pembayaran</h2>
                <p class="text-sm text-muted">Sistem membuat baris koreksi bernilai negatif. Pembayaran lama tetap tercatat dan bisa ditelusuri.</p>
            </div>
            <flux:textarea wire:model="correctionReason" label="Alasan koreksi" rows="3" placeholder="mis. Salah input nominal, seharusnya Rp90.000" />
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="danger">Setujui koreksi</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
