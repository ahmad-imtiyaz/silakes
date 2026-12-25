<div>
    <x-ui.page-header title="Pinjam Alat"
        description="Pinjam alat lab untuk praktik, tugas, atau kegiatan. Ajukan dulu, tunggu disetujui laboran, ambil di lab pada waktunya, lalu kembalikan sebelum batas waktu." />

    <div class="mb-6 grid gap-3 sm:grid-cols-3">
        @foreach ([['inbox-arrow-down', '1. Ajukan', 'Pilih alat, jumlah, waktu ambil, dan batas kembali.'], ['hand-raised', '2. Ambil di lab', 'Setelah berstatus Siap diambil, temui laboran.'], ['arrow-uturn-left', '3. Kembalikan', 'Tepat waktu dan dalam kondisi baik. Kerusakan akan dicatat.']] as [$icon, $title, $text])
            <div class="flex items-start gap-3 rounded-2xl border border-line bg-white p-4">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon :icon="$icon" class="size-5" /></span>
                <span><span class="block font-bold text-ink">{{ $title }}</span><span class="text-sm text-muted">{{ $text }}</span></span>
            </div>
        @endforeach
    </div>

    <h2 class="mb-3 text-lg font-extrabold text-primary-900">Peminjaman saya</h2>
    @if ($loans->isEmpty())
        <x-ui.card class="mb-8"><x-ui.empty-state image="kosong-alat" title="Belum ada peminjaman" description="Pilih alat di bawah lalu tekan Pinjam." /></x-ui.card>
    @else
        <div class="card mb-8 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr><th class="px-5 py-3">Alat</th><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Keperluan</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"><span class="sr-only">Aksi</span></th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($loans as $loan)
                        <tr wire:key="ln-{{ $loan->id }}">
                            <td class="px-5 py-3"><span class="font-semibold text-ink">{{ $loan->item->name }}</span><span class="block text-xs text-muted">{{ $loan->item->code }} · {{ $loan->quantity }} unit</span></td>
                            <td class="whitespace-nowrap px-5 py-3 text-ink-2">{{ $loan->starts_at->translatedFormat('d M H:i') }}<span class="block text-xs text-muted">kembali {{ $loan->due_at->translatedFormat('d M Y H:i') }}</span></td>
                            <td class="max-w-xs px-5 py-3 text-ink-2">{{ $loan->purpose }}</td>
                            <td class="px-5 py-3">
                                <div class="flex flex-wrap gap-1">
                                    <x-ui.chip :tone="$loan->status->color()" dot>{{ $loan->status->label() }}</x-ui.chip>
                                    @if ($loan->isOverdue())<x-ui.chip tone="danger">Terlambat</x-ui.chip>@endif
                                </div>
                                @if ($loan->decision_note)<span class="mt-1 block max-w-xs text-xs text-danger-text">{{ $loan->decision_note }}</span>@endif
                                @if ($loan->status === \App\Enums\LoanStatus::Returned)<span class="mt-1 block text-xs text-muted">{{ $loan->returned_at?->translatedFormat('d M Y H:i') }} · {{ $loan->return_condition?->label() }}</span>@endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                @can('cancel', $loan)
                                    <button type="button" wire:click="cancel({{ $loan->id }})" wire:confirm="Batalkan peminjaman ini?" class="inline-flex min-h-9 items-center rounded-lg px-3 text-sm font-semibold text-danger-text hover:bg-danger-bg">Batalkan</button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="-mt-4 mb-8">{{ $loans->links() }}</div>
    @endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-extrabold text-primary-900">Alat yang bisa dipinjam</h2>
        <div class="w-full sm:w-72">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama atau kode alat" aria-label="Cari alat" />
        </div>
    </div>

    <div wire:loading.delay.class="opacity-60" wire:target="search, gotoPage, nextPage, previousPage" class="transition-opacity">
        @if ($items->isEmpty())
            <x-ui.card><x-ui.empty-state image="kosong-alat" title="Alat tidak ditemukan" description="Ubah kata pencarian. Perabot dan bahan habis pakai memang tidak dipinjamkan." /></x-ui.card>
        @else
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($items as $item)
                    @php($free = $availableNow[$item->id] ?? 0)
                    <div wire:key="it-{{ $item->id }}" class="card card-hover flex flex-col p-5">
                        <div class="flex items-start justify-between gap-2">
                            <span class="rounded-md bg-primary-50 px-2 py-0.5 font-mono text-xs font-bold text-primary-700">{{ $item->code }}</span>
                            @if (! $item->canBeLent())
                                <x-ui.chip :tone="$item->condition->color()" dot>{{ $item->condition->label() }}</x-ui.chip>
                            @elseif ($free > 0)
                                <x-ui.chip tone="success" dot>Tersedia {{ $free }}/{{ $item->quantity }}</x-ui.chip>
                            @else
                                <x-ui.chip tone="gray">Sedang dipinjam semua</x-ui.chip>
                            @endif
                        </div>
                        <div class="mt-3 font-bold text-ink">{{ $item->name }}</div>
                        <div class="text-xs text-muted">{{ $item->unit?->code ?? 'Lab' }} · {{ $item->room?->name ?? 'Lokasi belum ditentukan' }}</div>
                        <p class="mt-2 line-clamp-2 flex-1 text-sm text-ink-2">{{ $item->specification }}</p>
                        <div class="mt-4">
                            @if ($item->canBeLent())
                                <flux:button size="sm" variant="primary" icon="hand-raised" wire:click="openLoanForm({{ $item->id }})">Pinjam</flux:button>
                            @else
                                <span class="text-xs text-muted">Belum bisa dipinjam.</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $items->links() }}</div>
        @endif
    </div>

    <flux:modal name="loan-form" class="w-full max-w-lg">
        <form wire:submit="submitLoan" class="space-y-4">
            <div>
                <flux:heading size="lg">Ajukan peminjaman</flux:heading>
                @if ($formItem)
                    <flux:text class="mt-1"><span class="font-mono font-semibold text-ink-2">{{ $formItem->code }}</span> · {{ $formItem->name }} ({{ $formItem->room?->name ?? 'lab' }})</flux:text>
                @endif
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <flux:input type="datetime-local" wire:model.live.debounce.500ms="loanStartsAt" label="Waktu ambil" required />
                <flux:input type="datetime-local" wire:model.live.debounce.500ms="loanDueAt" label="Batas kembali" required />
            </div>
            <div class="grid items-start gap-4 sm:grid-cols-[120px_minmax(0,1fr)]">
                <flux:input type="number" wire:model="loanQuantity" label="Jumlah" min="1" :max="$formItem?->quantity" required />
                <div class="pt-7 text-sm">
                    @if ($formAvailable === null)
                        <span class="text-muted">Isi waktu ambil dan batas kembali untuk melihat stok.</span>
                    @elseif ($formAvailable > 0)
                        <span class="text-success-text"><strong>{{ $formAvailable }} unit</strong> tersedia pada waktu itu.</span>
                    @else
                        <span class="text-danger-text">Tidak ada unit tersedia pada waktu itu. Coba waktu lain.</span>
                    @endif
                </div>
            </div>
            <flux:textarea wire:model="loanPurpose" label="Keperluan" rows="2" placeholder="mis. Praktik pengolahan data kelompok 2 di Area Komputer" required />
            <p class="text-xs text-muted">Paling lama {{ \App\Actions\Lab\RequestLoan::MAX_DAYS }} hari. Peminjam bertanggung jawab atas alat sampai dikembalikan.</p>
            <div class="flex justify-end gap-2">
                <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                <flux:button type="submit" variant="primary" icon="paper-airplane">Kirim permintaan</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
