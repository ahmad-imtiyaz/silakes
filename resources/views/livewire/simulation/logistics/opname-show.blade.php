<div>
    <x-ui.page-header :title="'Stok Opname '.$opname->opname_number" :back="route('sim.logistics.opnames', $workspace)" back-label="Kembali ke Stok Opname"
        :description="$opname->location->name.' · dimulai '.$opname->started_at->translatedFormat('d M Y H:i')">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.logistics.opname.print', [$workspace, $opname->id])" target="_blank">Cetak berita acara</flux:button>
            @if ($canCount)
                <flux:button variant="ghost" icon="x-circle" wire:click="openCancel">Batalkan</flux:button>
                <flux:button icon="check" wire:click="save">Simpan hitungan</flux:button>
                <flux:button variant="primary" icon="paper-airplane" wire:click="submit">Ajukan</flux:button>
            @endif
            @if ($canDecide)
                <flux:button variant="danger" icon="no-symbol" wire:click="openReject">Tolak</flux:button>
                <flux:button variant="primary" icon="check-badge" wire:click="openApprove">Setujui koreksi</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700">
        <x-ui.chip :tone="$opname->status->color()" dot>{{ $opname->status->label() }}</x-ui.chip>
        <span>{{ $nextStep }}</span>
    </div>

    @if ($stale->isNotEmpty())
        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-danger/30 bg-danger-bg p-4 text-sm text-danger-text">
            <flux:icon.exclamation-triangle class="mt-0.5 size-5 shrink-0" />
            <div>
                <strong>Saldo sistem berubah sejak opname dibuat</strong> (ada transaksi baru) pada {{ $stale->count() }} bets:
                {{ $stale->map(fn ($line) => $line->item->name.' '.$line->batch->batch_number.' ('.$line->system_quantity.' → '.$line->batch->quantity.')')->implode(', ') }}.
                Koreksi tidak bisa disetujui; tolak opname ini lalu buat opname baru.
            </div>
        </div>
    @endif

    <div class="grid gap-6 2xl:grid-cols-4">
        <x-ui.card padding="p-0" class="overflow-hidden 2xl:col-span-3">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Hitungan per bets</h2>
                @if ($canCount)
                    <flux:button size="sm" variant="ghost" icon="document-duplicate" wire:click="fillMatching">Isi yang kosong = saldo sistem</flux:button>
                @endif
            </div>
            @if ($canCount && $opname->lines->isNotEmpty())
                <form wire:submit="scan" class="flex flex-wrap items-end gap-3 border-b border-line bg-surface px-5 py-3">
                    <div class="w-full max-w-xs"><flux:input wire:model="scanCode" label="Pindai untuk menghitung" icon="qr-code" placeholder="Pindai label bets, lalu Enter" autocomplete="off" /></div>
                    <flux:checkbox wire:model="scanPackage" label="Satu pindai = satu kemasan" />
                    <flux:button type="submit" size="sm" icon="plus">Tambah hitungan</flux:button>
                    @if ($scanResult)
                        <p @class(['w-full rounded-lg px-3 py-2 text-sm', 'bg-success-bg text-success-text' => $scanResult['tone'] === 'success', 'bg-warning-bg text-warning-text' => $scanResult['tone'] === 'warning', 'bg-danger-bg text-danger-text' => $scanResult['tone'] === 'danger']) role="status">{{ $scanResult['text'] }}</p>
                    @endif
                </form>
            @endif
            @if ($opname->lines->isEmpty())
                <x-ui.empty-state title="Tidak ada bets bersaldo di lokasi ini" description="Opname hanya membandingkan bets yang punya saldo saat opname dimulai." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-4 py-2.5">Barang</th>
                                <th class="px-3 py-2.5">No. bets</th>
                                <th class="px-3 py-2.5">Kedaluwarsa</th>
                                <th class="px-3 py-2.5 text-right">Saldo sistem</th>
                                <th class="px-3 py-2.5 text-right">Hitungan fisik</th>
                                <th class="px-3 py-2.5 text-right">Selisih</th>
                                <th class="px-3 py-2.5">Alasan selisih</th>
                                @if ($opname->status === \App\Enums\StockOpnameStatus::Approved)
                                    <th class="px-4 py-2.5 text-right">Saldo setelah koreksi</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($opname->lines as $line)
                                @php($physical = $canCount ? ($counts[$line->id]['physical_quantity'] ?? '') : $line->physical_quantity)
                                @php($difference = $physical === '' || $physical === null ? null : (int) $physical - $line->system_quantity)
                                <tr wire:key="opname-line-{{ $line->id }}" @class(['align-top', 'bg-primary-50' => $scannedLineId === $line->id, 'bg-warning-bg/40' => $scannedLineId !== $line->id && $difference !== null && $difference !== 0])>
                                    <td class="min-w-44 px-4 py-3"><div class="font-semibold text-ink">{{ $line->item->name }}</div><div class="font-mono text-xs text-muted">{{ $line->item->code }} · {{ $line->item->base_unit }}</div></td>
                                    <td class="whitespace-nowrap px-3 py-3 font-mono text-ink">{{ $line->batch->batch_number }}</td>
                                    <td @class(['whitespace-nowrap px-3 py-3', 'font-semibold text-danger-text' => $line->batch->expires_on?->isPast(), 'text-ink-2' => ! $line->batch->expires_on?->isPast()])>{{ $line->batch->expires_on?->translatedFormat('d M Y') ?? '–' }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums text-ink">{{ number_format($line->system_quantity, 0, ',', '.') }}</td>
                                    @if ($canCount)
                                        <td class="px-3 py-2 text-right"><div class="ml-auto w-24"><flux:input wire:model.live.debounce.400ms="counts.{{ $line->id }}.physical_quantity" type="number" min="0" size="sm" aria-label="Hitungan fisik {{ $line->item->name }} bets {{ $line->batch->batch_number }}" /></div></td>
                                    @else
                                        <td class="px-3 py-3 text-right tabular-nums font-semibold text-ink">{{ $physical === null ? '–' : number_format((int) $physical, 0, ',', '.') }}</td>
                                    @endif
                                    <td @class(['px-3 py-3 text-right tabular-nums font-semibold', 'text-danger-text' => $difference < 0, 'text-success-text' => $difference > 0, 'text-muted' => ! $difference])>
                                        {{ $difference === null ? '–' : ($difference > 0 ? '+' : '').number_format($difference, 0, ',', '.') }}
                                    </td>
                                    @if ($canCount)
                                        <td class="px-3 py-2"><div class="w-56"><flux:input wire:model="counts.{{ $line->id }}.difference_reason" size="sm" :placeholder="$difference ? 'Wajib diisi' : '–'" :disabled="! $difference" aria-label="Alasan selisih {{ $line->item->name }} bets {{ $line->batch->batch_number }}" /></div></td>
                                    @else
                                        <td class="px-3 py-3 text-xs text-ink-2">{{ $line->difference_reason ?? '–' }}</td>
                                    @endif
                                    @if ($opname->status === \App\Enums\StockOpnameStatus::Approved)
                                        <td class="px-4 py-3 text-right tabular-nums font-semibold text-primary-800">{{ number_format((int) $line->quantity_after, 0, ',', '.') }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card>
            <h2 class="mb-4 text-base font-extrabold text-primary-900">Riwayat langkah</h2>
            <ol class="space-y-4 text-sm">
                <li class="flex gap-3">
                    <flux:icon.play class="mt-0.5 size-5 shrink-0 text-primary" />
                    <div>
                        <div class="font-semibold text-ink">Dimulai</div>
                        <div class="text-xs text-muted">{{ $opname->started_at->translatedFormat('d M Y H:i') }} · {{ $opname->counter?->name ?? '–' }}@if ($counterRole) ({{ $counterRole }})@endif</div>
                        @if ($opname->notes)<div class="mt-1 text-xs text-ink-2">“{{ $opname->notes }}”</div>@endif
                    </div>
                </li>
                @if ($opname->submitted_at)
                    <li class="flex gap-3">
                        <flux:icon.paper-airplane class="mt-0.5 size-5 shrink-0 text-sky" />
                        <div><div class="font-semibold text-ink">Diajukan</div><div class="text-xs text-muted">{{ $opname->submitted_at->translatedFormat('d M Y H:i') }}</div></div>
                    </li>
                @endif
                @if ($opname->decided_at)
                    <li class="flex gap-3">
                        @if ($opname->status === \App\Enums\StockOpnameStatus::Rejected)
                            <flux:icon.no-symbol class="mt-0.5 size-5 shrink-0 text-danger" />
                        @else
                            <flux:icon.check-badge class="mt-0.5 size-5 shrink-0 text-success" />
                        @endif
                        <div>
                            <div class="font-semibold text-ink">{{ $opname->status === \App\Enums\StockOpnameStatus::Rejected ? 'Ditolak' : 'Koreksi disetujui' }}</div>
                            <div class="text-xs text-muted">{{ $opname->decided_at->translatedFormat('d M Y H:i') }} · {{ $opname->decider?->name ?? '–' }}</div>
                            @if ($opname->decision_note)<div class="mt-1 text-xs text-ink-2">Catatan: {{ $opname->decision_note }}</div>@endif
                        </div>
                    </li>
                @endif
                @if ($opname->cancelled_at)
                    <li class="flex gap-3">
                        <flux:icon.x-circle class="mt-0.5 size-5 shrink-0 text-muted" />
                        <div><div class="font-semibold text-ink">Dibatalkan</div><div class="text-xs text-muted">{{ $opname->cancelled_at->translatedFormat('d M Y H:i') }}</div><div class="mt-1 text-xs text-ink-2">Alasan: {{ $opname->cancel_reason }}</div></div>
                    </li>
                @endif
            </ol>
        </x-ui.card>
    </div>

    @if ($canCount)
        <flux:modal name="cancel-opname" class="w-full max-w-md">
            <form wire:submit="cancel" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Batalkan opname</h2>
                <flux:textarea wire:model="note" label="Alasan pembatalan" rows="3" placeholder="mis. Opname diulang besok" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Kembali</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Batalkan opname</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @if ($canDecide)
        <flux:modal name="approve-opname" class="w-full max-w-md">
            <form wire:submit="approve" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Setujui koreksi stok</h2>
                    <p class="text-sm text-muted">Setiap selisih menjadi baris koreksi di kartu stok, dan saldo setiap bets menjadi sama dengan hitungan fisik.</p>
                </div>
                <flux:textarea wire:model="note" label="Catatan (opsional)" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Setujui koreksi</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="reject-opname" class="w-full max-w-md">
            <form wire:submit="reject" class="space-y-4">
                <h2 class="text-lg font-extrabold text-primary-900">Tolak hasil opname</h2>
                <flux:textarea wire:model="note" label="Alasan penolakan" rows="3" placeholder="mis. Alasan selisih kurang jelas, hitung ulang" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Tolak</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
