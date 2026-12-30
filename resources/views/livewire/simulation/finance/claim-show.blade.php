<div>
    <x-ui.page-header :title="'Berkas Klaim '.$claim->claim_number" :description="$claim->payer?->name.' · bulan pelayanan '.$claim->service_month->translatedFormat('F Y').' · '.$claim->kind->label()">
        <x-slot:actions>
            <flux:button variant="ghost" icon="arrow-left" :href="route('sim.finance.claims', [$workspace, 'tab' => 'berkas'])" wire:navigate>Daftar berkas</flux:button>
            <flux:button variant="ghost" icon="printer" :href="route('sim.finance.claim.print', [$workspace, $claim->id])" target="_blank">{{ $claim->isDraft() ? 'Cetak berkas' : 'Cetak hasil verifikasi' }}</flux:button>
            @if ($claim->receipt_number)
                <flux:button variant="ghost" icon="document-text" :href="route('sim.finance.claim.receipt', [$workspace, $claim->id])" target="_blank">Bukti kas masuk</flux:button>
            @endif
            @if ($canEdit)
                <flux:button variant="danger" icon="trash" wire:click="deleteDraft" wire:confirm="Hapus draf berkas klaim ini? Kunjungannya kembali siap diklaim.">Hapus draf</flux:button>
                <flux:button icon="check" wire:click="saveDraft">Simpan</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan berkas ke verifikator tiruan? Sesudah diajukan, daftar kunjungan tidak bisa diubah.">Ajukan ke verifikator</flux:button>
            @endif
            @if ($canPay)
                <flux:button variant="primary" icon="banknotes" wire:click="openPayment">Catat pembayaran klaim</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-5 flex items-start gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-800">
        <x-ui.chip :tone="$claim->status->color()">{{ $claim->status->label() }}</x-ui.chip>
        <span>{{ $nextStep }}</span>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
        @if ($claim->isDraft())
            <x-ui.stat label="Kunjungan dicentang" :value="count($selected).' dari '.$draftRows->count()" icon="clipboard-document-check" hint="Kunjungan siap diklaim untuk berkas ini" />
            <x-ui.stat label="Bagian penjamin" :value="rupiah($selectedTotal)" icon="banknotes" hint="Jumlah yang diklaim dari tagihan" />
            <x-ui.stat label="Lolos pratinjau" :value="$draftRows->filter(fn ($row) => $row['check']->result === \App\Enums\ClaimResult::Eligible)->count()" icon="check-badge" tone="success" hint="Semua VK lolos" />
            <x-ui.stat label="Gagal pratinjau" :value="$draftRows->filter(fn ($row) => $row['check']->result !== \App\Enums\ClaimResult::Eligible)->count()" icon="exclamation-triangle" tone="warning" hint="Akan pending atau tidak layak" />
        @else
            <x-ui.stat label="Bagian penjamin" :value="rupiah($claim->guarantor_amount)" icon="banknotes" :hint="$items->count().' kunjungan diajukan'" />
            <x-ui.stat label="Disetujui" :value="rupiah($claim->approved_amount)" icon="check-badge" tone="success" :hint="$counts['eligible'].' layak · '.$counts['pending'].' pending · '.$counts['rejected'].' tidak layak'" />
            <x-ui.stat label="Selisih tarif paket" :value="($difference > 0 ? '+' : '').rupiah($difference)" icon="scale" :tone="$difference == 0 ? 'success' : 'sky'" hint="Disetujui − bagian penjamin (kunjungan layak)" />
            <x-ui.stat label="Perlu tindak lanjut" :value="$followUps" icon="exclamation-triangle" :tone="$followUps > 0 ? 'danger' : 'success'" hint="Pending → susulan · tidak layak → pasien" />
        @endif
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <h2 class="text-base font-extrabold text-primary-900">Keterangan berkas</h2>
            <dl class="mt-3 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                <div><dt class="text-xs text-muted">Disusun</dt><dd class="text-ink">{{ $claim->preparer?->name ?? '–' }}{{ $preparerRole ? ' · '.$preparerRole : '' }}</dd></div>
                <div><dt class="text-xs text-muted">Diajukan</dt><dd class="text-ink">{{ $claim->submitted_at?->translatedFormat('d M Y H:i') ?? '–' }}</dd></div>
                <div><dt class="text-xs text-muted">Nomor verifikasi (tiruan)</dt><dd class="font-mono text-ink">{{ $claim->verification_reference ?? '–' }}</dd></div>
                <div><dt class="text-xs text-muted">Bukti kas masuk</dt><dd class="text-ink"><span class="font-mono">{{ $claim->receipt_number ?? '–' }}</span>{{ $claim->paid_on ? ' · diterima '.$claim->paid_on->translatedFormat('d M Y') : '' }}</dd></div>
            </dl>
            @if ($canEdit)
                <div class="mt-4">
                    <flux:textarea wire:model="notes" label="Catatan (opsional)" rows="2" />
                </div>
            @elseif ($claim->notes)
                <p class="mt-3 text-sm text-ink-2"><span class="text-xs text-muted">Catatan:</span> {{ $claim->notes }}</p>
            @endif
        </x-ui.card>
        <x-ui.card>
            <h2 class="text-base font-extrabold text-primary-900">Hasil verifikasi</h2>
            <ul class="mt-2 space-y-1.5 text-sm text-ink-2">
                <li><x-ui.chip tone="success">Layak</x-ui.chip> semua VK lolos; dibayar sebesar tarif paket (JKN) atau bagian penjamin (asuransi).</li>
                <li><x-ui.chip tone="warning">Pending</x-ui.chip> gagal VK-3/VK-4/VK-5; bereskan lalu ajukan di berkas susulan.</li>
                <li><x-ui.chip tone="danger">Tidak layak</x-ui.chip> gagal VK-1/VK-2; dialihkan ke tanggungan pasien oleh Pemberi Persetujuan.</li>
            </ul>
        </x-ui.card>
    </div>

    @if ($claim->isDraft())
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Kunjungan & pratinjau VK-1–VK-5</h2>
                <p class="text-xs text-muted">Pratinjau memakai aturan verifikator tiruan yang sama. Hasil resmi baru tercatat saat berkas diajukan.</p>
            </div>
            @if ($draftRows->isEmpty())
                <x-ui.empty-state title="Tidak ada kunjungan yang siap untuk berkas ini" image="kosong-data"
                    description="Kunjungan mungkin sudah diklaim di berkas lain. Hapus draf ini atau kembali ke tab Siap diklaim." />
            @else
                <div class="divide-y divide-line">
                    @foreach ($draftRows as $row)
                        @php($visit = $row['ready']->visit)
                        @php($check = $row['check'])
                        <div wire:key="draft-{{ $visit->id }}" class="grid gap-3 px-5 py-4 lg:grid-cols-12">
                            <label class="flex items-start gap-3 lg:col-span-4">
                                @if ($canEdit)
                                    <input type="checkbox" wire:model.live="selected" value="{{ $visit->id }}" class="mt-1 size-4 rounded border-line text-primary focus:ring-primary-200">
                                @endif
                                <span>
                                    <span class="block font-mono text-sm font-semibold text-ink">{{ $visit->visit_number }}</span>
                                    <span class="block text-sm text-ink-2">{{ $visit->patient?->rm_number }} · {{ $visit->patient?->name }}</span>
                                    <span class="block text-xs text-muted">{{ $visit->serviceUnit?->name }} · {{ $visit->registered_at?->translatedFormat('d M Y') }} · tagihan {{ $row['ready']->bill->bill_number }}</span>
                                    @if ($row['ready']->previous)
                                        <span class="mt-1 block text-xs text-warning-text">Susulan dari {{ $row['ready']->previous->claim?->claim_number }} (pending)</span>
                                    @endif
                                </span>
                            </label>
                            <div class="lg:col-span-6">
                                <x-finance.claim-reasons :reasons="$check->reasons" />
                            </div>
                            <div class="text-right lg:col-span-2">
                                <x-ui.chip :tone="$check->result->color()">{{ $check->result->label() }}</x-ui.chip>
                                <div class="mt-1 text-xs text-muted">Bagian penjamin</div>
                                <div class="font-semibold tabular-nums text-ink">{{ rupiah($row['ready']->guarantorShare) }}</div>
                                @if ($check->tariff)
                                    <div class="mt-1 text-xs text-muted">{{ $check->tariff->code }} · {{ rupiah($check->tariff->amount) }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    @else
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Hasil verifikasi tiruan per kunjungan</h2>
            </div>
            <div class="divide-y divide-line">
                @foreach ($items as $item)
                    <div wire:key="item-{{ $item->id }}" class="grid gap-3 px-5 py-4 lg:grid-cols-12">
                        <div class="lg:col-span-3">
                            <div class="font-mono text-sm font-semibold text-ink">{{ $item->visit?->visit_number }}</div>
                            <div class="text-sm text-ink-2">{{ $item->visit?->patient?->rm_number }} · {{ $item->visit?->patient?->name }}</div>
                            <div class="text-xs text-muted">{{ $item->visit?->serviceUnit?->name }} · tagihan {{ $item->bill?->bill_number }}</div>
                            <div class="mt-1 text-xs text-muted">Diagnosis utama: <span class="font-mono">{{ $item->diagnosis_code ?? '–' }}</span>{{ $item->tariff ? ' · '.$item->tariff->label() : '' }}</div>
                        </div>
                        <div class="lg:col-span-5">
                            <x-finance.claim-reasons :reasons="(array) $item->reasons" />
                        </div>
                        <div class="lg:col-span-2">
                            <dl class="space-y-1 text-sm">
                                <div class="flex justify-between gap-2"><dt class="text-xs text-muted">Tagihan</dt><dd class="tabular-nums">{{ rupiah($item->bill_amount) }}</dd></div>
                                <div class="flex justify-between gap-2"><dt class="text-xs text-muted">Penjamin</dt><dd class="tabular-nums">{{ rupiah($item->guarantor_amount) }}</dd></div>
                                <div class="flex justify-between gap-2"><dt class="text-xs text-muted">Disetujui</dt><dd class="font-semibold tabular-nums">{{ rupiah($item->approved_amount) }}</dd></div>
                                <div class="flex justify-between gap-2"><dt class="text-xs text-muted">Selisih</dt><dd class="tabular-nums">{{ (float) $item->difference > 0 ? '+' : '' }}{{ rupiah($item->difference) }}</dd></div>
                            </dl>
                        </div>
                        <div class="space-y-2 text-right lg:col-span-2">
                            <x-ui.chip :tone="$item->result?->color() ?? 'gray'">{{ $item->result?->label() ?? '–' }}</x-ui.chip>
                            @if ($item->follow_up)
                                <div><x-ui.chip :tone="$item->follow_up->color()">{{ $item->follow_up->label() }}</x-ui.chip></div>
                                @if ($item->followUpClaim)
                                    <a href="{{ route('sim.finance.claim', [$workspace, $item->followUpClaim->id]) }}" wire:navigate class="block font-mono text-xs text-primary hover:underline">{{ $item->followUpClaim->claim_number }}</a>
                                @endif
                            @elseif ($item->result === \App\Enums\ClaimResult::Pending)
                                <p class="text-xs text-muted">Bereskan penyebabnya, lalu susun berkas susulan dari tab Siap diklaim.</p>
                            @elseif ($item->result === \App\Enums\ClaimResult::Rejected)
                                @if ($canTransfer)
                                    <flux:button size="sm" icon="arrow-uturn-right" wire:click="openTransfer({{ $item->id }})">Alihkan ke pasien</flux:button>
                                @else
                                    <p class="text-xs text-muted">Menunggu Pemberi Persetujuan mengalihkan ke tanggungan pasien.</p>
                                @endif
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    @if ($canSeeJournals && ! $claim->isDraft())
        <x-ui.card class="mt-6">
            <h2 class="text-base font-extrabold text-primary-900">Jurnal</h2>
            @if ($journals->isEmpty())
                <p class="mt-1 text-sm text-muted">{{ $claim->receipt_number ? 'Pembayaran klaim belum dijurnal. Usulkan dari menu Jurnal, tab Belum dijurnal.' : 'Jurnal dibuat setelah pembayaran klaim dicatat.' }}</p>
            @else
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    @foreach ($journals as $journal)
                        <a href="{{ route('sim.finance.journal', [$workspace, $journal->id]) }}" wire:navigate class="flex items-center justify-between gap-2 rounded-lg border border-line px-3 py-2 text-sm hover:bg-primary-50">
                            <span><span class="font-mono font-semibold text-primary">{{ $journal->label() }}</span> <span class="text-xs text-muted">{{ $journal->source_type?->label() }}</span></span>
                            <x-ui.chip :tone="$journal->status->color()">{{ $journal->status->label() }}</x-ui.chip>
                        </a>
                    @endforeach
                </div>
            @endif
        </x-ui.card>
    @endif

    @if ($canPay)
        <flux:modal name="claim-payment" class="w-full max-w-md">
            <form wire:submit="recordPayment" class="space-y-4">
                <div>
                    <flux:heading size="lg">Catat pembayaran klaim</flux:heading>
                    <flux:text class="mt-1">Penjamin membayar {{ rupiah($claim->approved_amount) }} untuk kunjungan layak. Pembayaran melunasi piutang penjamin; selisih tarif paket masuk akun selisih klaim saat dijurnal.</flux:text>
                </div>
                <flux:input type="date" wire:model="paidOn" label="Tanggal terima" :max="now()->toDateString()" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Catat (BKM-)</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canTransfer && ! $claim->isDraft())
        <flux:modal name="claim-transfer" class="w-full max-w-md">
            <form wire:submit="transfer" class="space-y-4">
                <div>
                    <flux:heading size="lg">Alihkan ke tanggungan pasien</flux:heading>
                    <flux:text class="mt-1">
                        @if ($transferItem)
                            Kunjungan {{ $transferItem->visit?->visit_number }} ({{ $transferItem->visit?->patient?->name }}) tidak layak diklaim. Pembayaran cara penjamin {{ rupiah($transferItem->guarantor_amount) }} dikoreksi, lalu sisa tagihan menjadi piutang pasien.
                        @endif
                    </flux:text>
                </div>
                <flux:textarea wire:model="transferNote" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Alihkan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
