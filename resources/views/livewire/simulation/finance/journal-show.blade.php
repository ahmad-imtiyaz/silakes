<div>
    <x-ui.page-header :title="($journal->journal_number ?? $journal->label())" :back="route('sim.finance.journals', [$workspace, 'tab' => in_array($journal->kind, [\App\Enums\JournalKind::General, \App\Enums\JournalKind::Reversal], true) ? 'umum' : ($journal->status === \App\Enums\JournalStatus::Proposed ? 'belum' : 'daftar')])" back-label="Kembali ke Jurnal"
        :description="$journal->kind->label().' · '.$journal->description">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.finance.journal.print', [$workspace, $journal->id])" target="_blank">Cetak bukti jurnal</flux:button>
            @if ($canPost)
                <flux:button variant="danger" icon="trash" wire:click="deleteProposal" wire:confirm="Hapus usulan ini? Dokumennya kembali ke daftar belum dijurnal.">Hapus usulan</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="post" wire:confirm="Posting jurnal ini ke buku besar? Jurnal terposting tidak bisa diubah lagi.">Posting</flux:button>
            @endif
            @if ($canEdit)
                <flux:button variant="danger" icon="trash" wire:click="deleteDraft" wire:confirm="Hapus draf jurnal umum ini?">Hapus draf</flux:button>
                <flux:button icon="pencil-square" :href="route('sim.finance.journal.edit', [$workspace, $journal->id])" wire:navigate>Ubah</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit" wire:confirm="Ajukan jurnal umum ini ke Pemberi Persetujuan? Setelah diajukan, draf tidak bisa diubah.">Ajukan</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openDialog('reject-journal')">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openDialog('approve-journal')">Setujui</flux:button>
            @endif
            @if ($canReverse)
                <flux:button variant="outline" icon="arrow-uturn-left" wire:click="openDialog('reverse-journal')">Ajukan jurnal balik</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$journal->status->color()" dot>{{ $journal->status->label() }}</x-ui.chip>
        @if ($journal->reversed_at)<x-ui.chip tone="warning">Dibalik</x-ui.chip>@endif
        @if ($journal->is_late)<x-ui.chip tone="warning">Terlambat</x-ui.chip>@endif
        <span>{{ $nextStep }}</span>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <dl class="grid gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-muted">No. jurnal</dt><dd class="font-mono font-semibold text-ink">{{ $journal->journal_number ?? 'Belum bernomor' }}</dd></div>
                <div><dt class="text-xs text-muted">Tanggal jurnal</dt><dd class="font-semibold text-ink">{{ $journal->journal_date->translatedFormat('d M Y') }}</dd></div>
                <div><dt class="text-xs text-muted">Jenis</dt><dd><x-ui.chip :tone="$journal->kind->color()">{{ $journal->kind->label() }}</x-ui.chip></dd></div>
                @if ($journal->source_number)
                    <div>
                        <dt class="text-xs text-muted">Dokumen asal</dt>
                        <dd class="font-semibold">
                            @if ($sourceLink)
                                <a href="{{ $sourceLink }}" wire:navigate class="font-mono text-primary hover:underline">{{ $journal->source_number }}</a>
                            @else
                                <span class="font-mono text-ink">{{ $journal->source_number }}</span>
                            @endif
                            <div class="text-xs font-normal text-muted">{{ $journal->source_type?->label() }} · {{ $journal->source_type?->module() }}</div>
                        </dd>
                    </div>
                    <div><dt class="text-xs text-muted">Tanggal dokumen</dt><dd class="font-semibold text-ink">{{ $journal->source_date?->translatedFormat('d M Y') ?? '–' }}</dd></div>
                @endif
                <div><dt class="text-xs text-muted">Jumlah</dt><dd class="font-display text-xl font-extrabold text-primary-800">{{ rupiah($journal->total_debit) }}</dd></div>
                <div class="sm:col-span-3"><dt class="text-xs text-muted">Keterangan</dt><dd class="text-ink">{{ $journal->description }}</dd></div>
                @if ($journal->support_note)
                    <div class="sm:col-span-3"><dt class="text-xs text-muted">Dokumen pendukung</dt><dd class="text-ink-2">{{ $journal->support_note }}</dd></div>
                @endif
                @if ($journal->reason)
                    <div class="sm:col-span-3"><dt class="text-xs text-muted">Alasan jurnal balik</dt><dd class="text-ink-2">{{ $journal->reason }}</dd></div>
                @endif
            </dl>
        </x-ui.card>
        <x-ui.card>
            <dl class="space-y-2 text-sm">
                @if ($journal->preparer)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Disusun</dt><dd class="text-right text-ink-2">{{ $journal->preparer->name }}@if ($roles['preparer'])<br><span class="text-xs text-muted">{{ $roles['preparer'] }}</span>@endif<br><span class="text-xs text-muted">{{ $journal->created_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                @endif
                @if ($journal->submitted_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Diajukan</dt><dd class="text-ink-2">{{ $journal->submitted_at->translatedFormat('d M Y H:i') }}</dd></div>
                @endif
                @if ($journal->decided_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Diputuskan</dt><dd class="text-right text-ink-2">{{ $journal->decider?->name ?? '–' }}@if ($roles['decider'])<br><span class="text-xs text-muted">{{ $roles['decider'] }}</span>@endif<br><span class="text-xs text-muted">{{ $journal->decided_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                    @if ($journal->decision_note)
                        <div @class(['rounded-lg p-2 text-xs', 'bg-danger-bg text-danger-text' => $journal->status === \App\Enums\JournalStatus::Rejected, 'bg-surface text-ink-2' => $journal->status !== \App\Enums\JournalStatus::Rejected])>Catatan keputusan: {{ $journal->decision_note }}</div>
                    @endif
                @endif
                @if ($journal->posted_at)
                    <div class="flex justify-between gap-3"><dt class="text-muted">Diposting</dt><dd class="text-right text-ink-2">{{ $journal->poster?->name ?? 'Paket data' }}@if ($roles['poster'])<br><span class="text-xs text-muted">{{ $roles['poster'] }}</span>@endif<br><span class="text-xs text-muted">{{ $journal->posted_at->translatedFormat('d M Y H:i') }}</span></dd></div>
                @endif
                @if ($journal->reverses)
                    <div class="rounded-lg bg-warning-bg p-3 text-xs text-warning-text">Membalik jurnal <a href="{{ route('sim.finance.journal', [$workspace, $journal->reverses->id]) }}" wire:navigate class="font-mono font-semibold underline">{{ $journal->reverses->journal_number }}</a>.</div>
                @endif
                @if ($reversedBy)
                    <div class="rounded-lg bg-warning-bg p-3 text-xs text-warning-text">Dibalik dengan <a href="{{ route('sim.finance.journal', [$workspace, $reversedBy->id]) }}" wire:navigate class="font-mono font-semibold underline">{{ $reversedBy->journal_number }}</a>. Dokumen asalnya bisa dijurnal ulang.</div>
                @elseif ($pendingReversal)
                    <div class="rounded-lg bg-surface p-3 text-xs text-ink-2">Jurnal balik <a href="{{ route('sim.finance.journal', [$workspace, $pendingReversal->id]) }}" wire:navigate class="font-mono font-semibold text-primary underline">{{ $pendingReversal->journal_number }}</a> menunggu persetujuan.</div>
                @endif
            </dl>
        </x-ui.card>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
            <div>
                <h2 class="text-base font-extrabold text-primary-900">Baris jurnal</h2>
                <p class="text-xs text-muted">Pusat biaya hanya dicatat pada akun pendapatan dan beban.</p>
            </div>
            @php($balanced = (float) $journal->total_debit === (float) $journal->total_credit)
            <x-ui.chip :tone="$balanced ? 'success' : 'danger'" dot>{{ $balanced ? 'Seimbang' : 'Tidak seimbang' }}</x-ui.chip>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr><th class="px-5 py-2.5">Akun</th><th class="px-4 py-2.5">Pusat biaya</th><th class="px-4 py-2.5">Keterangan baris</th><th class="px-4 py-2.5 text-right">Debit</th><th class="px-5 py-2.5 text-right">Kredit</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($journal->lines as $line)
                        <tr wire:key="line-{{ $line->id }}">
                            <td @class(['px-5 py-3 font-medium text-ink', 'pl-10' => (float) $line->credit > 0])>
                                <span class="font-mono">{{ $line->account->code }}</span> {{ $line->account->name }}
                            </td>
                            <td class="px-4 py-3 text-ink-2">{{ $line->costCenter?->label() ?? '–' }}</td>
                            <td class="px-4 py-3 text-xs text-ink-2">{{ $line->description ?? '' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-ink">{{ (float) $line->debit > 0 ? rupiah($line->debit) : '' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-right tabular-nums text-ink">{{ (float) $line->credit > 0 ? rupiah($line->credit) : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t-2 border-line bg-surface font-semibold">
                    <tr><td colspan="3" class="px-5 py-2.5 text-right">Jumlah</td><td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums">{{ rupiah($journal->total_debit) }}</td><td class="whitespace-nowrap px-5 py-2.5 text-right tabular-nums">{{ rupiah($journal->total_credit) }}</td></tr>
                </tfoot>
            </table>
        </div>
    </x-ui.card>

    @if ($canDecide)
        <flux:modal name="approve-journal" class="w-full max-w-md">
            <form wire:submit="approve" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Setujui {{ $journal->kind->label() }} {{ $journal->journal_number }}</h2>
                    <p class="text-sm text-muted">{{ rupiah($journal->total_debit) }} · {{ $journal->description }}. Setelah disetujui, jurnal langsung terposting ke buku besar.</p>
                </div>
                <flux:textarea wire:model="reason" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Setujui & posting</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="reject-journal" class="w-full max-w-md">
            <form wire:submit="reject" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Tolak {{ $journal->kind->label() }} {{ $journal->journal_number }}</h2>
                <flux:textarea wire:model="reason" label="Alasan penolakan" rows="3" placeholder="mis. Akun beban tidak sesuai jenis tagihan" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Tolak</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canReverse)
        <flux:modal name="reverse-journal" class="w-full max-w-md">
            <form wire:submit="requestReversal" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Ajukan jurnal balik {{ $journal->journal_number }}</h2>
                    <p class="text-sm text-muted">Semua baris dibalik sisinya (debit jadi kredit). Setelah disetujui Pemberi Persetujuan, pengaruh jurnal ini pada saldo menjadi nol{{ $journal->source_number ? ' dan dokumen '.$journal->source_number.' bisa dijurnal ulang' : '' }}.</p>
                </div>
                <flux:input type="date" wire:model="reversalDate" label="Tanggal jurnal balik" description="Harus di bulan buku yang masih terbuka." />
                <flux:textarea wire:model="reason" label="Alasan" rows="3" placeholder="mis. Akun pendapatan laboratorium salah pasang" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="paper-airplane">Ajukan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
