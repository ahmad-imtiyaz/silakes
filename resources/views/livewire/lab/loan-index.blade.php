@php
    $selectClass = 'h-10 w-full rounded-lg border border-line bg-white px-3 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200';
    $idOf = fn ($user) => $user->nim ?? $user->nidn;
@endphp
<div>
    <x-ui.page-header title="Peminjaman Alat"
        description="Permintaan pinjam dari mahasiswa dan dosen: setujui, serahkan alat, lalu terima kembali dan periksa kondisinya. Alat yang kembali rusak otomatis masuk Laporan Kerusakan.">
        @unless ($readOnly)
            <x-slot:actions>
                <flux:button variant="primary" icon="plus" wire:click="openDirect">Catat peminjaman langsung</flux:button>
            </x-slot:actions>
        @endunless
    </x-ui.page-header>

    @if ($readOnly)
        <div class="mb-5 flex items-center gap-3 rounded-2xl bg-primary-50 px-4 py-3 text-sm text-primary-700">
            <flux:icon.eye variant="mini" /> <span><strong>Mode lihat.</strong> Peminjaman dilayani laboran.</span>
        </div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Menunggu persetujuan" :value="$counts['requested'] ?? 0" icon="inbox-arrow-down" tone="warning" />
        <x-ui.stat label="Siap diambil" :value="$counts['approved'] ?? 0" icon="hand-raised" tone="sky" />
        <x-ui.stat label="Sedang dipinjam" :value="$counts['borrowed'] ?? 0" icon="arrow-right-start-on-rectangle" />
        <x-ui.stat label="Terlambat kembali" :value="$overdue" icon="clock" tone="danger" />
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (\App\Livewire\Lab\LoanIndex::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="setTab('{{ $key }}')"
                    @class(['rounded-lg px-4 py-2 text-sm font-semibold transition duration-150', 'bg-primary-50 text-primary-700' => $tab === $key, 'text-ink-2 hover:text-ink' => $tab !== $key])>
                    {{ $label }}
                    @php($badge = match ($key) { 'tindakan' => ($counts['requested'] ?? 0) + ($counts['approved'] ?? 0), 'dipinjam' => $overdue, default => 0 })
                    @if ($badge > 0)<span @class(['ml-1 rounded-full px-1.5 text-xs text-white', 'bg-warning' => $key === 'tindakan', 'bg-danger' => $key === 'dipinjam'])>{{ $badge }}</span>@endif
                </button>
            @endforeach
        </div>
        <div class="w-full sm:w-72">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari peminjam, NIM, atau alat" aria-label="Cari peminjaman" />
        </div>
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="setTab, search, gotoPage, nextPage, previousPage" class="transition-opacity">
        @if ($loans->isEmpty())
            <x-ui.card>
                <x-ui.empty-state image="kosong-alat" :title="$tab === 'tindakan' ? 'Tidak ada permintaan yang perlu diproses' : ($tab === 'dipinjam' ? 'Tidak ada alat yang sedang dipinjam' : 'Belum ada peminjaman')"
                    description="Mahasiswa dan dosen mengajukan lewat menu Pinjam Alat. Peminjaman di meja laboran bisa dicatat langsung." />
            </x-ui.card>
        @else
            <div class="card overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-3">Peminjam</th>
                            <th class="px-5 py-3">Alat</th>
                            <th class="px-5 py-3">Waktu</th>
                            <th class="px-5 py-3">Keperluan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($loans as $loan)
                            <tr wire:key="lo-{{ $loan->id }}" @class(['hover:bg-surface/60', 'bg-danger-bg/40' => $loan->isOverdue()])>
                                <td class="min-w-40 px-5 py-3"><span class="font-semibold text-ink">{{ $loan->borrower->name }}</span><span class="block font-mono text-xs text-muted">{{ $idOf($loan->borrower) ?? '–' }}</span></td>
                                <td class="min-w-40 px-5 py-3"><span class="font-semibold text-ink">{{ $loan->item->name }}</span><span class="block text-xs text-muted">{{ $loan->item->code }} · {{ $loan->quantity }} unit</span></td>
                                <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $loan->starts_at->translatedFormat('d M H:i') }}<span class="block text-xs text-muted">kembali {{ $loan->due_at->translatedFormat('d M H:i') }}</span></td>
                                <td class="px-5 py-3"><span class="line-clamp-2 max-w-xs text-ink-2">{{ $loan->purpose }}</span></td>
                                <td class="px-5 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        <x-ui.chip :tone="$loan->status->color()" dot>{{ $loan->status->label() }}</x-ui.chip>
                                        @if ($loan->isOverdue())<x-ui.chip tone="danger">Terlambat {{ $loan->due_at->diffForHumans(null, true) }}</x-ui.chip>@endif
                                        @if ($loan->damage_report_id)<x-ui.chip tone="warning">Kembali rusak</x-ui.chip>@endif
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <button type="button" wire:click="showDetail({{ $loan->id }})" class="inline-flex min-h-9 items-center gap-1.5 whitespace-nowrap rounded-lg px-3 text-sm font-semibold text-primary hover:bg-primary-50">
                                        {{ ! $readOnly && in_array($loan->status, \App\Enums\LoanStatus::active(), true) ? 'Proses' : 'Detail' }} <flux:icon.chevron-right variant="micro" />
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $loans->links() }}</div>
        @endif
    </div>

    <flux:modal name="loan-detail" class="w-full max-w-xl">
        @if ($detail)
            <div class="space-y-4">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.chip :tone="$detail->status->color()" dot>{{ $detail->status->label() }}</x-ui.chip>
                        @if ($detail->isOverdue())<x-ui.chip tone="danger">Terlambat</x-ui.chip>@endif
                    </div>
                    <flux:heading size="lg" class="mt-2">{{ $detail->item->name }} <span class="font-mono text-sm font-semibold text-muted">{{ $detail->item->code }}</span></flux:heading>
                </div>
                <dl class="grid grid-cols-[120px_minmax(0,1fr)] gap-x-3 gap-y-1.5 text-sm">
                    <dt class="text-muted">Peminjam</dt><dd class="text-ink">{{ $detail->borrower->name }} <span class="font-mono text-xs text-muted">{{ $idOf($detail->borrower) }}</span></dd>
                    <dt class="text-muted">Jumlah</dt><dd class="text-ink">{{ $detail->quantity }} dari {{ $detail->item->quantity }} unit</dd>
                    <dt class="text-muted">Waktu</dt><dd class="text-ink">{{ $detail->starts_at->translatedFormat('l, d M Y H:i') }} → {{ $detail->due_at->translatedFormat('d M Y H:i') }}</dd>
                    <dt class="text-muted">Keperluan</dt><dd class="text-ink">{{ $detail->purpose }}</dd>
                    <dt class="text-muted">Diajukan</dt><dd class="text-ink">{{ $detail->created_at->translatedFormat('d M Y H:i') }}</dd>
                    @if ($detail->decider)<dt class="text-muted">Diputuskan</dt><dd class="text-ink">{{ $detail->decider->name }}, {{ $detail->decided_at?->translatedFormat('d M Y H:i') }}</dd>@endif
                    @if ($detail->decision_note)<dt class="text-muted">Alasan ditolak</dt><dd class="text-danger-text">{{ $detail->decision_note }}</dd>@endif
                    @if ($detail->handedOverBy)<dt class="text-muted">Diserahkan</dt><dd class="text-ink">{{ $detail->handedOverBy->name }}, {{ $detail->handed_over_at?->translatedFormat('d M Y H:i') }}</dd>@endif
                    @if ($detail->receiver)
                        <dt class="text-muted">Diterima kembali</dt><dd class="text-ink">{{ $detail->receiver->name }}, {{ $detail->returned_at?->translatedFormat('d M Y H:i') }}{{ $detail->returned_at && $detail->returned_at->gt($detail->due_at) ? ' (terlambat)' : '' }}</dd>
                        <dt class="text-muted">Kondisi kembali</dt><dd><x-ui.chip :tone="$detail->return_condition?->color() ?? 'gray'" dot>{{ $detail->return_condition?->label() }}</x-ui.chip>@if ($detail->return_note)<span class="mt-1 block text-ink-2">{{ $detail->return_note }}</span>@endif</dd>
                    @endif
                </dl>

                @if ($detail->damage_report_id && ! $readOnly)
                    <a href="{{ route('lab.damage') }}" wire:navigate class="flex items-center gap-2 rounded-xl bg-warning-bg px-3 py-2 text-sm text-warning-text hover:underline"><flux:icon.exclamation-triangle variant="micro" /> Kerusakan sudah masuk Laporan Kerusakan. Buka untuk ditangani.</a>
                @endif

                @unless ($readOnly)
                    @if (in_array($detail->status, [\App\Enums\LoanStatus::Requested, \App\Enums\LoanStatus::Approved], true))
                        <div class="space-y-3 rounded-xl bg-surface p-4">
                            @if ($detailAvailable !== null)
                                <p @class(['text-sm', 'text-success-text' => $detailAvailable >= $detail->quantity, 'text-danger-text' => $detailAvailable < $detail->quantity])>
                                    Stok untuk waktu itu: <strong>{{ $detailAvailable }} unit</strong> tersedia{{ $detailAvailable < $detail->quantity ? ', kurang dari permintaan' : '' }}.
                                </p>
                            @elseif ($detail->due_at->isPast())
                                <p class="text-sm text-danger-text">Batas kembali sudah lewat. Tolak permintaan ini.</p>
                            @endif
                            <div class="flex flex-wrap gap-2">
                                @if ($detail->status === \App\Enums\LoanStatus::Requested)
                                    <flux:button variant="primary" icon="check" wire:click="approve">Setujui</flux:button>
                                    <flux:button variant="outline" icon="hand-raised" wire:click="handOver">Setujui & serahkan sekarang</flux:button>
                                @else
                                    <flux:button variant="primary" icon="hand-raised" wire:click="handOver">Serahkan alat</flux:button>
                                @endif
                            </div>
                            <div class="border-t border-line pt-3">
                                <flux:textarea wire:model="reason" label="Atau tolak dengan alasan" rows="2" placeholder="mis. Proyektor dipakai ujian hari itu, silakan pilih hari lain." />
                                <div class="mt-2"><flux:button size="sm" variant="danger" wire:click="reject">Tolak</flux:button></div>
                            </div>
                        </div>
                    @elseif ($detail->status === \App\Enums\LoanStatus::Borrowed)
                        <form wire:submit="receive" class="space-y-3 rounded-xl border border-line p-4">
                            <div class="font-bold text-ink">Terima kembali</div>
                            <div class="grid gap-2 sm:grid-cols-3">
                                @foreach ([\App\Enums\ItemCondition::Good, \App\Enums\ItemCondition::MinorDamage, \App\Enums\ItemCondition::MajorDamage] as $condition)
                                    <label @class(['flex cursor-pointer items-center gap-2 rounded-xl border p-3 text-sm', 'border-primary bg-primary-50' => $returnCondition === $condition->value, 'border-line hover:bg-surface' => $returnCondition !== $condition->value])>
                                        <input type="radio" wire:model.live="returnCondition" value="{{ $condition->value }}" class="accent-primary"> {{ $condition->label() }}
                                    </label>
                                @endforeach
                            </div>
                            <flux:error name="returnCondition" />
                            <flux:textarea wire:model="returnNote" :label="$returnCondition === 'good' ? 'Catatan (opsional)' : 'Jelaskan kerusakannya'" rows="2"
                                :placeholder="$returnCondition === 'good' ? 'mis. Lengkap dengan charger dan tas.' : 'mis. Layar retak di pojok kanan bawah.'" />
                            <div class="flex justify-end"><flux:button type="submit" variant="primary" icon="arrow-uturn-left">Terima kembali</flux:button></div>
                        </form>
                    @endif
                @endunless

                <div class="flex justify-end"><flux:modal.close><flux:button variant="outline">Tutup</flux:button></flux:modal.close></div>
            </div>
        @endif
    </flux:modal>

    @unless ($readOnly)
        <flux:modal name="loan-direct" class="w-full max-w-xl">
            <form wire:submit="saveDirect" class="space-y-4">
                <div>
                    <flux:heading size="lg">Catat peminjaman langsung</flux:heading>
                    <flux:text class="mt-1">Untuk peminjam yang datang langsung ke meja laboran. Alat dianggap diserahkan sekarang.</flux:text>
                </div>
                <div>
                    <flux:label>Peminjam</flux:label>
                    @if ($chosenBorrower)
                        <div class="mt-2 flex items-center justify-between gap-2 rounded-xl border border-primary bg-primary-50 px-3 py-2 text-sm">
                            <span><strong class="text-ink">{{ $chosenBorrower->name }}</strong> <span class="font-mono text-xs text-muted">{{ $idOf($chosenBorrower) }}</span></span>
                            <button type="button" wire:click="$set('directBorrowerId', '')" class="text-xs font-semibold text-primary hover:text-primary-700">Ganti</button>
                        </div>
                    @else
                        <div class="mt-2"><flux:input wire:model.live.debounce.300ms="borrowerSearch" icon="magnifying-glass" placeholder="Ketik nama, NIM, atau NIDN" aria-label="Cari peminjam" /></div>
                        @if ($borrowerResults->isNotEmpty())
                            <ul class="mt-2 divide-y divide-line rounded-xl border border-line">
                                @foreach ($borrowerResults as $person)
                                    <li wire:key="b-{{ $person->id }}"><button type="button" wire:click="chooseBorrower({{ $person->id }})" class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-surface"><span class="text-ink">{{ $person->name }}</span><span class="font-mono text-xs text-muted">{{ $idOf($person) }}</span></button></li>
                                @endforeach
                            </ul>
                        @elseif (mb_strlen(trim($borrowerSearch)) >= 2)
                            <p class="mt-2 text-xs text-muted">Tidak ada mahasiswa atau dosen yang cocok.</p>
                        @endif
                    @endif
                    <flux:error name="directBorrowerId" />
                </div>
                <div>
                    <flux:label for="direct-item">Alat</flux:label>
                    <select id="direct-item" wire:model="directItemId" class="mt-2 {{ $selectClass }}">
                        <option value="">Pilih alat</option>
                        @foreach ($loanableItems as $item)
                            <option value="{{ $item->id }}" @disabled(! $item->canBeLent())>{{ $item->code }} · {{ $item->name }} ({{ $item->quantity }} unit){{ $item->canBeLent() ? '' : ' · '.$item->condition->label() }}</option>
                        @endforeach
                    </select>
                    <flux:error name="directItemId" />
                </div>
                <div class="grid items-start gap-4 sm:grid-cols-[120px_minmax(0,1fr)]">
                    <flux:input type="number" wire:model="directQuantity" label="Jumlah" min="1" required />
                    <flux:input type="datetime-local" wire:model="directDueAt" label="Batas kembali" required />
                </div>
                <flux:input wire:model="directPurpose" label="Keperluan" placeholder="mis. Presentasi tugas di kelas B" required maxlength="255" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Catat & serahkan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endunless
</div>
