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
                    <p class="text-xs text-muted">Harga diambil dari tarif yang berlaku <strong>saat layanan diberikan</strong> (dibekukan), bukan tarif hari ini.</p>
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
                        <tbody class="divide-y divide-line">
                            @foreach ($bill->items as $item)
                                <tr wire:key="i-{{ $item->id }}">
                                    <td class="px-5 py-2.5 text-ink">{{ $item->description }}<div class="text-xs text-muted">{{ $item->visitService->performed_at?->translatedFormat('d M Y H:i') }}</div></td>
                                    <td class="px-5 py-2.5 text-right">{{ rtrim(rtrim(number_format((float) $item->qty, 2, ',', '.'), '0'), ',') }}</td>
                                    <td class="px-5 py-2.5 text-right">{{ rupiah($item->unit_price) }}</td>
                                    <td class="px-5 py-2.5 text-right font-semibold text-ink">{{ rupiah($item->amount) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="border-t-2 border-line bg-surface/60">
                                <td colspan="3" class="px-5 py-3 text-right font-bold text-ink">Total tagihan</td>
                                <td class="px-5 py-3 text-right text-base font-extrabold text-primary-800">{{ rupiah($bill->total_amount) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-ui.card>

            {{-- Pembayaran --}}
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="px-5 pt-5 pb-3">
                    <h2 class="text-lg font-extrabold text-primary-900">Pembayaran &amp; kuitansi</h2>
                    <p class="text-xs text-muted">Kesalahan catat dikoreksi dengan baris negatif atas persetujuan Pimpinan; pembayaran lama tidak dihapus.</p>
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
                    <div class="flex items-end justify-between border-t border-line pt-3"><dt class="font-bold text-ink">Sisa</dt><dd class="text-2xl font-extrabold text-primary-800">{{ rupiah($bill->balance()) }}</dd></div>
                </dl>
                <p class="mt-4 rounded-xl bg-primary-50 p-3 text-xs text-primary-700">
                    @if ($selfPay)
                        Pasien <strong>umum</strong> membayar sendiri: pilih Tunai atau Non-tunai.
                    @else
                        Pasien dengan penjamin <strong>{{ $bill->payer->name }}</strong>: biaya dicatat sebagai <strong>Dijamin penjamin</strong> (klaim tiruan). Selisih yang ditanggung pasien dibayar tunai/non-tunai.
                    @endif
                </p>
            </x-ui.card>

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
