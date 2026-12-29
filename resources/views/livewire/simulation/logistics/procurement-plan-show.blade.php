<div>
    <x-ui.page-header :title="($reorder ? 'Usulan Pemesanan Ulang ' : 'Rencana Kebutuhan ').$plan->plan_number" :back="route('sim.logistics.procurement', [$workspace, 'tab' => $reorder ? 'ulang' : 'rencana'])" back-label="Kembali ke Perencanaan & Pengadaan"
        :description="$reorder
            ? 'Barang yang mencapai titik pesan ulang · pemakaian 30 hari terakhir · dihitung '.$plan->calculated_at?->translatedFormat('d M Y H:i')
            : 'Untuk '.$plan->period->translatedFormat('F Y').' · konsumsi bulan lalu = '.$plan->consumption_month->translatedFormat('F Y').' · dihitung '.$plan->calculated_at?->translatedFormat('d M Y H:i')">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.logistics.plan.print', [$workspace, $plan->id])" target="_blank">{{ $reorder ? 'Cetak usulan pemesanan ulang' : 'Cetak usulan kebutuhan' }}</flux:button>
            @if ($canEdit)
                <flux:button variant="ghost" icon="arrow-path" wire:click="recalculate">Hitung ulang</flux:button>
                <flux:button icon="check" wire:click="save">Simpan</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="{{ $reorder ? 'Ajukan usulan '.$plan->plan_number.'? Setelah diajukan, usulan tidak bisa diubah.' : 'Ajukan rencana '.$plan->plan_number.'? Setelah diajukan, rencana dan usulan unit bulan ini tidak bisa diubah.' }}">Ajukan</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openReject">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openApprove">Setujui</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$plan->status->color()" dot>{{ $plan->status->label() }}</x-ui.chip>
        <span>{{ $nextStep }}</span>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            @if ($reorder)
                @include('livewire.simulation.logistics._reorder-formula')
            @else
                <h2 class="mb-2 text-base font-extrabold text-primary-900">Rumus kebutuhan</h2>
                <p class="text-sm text-ink-2"><strong>Kebutuhan = max(konsumsi bulan lalu, usulan unit) + stok minimum − saldo layak</strong>, bila hasilnya negatif menjadi 0.</p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-xs text-muted">
                    <li><strong>Saldo layak</strong>: stok di semua gudang dan unit, tanpa Area Karantina dan bets kedaluwarsa (dihitung saat rencana disusun atau dihitung ulang).</li>
                    <li><strong>Konsumsi bulan lalu</strong>: pemakaian di semua unit selama {{ $plan->consumption_month->translatedFormat('F Y') }}.</li>
                    <li><strong>Usulan unit</strong>: total usulan semua unit untuk {{ $plan->period->translatedFormat('F Y') }}.</li>
                </ul>
            @endif
        </x-ui.card>
        <x-ui.card>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between gap-3"><dt class="text-muted">Barang perlu dipesan</dt><dd class="font-semibold text-ink">{{ $plan->lines->where('proposed_quantity', '>', 0)->count() }} dari {{ $plan->lines->count() }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-muted">Perkiraan nilai</dt><dd class="font-semibold text-ink">{{ rupiah($plan->total()) }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="text-muted">Disusun</dt><dd class="text-right text-ink-2">{{ $plan->preparer?->name ?? '–' }}@if ($preparerRole)<br><span class="text-xs text-muted">{{ $preparerRole }}</span>@endif</dd></div>
                @if ($plan->decided_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">{{ $plan->status === \App\Enums\ProcurementPlanStatus::Rejected ? 'Ditolak' : 'Disetujui' }}</dt><dd class="text-right text-ink-2">{{ $plan->decider?->name ?? '–' }}<br><span class="text-xs text-muted">{{ $plan->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @if ($plan->decision_note)<div class="rounded-lg bg-surface p-2 text-xs text-ink-2">Catatan keputusan: {{ $plan->decision_note }}</div>@endif
                @endif
            </dl>
        </x-ui.card>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
            <h2 class="text-base font-extrabold text-primary-900">Rincian per barang</h2>
            <flux:switch wire:model.live="onlyNeeded" label="Hanya barang yang perlu dipesan" align="left" />
        </div>
        @if ($lines->isEmpty())
            <x-ui.empty-state title="Tidak ada barang yang perlu dipesan" :description="$reorder ? 'Stok layak dan jumlah dalam proses semua barang di usulan ini sudah di atas titik pesan ulang. Matikan saringan untuk melihat semua baris.' : 'Saldo layak semua barang sudah mencukupi perkiraan pemakaian dan stok minimum. Matikan saringan untuk melihat semua barang.'" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-4 py-2.5">Barang</th>
                            <th class="px-3 py-2.5 text-right">{{ $reorder ? 'Stok layak' : 'Saldo layak' }}</th>
                            @if ($reorder)
                                <th class="px-3 py-2.5 text-right">Dalam proses</th>
                                <th class="px-3 py-2.5 text-right">Pemakaian 30 hari</th>
                                <th class="px-3 py-2.5 text-right">Titik pesan ulang</th>
                                <th class="px-3 py-2.5 text-right">Stok maks.</th>
                            @else
                                <th class="px-3 py-2.5 text-right">Konsumsi</th>
                                <th class="px-3 py-2.5 text-right">Usulan unit</th>
                                <th class="px-3 py-2.5 text-right">Stok min.</th>
                            @endif
                            <th class="px-3 py-2.5 text-right">Hasil rumus</th>
                            <th class="px-3 py-2.5 text-right">Jumlah usulan</th>
                            <th class="px-3 py-2.5">Alasan bila diubah</th>
                            <th class="px-3 py-2.5 text-right">Harga satuan</th>
                            <th class="px-4 py-2.5 text-right">{{ $ordered !== [] || $plan->status === \App\Enums\ProcurementPlanStatus::Approved ? 'Sudah dipesan' : 'Nilai' }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($lines as $line)
                            @php($changed = $canEdit ? (int) ($edits[$line->id]['proposed_quantity'] ?? 0) !== $line->calculated_quantity : $line->proposed_quantity !== $line->calculated_quantity)
                            <tr wire:key="plan-line-{{ $line->id }}" @class(['align-top', 'bg-warning-bg/40' => $changed])>
                                <td class="min-w-44 px-4 py-3">
                                    <div class="font-semibold text-ink">{{ $line->item->name }}</div>
                                    <div class="text-xs text-muted"><span class="font-mono">{{ $line->item->code }}</span> · {{ $line->item->base_unit }} · {{ $line->item->warehouse?->name }}</div>
                                </td>
                                <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($line->stock_on_hand, 0, ',', '.') }}</td>
                                @if ($reorder)
                                    <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format((int) $line->in_process, 0, ',', '.') }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($line->consumption, 0, ',', '.') }}<div class="text-[11px] text-muted">tunggu {{ $line->lead_time_days }} hari</div></td>
                                    <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format((int) $line->reorder_point, 0, ',', '.') }}<div class="whitespace-nowrap text-[11px] text-muted">{{ $line->min_stock }} + ⌈{{ $line->consumption }} × {{ $line->lead_time_days }} ÷ 30⌉</div></td>
                                    <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format((int) $line->max_stock, 0, ',', '.') }}</td>
                                    <td class="px-3 py-3 text-right">
                                        <div class="tabular-nums font-semibold text-ink">{{ number_format($line->calculated_quantity, 0, ',', '.') }}</div>
                                        <div class="whitespace-nowrap text-[11px] text-muted">{{ $line->max_stock }} − ({{ $line->stock_on_hand }} + {{ (int) $line->in_process }})</div>
                                    </td>
                                @else
                                    <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($line->consumption, 0, ',', '.') }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($line->unit_proposal, 0, ',', '.') }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ number_format($line->min_stock, 0, ',', '.') }}</td>
                                    <td class="px-3 py-3 text-right">
                                        <div class="tabular-nums font-semibold text-ink">{{ number_format($line->calculated_quantity, 0, ',', '.') }}</div>
                                        <div class="whitespace-nowrap text-[11px] text-muted">max({{ $line->consumption }}, {{ $line->unit_proposal }}) + {{ $line->min_stock }} − {{ $line->stock_on_hand }}</div>
                                    </td>
                                @endif
                                @if ($canEdit)
                                    <td class="px-3 py-2 text-right"><div class="ml-auto w-20"><flux:input wire:model.live.debounce.500ms="edits.{{ $line->id }}.proposed_quantity" type="number" min="0" size="sm" aria-label="Jumlah usulan {{ $line->item->name }}" /></div></td>
                                    <td class="px-3 py-2"><div class="w-44"><flux:input wire:model="edits.{{ $line->id }}.adjust_reason" size="sm" :placeholder="$changed ? 'Wajib diisi' : '–'" aria-label="Alasan {{ $line->item->name }}" /></div></td>
                                    <td class="px-3 py-2 text-right"><div class="ml-auto w-24"><flux:input wire:model="edits.{{ $line->id }}.unit_price" type="number" min="0" step="0.01" size="sm" aria-label="Harga satuan {{ $line->item->name }}" /></div></td>
                                @else
                                    <td class="px-3 py-3 text-right tabular-nums font-semibold {{ $changed ? 'text-warning-text' : 'text-primary-800' }}">{{ number_format($line->proposed_quantity, 0, ',', '.') }}</td>
                                    <td class="px-3 py-3 text-xs text-ink-2">{{ $line->adjust_reason ?? '–' }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums text-ink-2">{{ rupiah($line->unit_price) }}</td>
                                @endif
                                <td class="px-4 py-3 text-right tabular-nums text-ink-2">
                                    @if ($plan->status === \App\Enums\ProcurementPlanStatus::Approved)
                                        {{ number_format($ordered[$line->sim_item_id] ?? 0, 0, ',', '.') }} / {{ number_format($line->proposed_quantity, 0, ',', '.') }}
                                    @else
                                        {{ rupiah($line->proposed_quantity * (float) $line->unit_price) }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($hiddenCount > 0)
                <p class="border-t border-line px-5 py-2.5 text-xs text-muted">{{ $hiddenCount }} barang lain tidak perlu dipesan (hasil rumus 0) dan disembunyikan.</p>
            @endif
        @endif
        @if ($canEdit)
            <div class="border-t border-line p-4"><flux:textarea wire:model="notes" label="Catatan rencana (opsional)" rows="2" /></div>
        @elseif ($plan->notes)
            <p class="border-t border-line px-5 py-3 text-sm text-ink-2">Catatan: {{ $plan->notes }}</p>
        @endif
    </x-ui.card>

    @if ($plan->status === \App\Enums\ProcurementPlanStatus::Approved)
        <div class="mt-8 grid gap-6 lg:grid-cols-2">
            <div>
                <h2 class="mb-3 text-lg font-extrabold text-primary-900">Usulan pesanan</h2>
                @forelse ($suggestions as $index => $group)
                    <x-ui.card class="mb-3" wire:key="suggestion-{{ $index }}">
                        <div class="mb-2 flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="font-semibold text-ink">{{ $group['supplier']?->name ?? 'Belum ada pemasok utama' }}</div>
                                <div class="text-xs text-muted">ke {{ $group['warehouse']->name }}</div>
                            </div>
                            @if ($canOrder)
                                <flux:button size="sm" variant="primary" icon="shopping-cart" wire:click="openOrder({{ $index }})">Buat pesanan</flux:button>
                            @endif
                        </div>
                        <ul class="space-y-1 text-sm text-ink-2">
                            @foreach ($group['lines'] as $line)
                                <li class="flex justify-between gap-3"><span>{{ $line['item']->name }}</span><span class="tabular-nums">{{ $line['item']->quantityLabel($line['quantity']) }}</span></li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                @empty
                    <x-ui.card><p class="text-sm text-muted">Semua jumlah rencana sudah dipesan.</p></x-ui.card>
                @endforelse
            </div>
            <div>
                <h2 class="mb-3 text-lg font-extrabold text-primary-900">Pesanan dari rencana ini</h2>
                @forelse ($orders as $order)
                    <x-ui.card class="mb-3" wire:key="plan-order-{{ $order->id }}">
                        <div class="mb-2 flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <div class="font-mono font-semibold text-primary-800">{{ $order->po_number }}</div>
                                <div class="text-xs text-muted">{{ $order->supplier->name }} · ke {{ $order->location->name }}</div>
                                @if ($order->expected_at)<div class="text-xs text-muted">Janji datang {{ $order->expected_at->translatedFormat('d M Y') }}</div>@endif
                            </div>
                            <div class="flex items-center gap-2">
                                <x-ui.chip :tone="$order->status->color()" dot>{{ $order->status->label() }}</x-ui.chip>
                                <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.order.print', [$workspace, $order->id])" target="_blank" aria-label="Cetak pesanan {{ $order->po_number }}" />
                            </div>
                        </div>
                        <ul class="space-y-1 text-sm text-ink-2">
                            @foreach ($order->lines as $line)
                                <li class="flex justify-between gap-3"><span>{{ $line->item->name }}</span><span class="tabular-nums">{{ $line->item->quantityLabel($line->quantity) }} × {{ rupiah($line->unit_price) }}</span></li>
                            @endforeach
                        </ul>
                        <div class="mt-2 border-t border-line pt-2 text-right text-sm font-semibold text-ink">{{ rupiah($order->total()) }}</div>
                    </x-ui.card>
                @empty
                    <x-ui.card><p class="text-sm text-muted">Belum ada pesanan.</p></x-ui.card>
                @endforelse
            </div>
        </div>
    @endif

    @if ($canDecide)
        <flux:modal name="approve-plan" class="w-full max-w-md">
            <form wire:submit="approve" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Setujui rencana {{ $plan->plan_number }}</h2>
                    <p class="text-sm text-muted">Setelah disetujui, Petugas Pengadaan membuat pesanan ke pemasok dari jumlah usulan ini.</p>
                </div>
                <flux:textarea wire:model="decisionNote" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Setujui</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="reject-plan" class="w-full max-w-md">
            <form wire:submit="reject" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Tolak rencana {{ $plan->plan_number }}</h2>
                <flux:textarea wire:model="decisionNote" label="Alasan penolakan" rows="3" placeholder="mis. Anggaran bulan ini belum tersedia" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Tolak rencana</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canOrder)
        <flux:modal name="order-form" class="w-full max-w-2xl">
            <form wire:submit="createOrder" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Buat pesanan ke pemasok</h2>
                    <p class="text-sm text-muted">Satu pesanan untuk satu pemasok dan satu gudang tujuan. Jumlah tidak boleh melebihi sisa rencana; isi 0 untuk barang yang tidak dipesan sekarang.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <flux:select wire:model.live="orderSupplier" label="Pemasok">
                            @foreach ($suppliers as $option)
                                <flux:select.option value="{{ $option->id }}">{{ $option->name }} (waktu tunggu {{ $option->lead_time_days }} hari)</flux:select.option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:input type="date" wire:model="orderExpectedAt" label="Janji datang" :min="today()->toDateString()" description="Bawaan: hari ini + waktu tunggu" />
                </div>
                <div class="space-y-2">
                    <div class="grid grid-cols-12 gap-2 text-xs font-semibold uppercase tracking-wide text-muted">
                        <div class="col-span-6">Barang</div>
                        <div class="col-span-3">Jumlah (satuan dasar)</div>
                        <div class="col-span-3">Harga satuan (Rp)</div>
                    </div>
                    @foreach ($orderLines as $itemId => $line)
                        @php($planLine = $plan->lines->firstWhere('sim_item_id', (int) $itemId))
                        <div wire:key="order-line-{{ $itemId }}" class="grid grid-cols-12 items-center gap-2">
                            <div class="col-span-6 text-sm">
                                <div class="font-semibold text-ink">{{ $planLine?->item->name }}</div>
                                <div class="text-xs text-muted">sisa rencana {{ number_format(($planLine?->proposed_quantity ?? 0) - ($ordered[(int) $itemId] ?? 0), 0, ',', '.') }} {{ $planLine?->item->base_unit }}</div>
                            </div>
                            <div class="col-span-3"><flux:input wire:model="orderLines.{{ $itemId }}.quantity" type="number" min="0" size="sm" aria-label="Jumlah {{ $planLine?->item->name }}" /></div>
                            <div class="col-span-3"><flux:input wire:model="orderLines.{{ $itemId }}.unit_price" type="number" min="0" step="0.01" size="sm" aria-label="Harga satuan {{ $planLine?->item->name }}" /></div>
                        </div>
                    @endforeach
                </div>
                <flux:textarea wire:model="orderNotes" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="shopping-cart">Buat pesanan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
