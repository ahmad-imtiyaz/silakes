<div>
    <x-ui.page-header title="Rekonsiliasi & Laporan" description="Cocokkan kasir, tagihan, dan pembayaran; periksa transaksi ganda atau kosong; lalu cetak atau ekspor laporan keuangan simulasi. Angka di layar, cetak, dan ekspor dihitung dari sumber yang sama.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.finance.reports.print', [$workspace, $tab, 'mulai' => $from->toDateString(), 'sampai' => $to->toDateString()])" target="_blank">Cetak</flux:button>
            <flux:button icon="arrow-down-tray" :href="route('sim.finance.reports.export', [$workspace, $tab, 'xlsx', 'mulai' => $from->toDateString(), 'sampai' => $to->toDateString()])">Ekspor .xlsx</flux:button>
            <flux:button variant="ghost" icon="arrow-down-tray" :href="route('sim.finance.reports.export', [$workspace, $tab, 'csv', 'mulai' => $from->toDateString(), 'sampai' => $to->toDateString()])">.csv</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-5 flex flex-wrap items-end gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        <div class="flex flex-wrap items-end gap-2">
            <div class="w-40"><flux:input type="date" wire:model.live.debounce.600ms="start" label="Dari tanggal" size="sm" /></div>
            <div class="w-40"><flux:input type="date" wire:model.live.debounce.600ms="end" label="Sampai tanggal" size="sm" :max="now()->toDateString()" /></div>
            <flux:button size="sm" variant="ghost" wire:click="thisMonth">Bulan ini</flux:button>
            <flux:button size="sm" variant="ghost" wire:click="lastMonth">Bulan lalu</flux:button>
        </div>
    </div>

    @if ($periodError)
        <div class="mb-5 rounded-2xl border border-warning bg-warning-bg p-3 text-sm text-warning-text">{{ $periodError }}</div>
    @endif

    <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>

    @if ($result !== null)
        @php($counts = $result->counts())
        @php($findingCount = count($result->findings))
        <div class="mb-6 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            <x-ui.stat label="Total tagihan diperiksa" :value="rupiah($result->summary['billed'])" icon="document-text" :hint="$result->summary['bills'].' tagihan, kunjungan selesai '.$from->translatedFormat('d M').'–'.$to->translatedFormat('d M Y')" />
            <x-ui.stat label="Sudah dibayar" :value="rupiah($result->summary['paid'])" icon="banknotes" tone="success" />
            <x-ui.stat label="Sisa tagihan" :value="rupiah($result->summary['outstanding'])" icon="scale" tone="sky" :hint="$result->summary['overpaid'] > 0 ? 'Kelebihan bayar '.rupiah($result->summary['overpaid']) : null" />
            <x-ui.stat label="Temuan" :value="$findingCount" icon="exclamation-triangle" :tone="$findingCount > 0 ? 'danger' : 'success'" :hint="$findingCount > 0 ? 'Perlu ditindaklanjuti' : 'Kasir, tagihan, dan pembayaran cocok'" />
        </div>

        <x-ui.card class="mb-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-primary-900">Pemeriksaan</h2>
                    <p class="text-xs text-muted">Tagihan kunjungan yang selesai dalam periode; kas kasir = kuitansi bertanggal dalam periode.</p>
                </div>
                @if ($canFinalize)
                    <flux:button variant="primary" icon="lock-closed" wire:click="openFinalize">Finalisasi berita rekonsiliasi</flux:button>
                @endif
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($titles as $code => $title)
                    <div @class(['flex items-center justify-between gap-3 rounded-xl border p-3', 'border-danger/40 bg-danger-bg/50' => $counts[$code] > 0, 'border-line bg-surface' => $counts[$code] === 0])>
                        <div>
                            <div class="font-mono text-xs font-bold text-muted">{{ $code }}</div>
                            <div class="text-sm font-semibold text-ink">{{ $title }}</div>
                        </div>
                        @if ($counts[$code] > 0)
                            <x-ui.chip tone="danger">{{ $counts[$code] }} temuan</x-ui.chip>
                        @else
                            <x-ui.chip tone="success">Cocok</x-ui.chip>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-ui.card>

        @if ($findingCount > 0)
            <x-ui.card padding="p-0" class="mb-6 overflow-hidden">
                <div class="border-b border-line px-5 py-3"><h2 class="text-base font-extrabold text-primary-900">Rincian temuan</h2></div>
                <ul class="divide-y divide-line">
                    @foreach ($result->findings as $i => $finding)
                        <li wire:key="finding-{{ $i }}" class="flex flex-wrap items-start gap-3 px-5 py-3">
                            <x-ui.chip tone="danger">{{ $finding->code }}</x-ui.chip>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-semibold text-ink">{{ $finding->title() }}</div>
                                <div class="text-sm text-ink-2">{{ $finding->message }}</div>
                                <div class="mt-1 flex flex-wrap gap-2 text-xs">
                                    @foreach ($finding->refs as $ref)
                                        @if (isset($billLinks[$ref]))
                                            <a href="{{ route('sim.billing.show', [$workspace, $billLinks[$ref]]) }}" wire:navigate class="font-mono font-semibold text-primary hover:text-primary-700">{{ $ref }} →</a>
                                        @else
                                            <span class="font-mono text-muted">{{ $ref }}</span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                            @if ($finding->amount != 0)
                                <div class="whitespace-nowrap text-sm font-semibold tabular-nums text-ink">{{ rupiah($finding->amount) }}</div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif

        <x-finance.report-section :section="$table->sections[2]" class="mb-6">
            <x-slot:hint>Bukti praktik: saldo kunjungan = total tagihan − yang dibayar.</x-slot:hint>
        </x-finance.report-section>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Berita rekonsiliasi final</h2>
                <p class="text-xs text-muted">Salinan ringkasan, temuan, dan saldo saat difinalisasi; tidak berubah walaupun data dikoreksi sesudahnya.</p>
            </div>
            @if ($history->isEmpty())
                <p class="px-5 py-6 text-center text-sm text-muted">Belum ada berita rekonsiliasi.</p>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($history as $reconciliation)
                        <li wire:key="rek-{{ $reconciliation->id }}" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-ink">{{ $reconciliation->reconciliation_number }}</span>
                                    @php($found = count((array) $reconciliation->findings))
                                    <x-ui.chip :tone="$found > 0 ? 'warning' : 'success'">{{ $found > 0 ? $found.' temuan' : 'Tanpa temuan' }}</x-ui.chip>
                                </div>
                                <div class="text-xs text-muted">Periode {{ $reconciliation->period_start->translatedFormat('d M Y') }} – {{ $reconciliation->period_end->translatedFormat('d M Y') }} · final {{ $reconciliation->finalized_at->translatedFormat('d M Y H:i') }} oleh {{ $reconciliation->preparer?->name ?? '–' }}</div>
                                @if ($reconciliation->notes)<div class="text-xs text-ink-2">Tindak lanjut: {{ $reconciliation->notes }}</div>@endif
                            </div>
                            <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.finance.reconciliation.print', [$workspace, $reconciliation->id])" target="_blank">Cetak</flux:button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    @else
        <p class="mb-4 text-sm text-muted">{{ $table->description }}
            @if ($tab === 'realisasi') Tahun anggaran mengikuti tanggal akhir ({{ $to->year }}).@elseif ($tab === 'piutang') Per tanggal {{ $to->translatedFormat('d M Y') }}.@endif
        </p>
        <div class="space-y-6">
            @foreach ($table->sections as $section)
                <x-finance.report-section :section="$section" />
            @endforeach
        </div>
    @endif

    @if ($canFinalize && $result !== null)
        <flux:modal name="finalize-reconciliation" class="w-full max-w-lg">
            <form wire:submit="finalize" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Finalisasi berita rekonsiliasi</h2>
                    <p class="text-sm text-muted">Periode {{ $from->translatedFormat('d M Y') }} – {{ $to->translatedFormat('d M Y') }}. Ringkasan, temuan, dan saldo per kunjungan disalin dan tidak berubah lagi.</p>
                </div>
                @if (count($result->findings) > 0)
                    <p class="rounded-xl bg-warning-bg p-3 text-sm text-warning-text">Masih ada {{ count($result->findings) }} temuan. Tulis catatan tindak lanjutnya, atau koreksi datanya dulu lalu finalisasi lagi.</p>
                @else
                    <p class="rounded-xl bg-success-bg p-3 text-sm text-success-text">Tidak ada temuan. Catatan boleh dikosongkan.</p>
                @endif
                <flux:textarea wire:model="notes" label="Catatan tindak lanjut" rows="3" placeholder="mis. Pembayaran ganda SIM-000014 diajukan koreksi ke Pemberi Persetujuan" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Finalisasi</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
