<div>
    <x-ui.page-header title="Jurnal" description="Transaksi dari modul lain (tagihan, kuitansi, tagihan pemasok, penyusutan, penghapusan aset) diusulkan menjadi jurnal berpasangan, diperiksa, lalu diposting ke buku besar. Transaksi tanpa dokumen di aplikasi dicatat dengan jurnal umum.">
        <x-slot:actions>
            @if ($ready && $canManage)
                <flux:button :variant="$tab === 'umum' ? 'primary' : 'outline'" icon="plus" :href="route('sim.finance.journal.create', $workspace)" wire:navigate>Susun jurnal umum</flux:button>
            @endif
            <flux:button variant="ghost" icon="book-open" :href="route('sim.finance.ledger', $workspace)" wire:navigate>Buku Besar</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (! $ready)
        <x-ui.card>
            <x-ui.empty-state title="Saldo awal jurnal belum ada" image="kosong-data"
                description="Ruang simulasi ini dimuat sebelum fitur jurnal ada, atau paket datanya tidak memakai jurnal berpasangan. Minta dosen mengarsipkan lalu me-reset ruang ini agar pemetaan akun dan jurnal saldo awal SA-0001 ikut dimuat." />
        </x-ui.card>
    @else
        <div class="mb-5 flex flex-wrap items-center gap-3">
            <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
                @foreach (\App\Livewire\Simulation\Finance\JournalIndex::TABS as $key => $label)
                    <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                        @class(['inline-flex min-h-9 items-center gap-2 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                        {{ $label }}
                        @if ($key === 'belum' && $proposedCount > 0)
                            <span @class(['rounded-full px-1.5 text-xs', 'bg-white/20' => $tab === $key, 'bg-sky-bg text-sky' => $tab !== $key])>{{ $proposedCount }} usulan</span>
                        @elseif ($key === 'umum' && $awaiting > 0)
                            <span @class(['rounded-full px-1.5 text-xs', 'bg-white/20' => $tab === $key, 'bg-warning-bg text-warning-text' => $tab !== $key])>{{ $awaiting }} menunggu</span>
                        @endif
                    </button>
                @endforeach
            </div>
            @unless ($canManage || $canApprove)
                <span class="text-xs text-muted">Mode lihat. Jurnal disusun Bagian Keuangan dan disetujui Pemberi Persetujuan.</span>
            @endunless
        </div>

        <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>

        @if ($tab === 'belum')
            <div class="mb-5 grid gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-800 md:grid-cols-3">
                <div><span class="font-bold">1. Usulkan.</span> Pilih dokumen sumber yang belum dijurnal. Debit dan kredit diambil dari pemetaan akun dan pemasangan akun layanan/barang.</div>
                <div><span class="font-bold">2. Periksa.</span> Cocokkan akun, pusat biaya, dan jumlahnya. Bila salah, hapus usulan, perbaiki pemetaan di <a href="{{ route('sim.finance.setup', [$workspace, 'tab' => 'pemetaan']) }}" wire:navigate class="font-semibold underline">Akun › Pemetaan jurnal</a>, lalu usulkan lagi.</div>
                <div><span class="font-bold">3. Posting.</span> Jurnal terposting mendapat nomor <span class="font-mono">JU-</span>, masuk buku besar, dan tidak bisa diubah lagi (koreksinya lewat jurnal balik).</div>
            </div>

            @if ($proposals->total() > 0)
                <x-ui.card padding="p-0" class="mb-6 overflow-hidden">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
                        <div>
                            <h2 class="text-base font-extrabold text-primary-900">Usulan menunggu posting</h2>
                            <p class="text-xs text-muted">{{ $proposals->total() }} usulan. Belum masuk buku besar sampai diposting.</p>
                        </div>
                        @if ($canManage)
                            <div class="flex flex-wrap gap-2">
                                <flux:button size="sm" variant="danger" icon="trash" wire:click="deleteProposals" wire:confirm="Hapus usulan yang dicentang? Dokumennya kembali ke daftar belum dijurnal.">Hapus terpilih</flux:button>
                                <flux:button size="sm" icon="check" wire:click="post">Posting terpilih</flux:button>
                                <flux:button size="sm" variant="primary" icon="check-badge" wire:click="postAll" wire:confirm="Posting semua {{ $proposals->total() }} usulan ke buku besar? Jurnal terposting tidak bisa diubah lagi.">Posting semua ({{ $proposals->total() }})</flux:button>
                            </div>
                        @endif
                    </div>
                    <ul class="divide-y divide-line">
                        @foreach ($proposals as $proposal)
                            <li wire:key="proposal-{{ $proposal->id }}" class="flex flex-wrap gap-4 px-5 py-3">
                                @if ($canManage)
                                    <input type="checkbox" wire:model="selectedProposals" value="{{ $proposal->id }}" class="mt-1 size-4 accent-primary" aria-label="Pilih usulan {{ $proposal->source_number }}">
                                @endif
                                <div class="min-w-56 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-sm font-semibold text-ink">{{ $proposal->source_number }}</span>
                                        <x-ui.chip tone="gray">{{ $proposal->source_type?->label() }}</x-ui.chip>
                                        @if ($proposal->is_late)<x-ui.chip tone="warning">Terlambat · dokumen {{ $proposal->source_date?->translatedFormat('d M Y') }}</x-ui.chip>@endif
                                    </div>
                                    <div class="mt-0.5 text-sm text-ink-2">{{ $proposal->description }}</div>
                                    <div class="text-xs text-muted">Tanggal jurnal {{ $proposal->journal_date->translatedFormat('d M Y') }}</div>
                                </div>
                                <table class="w-full max-w-xl text-xs">
                                    <tbody>
                                        @foreach ($proposal->lines as $line)
                                            <tr>
                                                <td @class(['py-0.5 pr-3 text-ink', 'pl-6' => (float) $line->credit > 0])>{{ $line->account->label() }}@if ($line->costCenter)<span class="text-muted"> · {{ $line->costCenter->code }}</span>@endif</td>
                                                <td class="whitespace-nowrap py-0.5 pr-3 text-right tabular-nums text-ink-2">{{ (float) $line->debit > 0 ? rupiah($line->debit) : '' }}</td>
                                                <td class="whitespace-nowrap py-0.5 text-right tabular-nums text-ink-2">{{ (float) $line->credit > 0 ? rupiah($line->credit) : '' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                <flux:button size="sm" variant="ghost" icon="arrow-top-right-on-square" :href="route('sim.finance.journal', [$workspace, $proposal->id])" wire:navigate aria-label="Buka usulan {{ $proposal->source_number }}" />
                            </li>
                        @endforeach
                    </ul>
                    @if ($proposals->hasPages())
                        <div class="border-t border-line px-5 py-3">{{ $proposals->links() }}</div>
                    @endif
                </x-ui.card>
            @endif

            @if ($problems !== [])
                <div class="mb-6 rounded-2xl border border-danger/30 bg-danger-bg p-4 text-sm text-danger-text" role="alert">
                    <div class="mb-1 font-semibold">Dokumen yang belum bisa diusulkan ({{ count($problems) }}):</div>
                    <ul class="list-disc space-y-0.5 pl-5">
                        @foreach ($problems as $problem)
                            <li>{{ $problem }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line px-5 py-3">
                    <div>
                        <h2 class="text-base font-extrabold text-primary-900">Dokumen sumber belum dijurnal</h2>
                        <p class="text-xs text-muted">{{ $allPending }} dokumen sejak saldo awal. Tanggal jurnal = tanggal dokumen; dokumen dari bulan yang sudah ditutup dijurnal di awal bulan terbuka berikutnya.</p>
                    </div>
                    <div class="flex flex-wrap items-end gap-2">
                        <flux:select wire:model.live="type" size="sm" label="Jenis dokumen" class="min-w-52">
                            <flux:select.option value="">Semua jenis</flux:select.option>
                            @foreach (\App\Enums\JournalSourceType::cases() as $option)
                                <flux:select.option value="{{ $option->value }}">{{ $option->label() }} ({{ $typeCounts[$option->value] }})</flux:select.option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model.live="month" size="sm" label="Bulan" class="min-w-40">
                            <flux:select.option value="">Semua bulan</flux:select.option>
                            @foreach ($months as $value => $label)
                                <flux:select.option value="{{ $value }}">{{ $label }} ({{ $monthCounts[$value] ?? 0 }})</flux:select.option>
                            @endforeach
                        </flux:select>
                        @if ($canManage && $documentTotal > 0)
                            <flux:button size="sm" icon="check" wire:click="propose">Usulkan terpilih</flux:button>
                            <flux:button size="sm" variant="primary" icon="sparkles" wire:click="proposeAll">Usulkan semua ({{ $documentTotal }})</flux:button>
                        @endif
                    </div>
                </div>
                @if ($documents->isEmpty())
                    <x-ui.empty-state title="Semua dokumen sudah dijurnal" image="kosong-data"
                        description="Tidak ada dokumen sumber yang menunggu untuk saringan ini. Dokumen baru muncul setelah tagihan difinalisasi, kuitansi dicatat, tagihan pemasok disetujui atau dibayar, penyusutan ditetapkan, atau penghapusan aset disetujui." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr>
                                    @if ($canManage)<th class="w-10 px-5 py-2.5"><span class="sr-only">Pilih</span></th>@endif
                                    <th class="px-4 py-2.5 first:pl-5">Tanggal</th>
                                    <th class="px-4 py-2.5">Dokumen</th>
                                    <th class="px-4 py-2.5">Keterangan</th>
                                    <th class="px-4 py-2.5 text-right">Jumlah</th>
                                    <th class="px-5 py-2.5"><span class="sr-only">Pratinjau</span></th>
                                </tr>
                            </thead>
                            @foreach ($documents as $document)
                                @php($preview = $previews[$document->key()])
                                <tbody x-data="{ open: false }" wire:key="doc-{{ $document->key() }}" class="border-t border-line">
                                    <tr>
                                        @if ($canManage)
                                            <td class="px-5 py-3 align-top"><input type="checkbox" wire:model="selectedDocs" value="{{ $document->key() }}" class="mt-0.5 size-4 accent-primary" aria-label="Pilih {{ $document->number }}"></td>
                                        @endif
                                        <td class="whitespace-nowrap px-4 py-3 align-top text-ink-2 first:pl-5">{{ $document->date->translatedFormat('d M Y') }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 align-top">
                                            @if (isset($sourceLinks[$document->key()]))
                                                <a href="{{ $sourceLinks[$document->key()] }}" wire:navigate class="font-mono font-semibold text-primary hover:underline">{{ $document->number }}</a>
                                            @else
                                                <span class="font-mono font-semibold text-ink">{{ $document->number }}</span>
                                            @endif
                                            <div class="text-xs text-muted">{{ $document->type->label() }} · {{ $document->type->module() }}</div>
                                        </td>
                                        <td class="px-4 py-3 align-top text-ink-2">
                                            {{ $document->description }}
                                            @if ($preview['error'])
                                                <div class="mt-1 flex items-start gap-1 text-xs text-danger-text"><flux:icon.exclamation-triangle class="size-4 shrink-0" /> {{ $preview['error'] }}</div>
                                            @endif
                                        </td>
                                        <td @class(['whitespace-nowrap px-4 py-3 text-right align-top font-semibold tabular-nums', 'text-danger-text' => $document->amount < 0, 'text-ink' => $document->amount >= 0])>{{ rupiah($document->amount) }}</td>
                                        <td class="px-5 py-3 text-right align-top">
                                            @if ($preview['lines'] !== [])
                                                <button type="button" x-on:click="open = ! open" class="inline-flex min-h-9 items-center gap-1 rounded-lg px-2 text-xs font-semibold text-primary hover:bg-primary-50" x-bind:aria-expanded="open">
                                                    <span x-text="open ? 'Tutup' : 'Debit-kredit'">Debit-kredit</span>
                                                    <flux:icon.chevron-down class="size-4 transition" x-bind:class="open && 'rotate-180'" />
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                    @if ($preview['lines'] !== [])
                                        <tr x-show="open" x-cloak>
                                            <td colspan="{{ $canManage ? 6 : 5 }}" class="bg-surface px-5 py-3">
                                                <div class="mb-1 text-xs font-semibold text-muted">Pratinjau usulan jurnal</div>
                                                <table class="w-full max-w-2xl text-xs">
                                                    <thead class="text-muted"><tr><th class="py-1 pr-3 text-left font-semibold">Akun</th><th class="py-1 pr-3 text-left font-semibold">Pusat biaya</th><th class="py-1 pr-3 text-right font-semibold">Debit</th><th class="py-1 text-right font-semibold">Kredit</th></tr></thead>
                                                    <tbody>
                                                        @foreach ($preview['lines'] as $line)
                                                            <tr class="border-t border-line">
                                                                <td @class(['py-1 pr-3 text-ink', 'pl-6' => $line->credit > 0])>{{ $accounts->get($line->accountId)?->label() }}</td>
                                                                <td class="py-1 pr-3 text-ink-2">{{ $line->costCenterId ? $centers->get($line->costCenterId)?->code : '–' }}</td>
                                                                <td class="whitespace-nowrap py-1 pr-3 text-right tabular-nums">{{ $line->debit > 0 ? rupiah($line->debit) : '' }}</td>
                                                                <td class="whitespace-nowrap py-1 text-right tabular-nums">{{ $line->credit > 0 ? rupiah($line->credit) : '' }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    @endif
                                </tbody>
                            @endforeach
                        </table>
                    </div>
                    @if ($documents->hasPages())
                        <div class="border-t border-line px-5 py-3">{{ $documents->links() }}</div>
                    @endif
                @endif
            </x-ui.card>
        @elseif ($tab === 'daftar')
            <div class="mb-4 flex flex-wrap items-end gap-2">
                <flux:select wire:model.live="period" size="sm" label="Bulan buku" class="min-w-40">
                    <flux:select.option value="">Semua bulan</flux:select.option>
                    @foreach ($months as $value => $label)
                        <flux:select.option value="{{ $value }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="kind" size="sm" label="Jenis jurnal" class="min-w-44">
                    <flux:select.option value="">Semua jenis</flux:select.option>
                    @foreach (\App\Enums\JournalKind::cases() as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="status" size="sm" label="Status" class="min-w-44">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach (\App\Enums\JournalStatus::cases() as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model.live.debounce.400ms="search" size="sm" icon="magnifying-glass" label="Cari" placeholder="No. jurnal, dokumen, keterangan" class="min-w-60" />
                @if ($period !== '')
                    <div class="ml-auto flex flex-wrap gap-2">
                        <flux:button size="sm" icon="printer" :href="route('sim.finance.ledger.print', [$workspace, 'buku-jurnal', 'periode' => $period])" target="_blank">Cetak buku jurnal</flux:button>
                        <flux:button size="sm" icon="arrow-down-tray" :href="route('sim.finance.ledger.export', [$workspace, 'buku-jurnal', 'xlsx', 'periode' => $period])">Excel</flux:button>
                        <flux:button size="sm" variant="ghost" icon="arrow-down-tray" :href="route('sim.finance.ledger.export', [$workspace, 'buku-jurnal', 'csv', 'periode' => $period])">CSV</flux:button>
                    </div>
                @endif
            </div>

            <x-ui.card padding="p-0" class="overflow-hidden">
                @if ($journals->isEmpty())
                    <x-ui.empty-state title="Tidak ada jurnal" image="kosong-data" description="Belum ada jurnal untuk saringan ini. Ganti bulan buku atau kosongkan pencarian." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Tanggal</th><th class="px-4 py-2.5">No. jurnal · jenis</th><th class="px-4 py-2.5">Dokumen asal</th><th class="px-4 py-2.5">Keterangan</th><th class="px-4 py-2.5 text-right">Jumlah</th><th class="px-5 py-2.5">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($journals as $journal)
                                    @php($sourceKey = \App\Simulation\Ledger\JournalSourceLinks::key($journal))
                                    <tr wire:key="journal-{{ $journal->id }}">
                                        <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $journal->journal_date->translatedFormat('d M Y') }}</td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            <a href="{{ route('sim.finance.journal', [$workspace, $journal->id]) }}" wire:navigate class="font-mono font-semibold text-primary hover:underline">{{ $journal->journal_number ?? $journal->label() }}</a>
                                            <div class="mt-1"><x-ui.chip :tone="$journal->kind->color()">{{ $journal->kind->label() }}</x-ui.chip></div>
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3">
                                            @if ($sourceKey && isset($sourceLinks[$sourceKey]))
                                                <a href="{{ $sourceLinks[$sourceKey] }}" wire:navigate class="font-mono text-primary hover:underline">{{ $journal->source_number }}</a>
                                            @else
                                                <span class="font-mono text-ink-2">{{ $journal->source_number ?? '–' }}</span>
                                            @endif
                                        </td>
                                        <td class="min-w-56 px-4 py-3 text-ink-2">{{ $journal->description }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-ink">{{ rupiah($journal->total_debit) }}</td>
                                        <td class="px-5 py-3">
                                            <div class="flex flex-wrap gap-1">
                                                <x-ui.chip :tone="$journal->status->color()" dot>{{ $journal->status->label() }}</x-ui.chip>
                                                @if ($journal->reversed_at)<x-ui.chip tone="warning">Dibalik</x-ui.chip>@endif
                                                @if ($journal->is_late)<x-ui.chip tone="warning">Terlambat</x-ui.chip>@endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if ($journals->hasPages())
                        <div class="border-t border-line px-5 py-3">{{ $journals->links() }}</div>
                    @endif
                @endif
            </x-ui.card>
        @else
            @if ($cases !== [])
                <div class="mb-6 grid gap-4 lg:grid-cols-2">
                    @foreach ($cases as $case)
                        @php($drafted = collect($caseJournals)->contains(fn ($note) => str_contains((string) $note, $case->document)))
                        <x-ui.card wire:key="case-{{ $case->key }}">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wide text-muted">Kasus latihan jurnal umum</div>
                                    <h2 class="mt-0.5 text-base font-extrabold text-primary-900">{{ $case->title }}</h2>
                                </div>
                                <x-ui.chip :tone="$drafted ? 'success' : 'gray'" dot>{{ $drafted ? 'Sudah disusun' : 'Belum disusun' }}</x-ui.chip>
                            </div>
                            <dl class="mt-3 grid grid-cols-3 gap-3 text-sm">
                                <div><dt class="text-xs text-muted">Dokumen (tiruan)</dt><dd class="font-mono font-semibold text-ink">{{ $case->document }}</dd></div>
                                <div><dt class="text-xs text-muted">Tanggal</dt><dd class="font-semibold text-ink">{{ $case->date->translatedFormat('d M Y') }}</dd></div>
                                <div><dt class="text-xs text-muted">Jumlah</dt><dd class="font-semibold text-ink">{{ rupiah($case->amount) }}</dd></div>
                            </dl>
                            <p class="mt-3 text-sm text-ink-2">{{ $case->note }}</p>
                            <p class="mt-2 text-xs text-muted">Tentukan sendiri akun debit, akun kredit, dan pusat biayanya.</p>
                            @if ($canManage && ! $drafted)
                                <div class="mt-3"><flux:button size="sm" variant="primary" icon="pencil-square" :href="route('sim.finance.journal.create', [$workspace, 'kasus' => $case->key])" wire:navigate>Susun dari kasus ini</flux:button></div>
                            @endif
                        </x-ui.card>
                    @endforeach
                </div>
            @endif

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">Jurnal umum & jurnal balik</h2>
                    <p class="text-xs text-muted">Disusun Bagian Keuangan, diajukan, lalu disetujui atau ditolak Pemberi Persetujuan. Disetujui = langsung terposting.</p>
                </div>
                @if ($generalJournals->isEmpty())
                    <x-ui.empty-state title="Belum ada jurnal umum" image="kosong-data" description="Jurnal umum dipakai untuk transaksi yang dokumennya tidak ada di aplikasi, mis. tagihan listrik. Jurnal balik dibuat dari halaman jurnal yang salah." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Tanggal</th><th class="px-4 py-2.5">No. jurnal</th><th class="px-4 py-2.5">Jenis</th><th class="px-4 py-2.5">Keterangan</th><th class="px-4 py-2.5 text-right">Jumlah</th><th class="px-4 py-2.5">Disusun</th><th class="px-5 py-2.5">Status</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($generalJournals as $journal)
                                    <tr wire:key="general-{{ $journal->id }}" @class(['bg-warning-bg/40' => $canApprove && $journal->status === \App\Enums\JournalStatus::Submitted])>
                                        <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $journal->journal_date->translatedFormat('d M Y') }}</td>
                                        <td class="whitespace-nowrap px-4 py-3"><a href="{{ route('sim.finance.journal', [$workspace, $journal->id]) }}" wire:navigate class="font-mono font-semibold text-primary hover:underline">{{ $journal->label() }}</a></td>
                                        <td class="px-4 py-3"><x-ui.chip :tone="$journal->kind->color()">{{ $journal->kind->label() }}</x-ui.chip></td>
                                        <td class="min-w-64 px-4 py-3 text-ink-2">{{ $journal->description }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right font-semibold tabular-nums text-ink">{{ rupiah($journal->total_debit) }}</td>
                                        <td class="px-4 py-3 text-xs text-ink-2">{{ $journal->preparer?->name ?? '–' }}</td>
                                        <td class="px-5 py-3">
                                            <div class="flex flex-wrap gap-1">
                                                <x-ui.chip :tone="$journal->status->color()" dot>{{ $journal->status->label() }}</x-ui.chip>
                                                @if ($canApprove && $journal->status === \App\Enums\JournalStatus::Submitted)<x-ui.chip tone="warning">Perlu keputusan</x-ui.chip>@endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        @endif
    @endif
</div>
