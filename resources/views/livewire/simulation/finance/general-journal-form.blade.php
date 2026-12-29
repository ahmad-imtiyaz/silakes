<div>
    <x-ui.page-header :title="$journalId ? 'Ubah draf jurnal umum' : 'Susun jurnal umum'" :back="$journalId ? route('sim.finance.journal', [$workspace, $journalId]) : route('sim.finance.journals', [$workspace, 'tab' => 'umum'])" back-label="Kembali"
        description="Untuk transaksi yang dokumennya tidak ada di aplikasi (mis. tagihan listrik). Jumlah debit harus sama dengan jumlah kredit. Setelah diajukan, Pemberi Persetujuan memutuskan; disetujui = langsung terposting." />

    @php($selectClass = 'h-9 w-full rounded-lg border border-line bg-white px-2 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200 disabled:bg-surface disabled:text-muted')
    @php($inputClass = 'h-9 w-full rounded-lg border border-line bg-white px-2 text-right text-sm tabular-nums text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200')

    <form wire:submit="save" class="space-y-6">
        <div class="grid items-start gap-6 xl:grid-cols-3">
            <x-ui.card class="xl:col-span-2">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <flux:input type="date" wire:model="journalDate" label="Tanggal jurnal" />
                        <p class="mt-1 text-xs text-muted">Bulan terbuka mulai {{ $periods->openingDate()->translatedFormat('d M Y') }}.</p>
                    </div>
                    <div class="sm:col-span-2"><flux:input wire:model="description" label="Keterangan" placeholder="mis. Pembayaran tagihan listrik bulan lalu" /></div>
                    <div class="sm:col-span-3"><flux:input wire:model="supportNote" label="Dokumen pendukung (opsional)" placeholder="mis. Dokumen tiruan UTL-SIM-0001" /></div>
                </div>
            </x-ui.card>

            <div class="space-y-4">
                @if ($case)
                    <x-ui.card>
                        <div class="text-xs font-semibold uppercase tracking-wide text-muted">Kasus latihan</div>
                        <h2 class="mt-0.5 text-base font-extrabold text-primary-900">{{ $case->title }}</h2>
                        <dl class="mt-3 space-y-1 text-sm">
                            <div class="flex justify-between gap-3"><dt class="text-muted">Dokumen (tiruan)</dt><dd class="font-mono font-semibold text-ink">{{ $case->document }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">Tanggal</dt><dd class="font-semibold text-ink">{{ $case->date->translatedFormat('d M Y') }}</dd></div>
                            <div class="flex justify-between gap-3"><dt class="text-muted">Jumlah</dt><dd class="font-semibold text-ink">{{ rupiah($case->amount) }}</dd></div>
                        </dl>
                        <p class="mt-3 text-sm text-ink-2">{{ $case->note }}</p>
                    </x-ui.card>
                @endif
                <div class="rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-800">
                    <div class="mb-1 font-bold">Ingat aturan debit-kredit</div>
                    <ul class="list-disc space-y-1 pl-5">
                        <li>Aset (kas, bank, piutang, aset tetap) dan beban bertambah di <strong>debit</strong>.</li>
                        <li>Kewajiban, ekuitas, dan pendapatan bertambah di <strong>kredit</strong>.</li>
                        <li>Uang keluar mengurangi kas atau bank, jadi dicatat di sisi sebaliknya.</li>
                    </ul>
                </div>
            </div>
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
                <div>
                    <h2 class="text-base font-extrabold text-primary-900">Baris debit dan kredit</h2>
                    <p class="text-xs text-muted">Isi satu sisi per baris. Pusat biaya hanya untuk akun pendapatan dan beban.</p>
                </div>
                <flux:button size="sm" icon="plus" wire:click="addRow" type="button" :disabled="count($rows) >= 20">Tambah baris</flux:button>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-4 py-2.5 first:pl-5">Akun</th><th class="px-3 py-2.5">Pusat biaya</th><th class="px-3 py-2.5 text-right">Debit</th><th class="px-3 py-2.5 text-right">Kredit</th><th class="px-3 py-2.5">Keterangan baris</th><th class="px-5 py-2.5"><span class="sr-only">Hapus</span></th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($rows as $i => $row)
                            @php($hasCenter = $row['account_id'] !== '' && ($withCenter[(int) $row['account_id']] ?? false))
                            <tr wire:key="row-{{ $i }}">
                                <td class="min-w-64 px-4 py-2.5 first:pl-5">
                                    <select wire:model.live="rows.{{ $i }}.account_id" class="{{ $selectClass }}" aria-label="Akun baris {{ $i + 1 }}">
                                        <option value="">— pilih akun —</option>
                                        @foreach ($accountGroups as $group => $accounts)
                                            <optgroup label="{{ $group }}">
                                                @foreach ($accounts as $account)
                                                    <option value="{{ $account->id }}">{{ $account->label() }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="min-w-44 px-3 py-2.5">
                                    <select wire:model="rows.{{ $i }}.cost_center_id" class="{{ $selectClass }}" aria-label="Pusat biaya baris {{ $i + 1 }}" @disabled(! $hasCenter)>
                                        <option value="">{{ $hasCenter ? '— tanpa pusat biaya —' : '–' }}</option>
                                        @foreach ($centers as $center)
                                            <option value="{{ $center->id }}">{{ $center->label() }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="w-40 min-w-36 px-3 py-2.5">
                                    <input type="number" min="0" step="1" inputmode="numeric" wire:model.blur="rows.{{ $i }}.debit" class="{{ $inputClass }}" aria-label="Debit baris {{ $i + 1 }}">
                                    @error("rows.$i.debit")<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
                                </td>
                                <td class="w-40 min-w-36 px-3 py-2.5">
                                    <input type="number" min="0" step="1" inputmode="numeric" wire:model.blur="rows.{{ $i }}.credit" class="{{ $inputClass }}" aria-label="Kredit baris {{ $i + 1 }}">
                                    @error("rows.$i.credit")<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
                                </td>
                                <td class="min-w-44 px-3 py-2.5">
                                    <input type="text" wire:model="rows.{{ $i }}.description" maxlength="255" class="h-9 w-full rounded-lg border border-line bg-white px-2 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200" aria-label="Keterangan baris {{ $i + 1 }}">
                                </td>
                                <td class="px-5 py-2.5 text-right">
                                    @if (count($rows) > 2)
                                        <flux:button size="sm" variant="ghost" icon="x-mark" type="button" wire:click="removeRow({{ $i }})" aria-label="Hapus baris {{ $i + 1 }}" />
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    @php($balanced = $totalDebit > 0 && $totalDebit === $totalCredit)
                    <tfoot class="border-t-2 border-line bg-surface font-semibold">
                        <tr>
                            <td colspan="2" class="px-5 py-2.5 text-right">Jumlah</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ rupiah($totalDebit) }}</td>
                            <td class="whitespace-nowrap px-3 py-2.5 text-right tabular-nums">{{ rupiah($totalCredit) }}</td>
                            <td colspan="2" class="px-3 py-2.5">
                                @if ($balanced)
                                    <x-ui.chip tone="success" dot>Seimbang</x-ui.chip>
                                @elseif ($totalDebit > 0 || $totalCredit > 0)
                                    <x-ui.chip tone="danger" dot>Selisih {{ rupiah(abs($totalDebit - $totalCredit)) }}</x-ui.chip>
                                @endif
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-ui.card>

        <div class="flex flex-wrap justify-end gap-2">
            <flux:button type="submit" icon="document-check">Simpan draf</flux:button>
            <flux:button type="button" variant="primary" icon="paper-airplane" wire:click="save(true)" wire:confirm="Simpan dan ajukan jurnal umum ini ke Pemberi Persetujuan?">Simpan & ajukan</flux:button>
        </div>
    </form>
</div>
