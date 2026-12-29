<div>
    <x-ui.page-header title="Buku Besar" description="Saldo setiap akun dihitung dari jurnal yang sudah diposting: saldo awal + debit − kredit. Neraca saldo memeriksa bahwa jumlah debit sama dengan jumlah kredit.">
        <x-slot:actions>
            <flux:button variant="ghost" icon="book-open" :href="route('sim.finance.journals', $workspace)" wire:navigate>Jurnal</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (! $ready)
        <x-ui.card>
            <x-ui.empty-state title="Saldo awal jurnal belum ada" image="kosong-data"
                description="Ruang simulasi ini dimuat sebelum fitur jurnal ada, atau paket datanya tidak memakai jurnal berpasangan. Minta dosen mengarsipkan lalu me-reset ruang ini." />
        </x-ui.card>
    @else
        <div class="mb-5 flex flex-wrap items-end gap-3">
            <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
                @foreach (\App\Livewire\Simulation\Finance\LedgerIndex::TABS as $key => $label)
                    <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                        @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>{{ $label }}</button>
                @endforeach
            </div>
            <flux:select wire:model.live="period" size="sm" label="Bulan buku" class="min-w-40">
                @foreach ($months as $value => $label)
                    <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                @endforeach
            </flux:select>
            @if ($tab === 'buku-besar')
                <flux:select wire:model.live="accountId" size="sm" label="Akun" class="min-w-72">
                    @foreach ($accountGroups as $group => $accounts)
                        <optgroup label="{{ $group }}">
                            @foreach ($accounts as $option)
                                <flux:select.option value="{{ $option->id }}">{{ $option->label() }}</flux:select.option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </flux:select>
                @if ($withCenter)
                    <flux:select wire:model.live="centerId" size="sm" label="Pusat biaya" class="min-w-52">
                        <flux:select.option value="">Semua pusat biaya</flux:select.option>
                        @foreach ($centers as $center)
                            <flux:select.option value="{{ $center->id }}">{{ $center->label() }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endif
            @endif
            @if ($closed)
                <x-ui.chip tone="gray" dot>Bulan sudah ditutup</x-ui.chip>
            @endif
        </div>

        <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>

        @if ($tab === 'buku-besar')
            @if ($book === null)
                <x-ui.card><x-ui.empty-state title="Pilih akun" description="Pilih akun untuk melihat buku besarnya." /></x-ui.card>
            @else
                @php($side = $account->normalSide())
                <div class="mb-6 grid gap-4 sm:grid-cols-2 2xl:grid-cols-4">
                    <x-ui.stat label="Saldo awal" :value="rupiah($side->present($book->opening))" icon="flag" :hint="'Per '.$book->start->translatedFormat('d M Y').' · saldo normal '.$side->label()" />
                    <x-ui.stat label="Mutasi debit" :value="rupiah($book->totalDebit())" icon="arrow-down-left" tone="teal" />
                    <x-ui.stat label="Mutasi kredit" :value="rupiah($book->totalCredit())" icon="arrow-up-right" tone="sky" />
                    @php($closing = $side->present($book->closing()))
                    <x-ui.stat label="Saldo akhir" :value="rupiah($closing)" icon="scale" :tone="$closing < 0 ? 'danger' : 'success'" :hint="$closing < 0 ? 'Saldo berlawanan dengan saldo normal, periksa jurnalnya' : 'Per '.$book->end->subDay()->translatedFormat('d M Y')" />
                </div>

                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
                        <div>
                            <h2 class="text-base font-extrabold text-primary-900">{{ $account->label() }}</h2>
                            <p class="text-xs text-muted">{{ $account->type->label() }} · saldo normal {{ $side->label() }}{{ $book->costCenter ? ' · pusat biaya '.$book->costCenter->label() : '' }}. Saldo berjalan dibaca menurut saldo normal.</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @php($query = array_filter(['periode' => $period, 'akun' => $account->id, 'pusat' => $book->costCenter?->id]))
                            <flux:button size="sm" icon="printer" :href="route('sim.finance.ledger.print', [$workspace, 'buku-besar', ...$query])" target="_blank">Cetak</flux:button>
                            <flux:button size="sm" icon="arrow-down-tray" :href="route('sim.finance.ledger.export', [$workspace, 'buku-besar', 'xlsx', ...$query])">Excel</flux:button>
                            <flux:button size="sm" variant="ghost" icon="arrow-down-tray" :href="route('sim.finance.ledger.export', [$workspace, 'buku-besar', 'csv', ...$query])">CSV</flux:button>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Tanggal</th><th class="px-4 py-2.5">No. jurnal</th><th class="px-4 py-2.5">Dokumen asal</th><th class="px-4 py-2.5">Keterangan</th><th class="px-4 py-2.5">Pusat biaya</th><th class="px-4 py-2.5 text-right">Debit</th><th class="px-4 py-2.5 text-right">Kredit</th><th class="px-5 py-2.5 text-right">Saldo</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                <tr class="bg-primary-50/50">
                                    <td class="whitespace-nowrap px-5 py-2.5 text-ink-2">{{ $book->start->translatedFormat('d M Y') }}</td>
                                    <td colspan="6" class="px-4 py-2.5 font-semibold text-ink">Saldo awal</td>
                                    <td class="whitespace-nowrap px-5 py-2.5 text-right font-semibold tabular-nums text-ink">{{ rupiah($side->present($book->opening)) }}</td>
                                </tr>
                                @forelse ($book->rows as $row)
                                    @php($sourceKey = \App\Simulation\Ledger\JournalSourceLinks::key($row->journal))
                                    @php($running = $side->present($row->balance))
                                    <tr wire:key="ledger-line-{{ $row->line->id }}">
                                        <td class="whitespace-nowrap px-5 py-2.5 text-ink-2">{{ $row->journal->journal_date->translatedFormat('d M Y') }}</td>
                                        <td class="whitespace-nowrap px-4 py-2.5"><a href="{{ route('sim.finance.journal', [$workspace, $row->journal->id]) }}" wire:navigate class="font-mono font-semibold text-primary hover:underline">{{ $row->journal->journal_number }}</a></td>
                                        <td class="whitespace-nowrap px-4 py-2.5">
                                            @if ($sourceKey && isset($sourceLinks[$sourceKey]))
                                                <a href="{{ $sourceLinks[$sourceKey] }}" wire:navigate class="font-mono text-primary hover:underline">{{ $row->journal->source_number }}</a>
                                            @else
                                                <span class="font-mono text-ink-2">{{ $row->journal->source_number ?? '–' }}</span>
                                            @endif
                                        </td>
                                        <td class="min-w-64 px-4 py-2.5 text-ink-2">{{ $row->journal->description }}</td>
                                        <td class="px-4 py-2.5 text-ink-2">{{ $row->line->costCenter?->code ?? '–' }}</td>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-ink">{{ (float) $row->line->debit > 0 ? rupiah($row->line->debit) : '' }}</td>
                                        <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums text-ink">{{ (float) $row->line->credit > 0 ? rupiah($row->line->credit) : '' }}</td>
                                        <td @class(['whitespace-nowrap px-5 py-2.5 text-right tabular-nums', 'text-danger-text' => $running < 0, 'text-ink' => $running >= 0])>{{ rupiah($running) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" class="px-5 py-6 text-center text-sm text-muted">Tidak ada mutasi terposting pada bulan ini.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot class="border-t-2 border-line bg-surface font-semibold">
                                <tr>
                                    <td colspan="5" class="px-5 py-2.5 text-right">Jumlah mutasi dan saldo akhir</td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums">{{ rupiah($book->totalDebit()) }}</td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-right tabular-nums">{{ rupiah($book->totalCredit()) }}</td>
                                    <td @class(['whitespace-nowrap px-5 py-2.5 text-right tabular-nums', 'text-danger-text' => $closing < 0])>{{ rupiah($closing) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </x-ui.card>
            @endif
        @else
            @php($balanced = $balance->isBalanced())
            <div class="mb-6 grid gap-4 sm:grid-cols-3">
                <x-ui.stat label="Jumlah saldo akhir debit" :value="rupiah($balance->totalClosingDebit())" icon="arrow-down-left" tone="teal" />
                <x-ui.stat label="Jumlah saldo akhir kredit" :value="rupiah($balance->totalClosingCredit())" icon="arrow-up-right" tone="sky" />
                <x-ui.stat label="Pemeriksaan" :value="$balanced ? 'Seimbang' : 'Tidak seimbang'" icon="scale" :tone="$balanced ? 'success' : 'danger'" :hint="$balanced ? 'Debit = kredit untuk saldo awal, mutasi, dan saldo akhir' : 'Ada jurnal yang tidak seimbang, laporkan ke dosen'" />
            </div>

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
                    <div>
                        <h2 class="text-base font-extrabold text-primary-900">Neraca saldo {{ $months[$period] ?? $period }}</h2>
                        <p class="text-xs text-muted">Hanya akun yang punya saldo atau mutasi. Klik kode akun untuk membuka buku besarnya. Jurnal yang masih usulan atau menunggu persetujuan belum dihitung.</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <flux:button size="sm" icon="printer" :href="route('sim.finance.ledger.print', [$workspace, 'neraca-saldo', 'periode' => $period])" target="_blank">Cetak</flux:button>
                        <flux:button size="sm" icon="arrow-down-tray" :href="route('sim.finance.ledger.export', [$workspace, 'neraca-saldo', 'xlsx', 'periode' => $period])">Excel</flux:button>
                        <flux:button size="sm" variant="ghost" icon="arrow-down-tray" :href="route('sim.finance.ledger.export', [$workspace, 'neraca-saldo', 'csv', 'periode' => $period])">CSV</flux:button>
                    </div>
                </div>
                @if ($balance->rows === [])
                    <x-ui.empty-state title="Belum ada saldo" description="Belum ada jurnal terposting sampai bulan ini." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-[13px]">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr>
                                    <th rowspan="2" class="px-3 py-2 pl-5 align-bottom">Kode</th>
                                    <th rowspan="2" class="px-3 py-2 align-bottom">Akun</th>
                                    <th colspan="2" class="border-l border-line px-3 py-2 text-center">Saldo awal</th>
                                    <th colspan="2" class="border-l border-line px-3 py-2 text-center">Mutasi</th>
                                    <th colspan="2" class="border-l border-line px-3 py-2 pr-5 text-center">Saldo akhir</th>
                                </tr>
                                <tr>
                                    @foreach (range(1, 3) as $group)
                                        <th class="border-l border-line px-3 py-2 text-right">Debit</th>
                                        <th @class(['px-3 py-2 text-right', 'pr-5' => $group === 3])>Kredit</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($balance->rows as $row)
                                    <tr wire:key="tb-{{ $row->account->id }}" @class(['bg-danger-bg/40' => $row->closingNormal() < 0])>
                                        <td class="whitespace-nowrap px-3 py-2.5 pl-5"><button type="button" wire:click="openAccount({{ $row->account->id }})" class="font-mono font-semibold text-primary hover:underline">{{ $row->account->code }}</button></td>
                                        <td class="min-w-52 px-3 py-2.5 text-ink">{{ $row->account->name }} <span class="text-xs text-muted">· {{ $row->account->type->label() }}</span>@if ($row->closingNormal() < 0)<div class="text-xs text-danger-text">Saldo berlawanan dengan saldo normal {{ $row->account->normalSide()->label() }}</div>@endif</td>
                                        @foreach ([$row->openingDebit(), $row->openingCredit(), $row->debit, $row->credit, $row->closingDebit(), $row->closingCredit()] as $i => $value)
                                            <td @class(['whitespace-nowrap px-3 py-2.5 text-right tabular-nums text-ink-2', 'border-l border-line' => $i % 2 === 0, 'pr-5' => $i === 5])>{{ $value > 0 ? rupiah($value) : '' }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-line bg-surface font-semibold">
                                <tr>
                                    <td colspan="2" class="px-3 py-2.5 pl-5 text-right">Jumlah</td>
                                    @foreach ([$balance->totalOpeningDebit(), $balance->totalOpeningCredit(), $balance->totalDebit(), $balance->totalCredit(), $balance->totalClosingDebit(), $balance->totalClosingCredit()] as $i => $value)
                                        <td @class(['whitespace-nowrap px-3 py-2.5 text-right tabular-nums', 'border-l border-line' => $i % 2 === 0, 'pr-5' => $i === 5])>{{ rupiah($value) }}</td>
                                    @endforeach
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        @endif
    @endif
</div>
