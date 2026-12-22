<div>
    <x-ui.page-header title="Tagihan & Kasir" description="Layanan yang sudah selesai di kunjungan menjadi tagihan. Kasir memfinalisasi tagihan, menerima pembayaran, lalu menerbitkan kuitansi." />

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Siap ditagih" :value="$stats['ready']" icon="clipboard-document-list" hint="Kunjungan selesai, belum dibuat tagihan" />
        <x-ui.stat label="Tagihan belum lunas" :value="$stats['unpaid']" icon="document-text" tone="warning" />
        <x-ui.stat label="Sisa tagihan" :value="rupiah($stats['outstanding'])" icon="scale" tone="sky" />
        <x-ui.stat label="Penerimaan hari ini" :value="rupiah($stats['today'])" icon="banknotes" tone="success" />
    </div>

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:text-primary-700' => $tab !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        <div class="w-full sm:w-80">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama, No. RM, No. kunjungan/tagihan" aria-label="Cari tagihan" />
        </div>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($visits !== null)
            @if ($visits->isEmpty())
                <x-ui.empty-state title="Tidak ada kunjungan yang menunggu tagihan" description="Kunjungan muncul di sini setelah pelayanannya selesai atau pasien pulang dari rawat inap." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Pasien</th>
                                <th class="px-5 py-2.5">Kunjungan</th>
                                <th class="px-5 py-2.5">Penjamin</th>
                                <th class="px-5 py-2.5 text-right">Layanan</th>
                                <th class="px-5 py-2.5 text-right">Perkiraan total</th>
                                <th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($visits as $visit)
                                <tr wire:key="v-{{ $visit->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><x-sim.patient :patient="$visit->patient" /></td>
                                    <td class="px-5 py-3">
                                        <div class="font-mono text-xs font-semibold text-ink">{{ $visit->visit_number }}</div>
                                        <div class="text-xs text-muted">{{ $visit->serviceUnit->name }} · selesai {{ $visit->finished_at?->translatedFormat('d M Y H:i') }}</div>
                                    </td>
                                    <td class="px-5 py-3 text-sm">{{ $visit->payer->name }}</td>
                                    <td class="px-5 py-3 text-right">{{ $visit->billable_count }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-ink">{{ rupiah($visit->billable_total ?? 0) }}</td>
                                    <td class="px-5 py-3 text-right">
                                        @if ($canGenerate)
                                            <flux:button size="sm" variant="primary" icon="document-plus" wire:click="generate({{ $visit->id }})" :disabled="$visit->billable_count === 0">Buat tagihan</flux:button>
                                        @else
                                            <span class="text-xs text-muted">Menunggu kasir</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $visits->links() }}</div>
            @endif
        @else
            @if ($bills->isEmpty())
                <x-ui.empty-state title="Belum ada tagihan di daftar ini" description="Buat tagihan dari tab Siap ditagih, atau coba kata pencarian lain." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">No. tagihan</th>
                                <th class="px-5 py-2.5">Pasien</th>
                                <th class="px-5 py-2.5">Penjamin</th>
                                <th class="px-5 py-2.5 text-right">Total</th>
                                <th class="px-5 py-2.5 text-right">Sisa</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5"><span class="sr-only">Buka</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($bills as $bill)
                                <tr wire:key="b-{{ $bill->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3">
                                        <div class="font-mono text-xs font-semibold text-ink">{{ $bill->bill_number }}</div>
                                        <div class="text-xs text-muted">{{ $bill->visit->visit_number }}</div>
                                    </td>
                                    <td class="px-5 py-3"><x-sim.patient :patient="$bill->visit->patient" /></td>
                                    <td class="px-5 py-3 text-sm">{{ $bill->payer->name }}</td>
                                    <td class="px-5 py-3 text-right font-semibold text-ink">{{ rupiah($bill->total_amount) }}</td>
                                    <td class="px-5 py-3 text-right {{ $bill->balance() > 0 ? 'font-semibold text-warning-text' : 'text-muted' }}">{{ rupiah($bill->balance()) }}</td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$bill->status->color()" dot>{{ $bill->status->label() }}</x-ui.chip></td>
                                    <td class="px-5 py-3 text-right">
                                        <flux:button size="sm" variant="ghost" icon:trailing="chevron-right" :href="route('sim.billing.show', [$workspace, $bill->id])" wire:navigate>Buka</flux:button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $bills->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</div>
