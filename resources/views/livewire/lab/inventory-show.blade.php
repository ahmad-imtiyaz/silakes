<div>
    <x-ui.page-header :title="$item->name" :back="route($routePrefix.'.index')" back-label="Inventaris Alat"
        :description="$item->code.' · '.($item->unit ? $item->unit->code.' '.$item->unit->name : 'Tanpa unit')">
        <x-slot:actions>
            <flux:button variant="outline" icon="exclamation-triangle" wire:click="openDamageForm({{ $item->id }})">Catat kerusakan</flux:button>
            <flux:button variant="outline" icon="qr-code" :href="route($routePrefix.'.labels', ['alat' => $item->id])" target="_blank">Cetak label</flux:button>
            @if ($canManage)
                <flux:button variant="primary" icon="pencil-square" wire:click="openItemForm({{ $item->id }})">Ubah data</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($openDamages > 0)
        <a href="{{ route($routePrefix === 'lab.inventory' ? 'lab.damage' : 'admin.damage', ['cari' => $item->code]) }}" wire:navigate
            class="mb-5 flex items-center gap-3 rounded-2xl border border-warning/40 bg-warning-bg/70 px-4 py-3 text-sm text-warning-text hover:bg-warning-bg">
            <flux:icon.exclamation-triangle variant="mini" /> <span class="flex-1"><strong>{{ $openDamages }} laporan kerusakan</strong> untuk alat ini belum selesai ditangani.</span> <flux:icon.chevron-right variant="micro" />
        </a>
    @endif

    <div class="grid gap-6 lg:grid-cols-[300px_minmax(0,1fr)]">
        <div class="space-y-6">
            <x-ui.card padding="p-0" class="overflow-hidden">
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" alt="Foto {{ $item->name }}" class="aspect-[4/3] w-full object-cover" width="300" height="225">
                @else
                    <div class="grid aspect-[4/3] w-full place-items-center bg-surface">
                        <x-ui.image name="kosong-alat" alt="" class="h-28 w-40 object-contain" width="160" height="112" />
                    </div>
                @endif
                <div class="flex flex-wrap items-center gap-2 p-4">
                    @if ($canManage)
                        <label class="inline-flex min-h-9 cursor-pointer items-center gap-2 rounded-lg border border-line bg-white px-3 text-sm font-semibold text-ink-2 hover:bg-surface">
                            <flux:icon.camera variant="micro" /> {{ $photoUrl ? 'Ganti foto' : 'Unggah foto' }}
                            <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="sr-only">
                        </label>
                        @if ($photoUrl)
                            <button type="button" wire:click="removePhoto" wire:confirm="Hapus foto alat ini?" class="inline-flex min-h-9 items-center rounded-lg px-3 text-sm font-semibold text-danger-text hover:bg-danger-bg">Hapus</button>
                        @endif
                        <span wire:loading wire:target="photo" class="text-xs text-muted">Mengunggah…</span>
                    @else
                        <span class="text-xs text-muted">{{ $photoUrl ? 'Foto alat' : 'Belum ada foto' }}</span>
                    @endif
                    <flux:error name="photo" />
                </div>
            </x-ui.card>

            <x-ui.card>
                <div class="flex items-center gap-4">
                    <div class="size-[110px] shrink-0 rounded-lg border border-line bg-white p-1 [&>svg]:size-full">{!! $qr !!}</div>
                    <div class="min-w-0 text-sm">
                        <div class="font-mono text-lg font-extrabold text-ink">{{ $item->code }}</div>
                        <p class="mt-1 text-xs text-muted">Pindai untuk membuka kartu alat dan melapor kerusakan.</p>
                        <a href="{{ route('items.show', $item->code) }}" wire:navigate class="mt-2 inline-flex text-xs font-semibold text-primary hover:text-primary-700">Lihat kartu alat</a>
                    </div>
                </div>
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <div class="mb-3 flex items-center justify-between gap-3">
                    <h2 class="font-bold text-ink">Data inventaris</h2>
                    <x-ui.chip :tone="$item->condition->color()" dot>{{ $item->condition->label() }}</x-ui.chip>
                </div>
                <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-xs text-muted">Spesifikasi / fungsi</dt><dd class="text-ink">{{ $item->specification ?: '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Merek</dt><dd class="text-ink">{{ $item->brand ?: '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Jumlah</dt><dd class="text-ink">{{ $item->quantity }} unit</dd></div>
                    <div><dt class="text-xs text-muted">Lokasi</dt><dd class="text-ink">{{ $item->room?->name ?? 'Belum ditentukan' }}</dd></div>
                    <div><dt class="text-xs text-muted">Penanggung jawab</dt><dd class="text-ink">{{ $item->pic?->name ?? 'Belum ditentukan' }}</dd></div>
                    <div><dt class="text-xs text-muted">Tanggal perolehan</dt><dd class="text-ink">{{ $item->acquired_on?->translatedFormat('d M Y') ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Sumber dana</dt><dd class="text-ink">{{ $item->funding_source ?: '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Peminjaman</dt><dd class="text-ink">{{ $item->is_loanable ? ($item->canBeLent() ? $availableNow.' dari '.$item->quantity.' unit tersedia sekarang' : 'Belum bisa dipinjam ('.$item->condition->label().')') : 'Tidak dipinjamkan' }}</dd></div>
                </dl>
            </x-ui.card>

            @if ($activeLoans->isNotEmpty())
                <x-ui.card>
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="font-bold text-ink">Peminjaman berjalan</h2>
                        <a href="{{ route($routePrefix === 'lab.inventory' ? 'lab.loans' : 'admin.loans', ['cari' => $item->code, 'tab' => 'semua']) }}" wire:navigate class="text-xs font-semibold text-primary hover:text-primary-700">Buka Peminjaman</a>
                    </div>
                    @foreach ($activeLoans as $loan)
                        <div wire:key="al-{{ $loan->id }}" class="flex flex-wrap items-center gap-2 border-b border-line py-2 text-sm last:border-0">
                            <x-ui.chip :tone="$loan->status->color()" dot>{{ $loan->status->label() }}</x-ui.chip>
                            @if ($loan->isOverdue())<x-ui.chip tone="danger">Terlambat</x-ui.chip>@endif
                            <span class="text-ink">{{ $loan->borrower->name }} · {{ $loan->quantity }} unit</span>
                            <span class="ml-auto text-xs text-muted">{{ $loan->starts_at->translatedFormat('d M H:i') }} → {{ $loan->due_at->translatedFormat('d M H:i') }}</span>
                        </div>
                    @endforeach
                </x-ui.card>
            @endif

            <div class="grid gap-6 xl:grid-cols-2">
                <x-ui.card>
                    <h2 class="mb-3 font-bold text-ink">Laporan kerusakan</h2>
                    @forelse ($damages as $damage)
                        <div wire:key="dm-{{ $damage->id }}" class="border-b border-line py-2 text-sm last:border-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.chip :tone="$damage->status->color()" dot>{{ $damage->status->label() }}</x-ui.chip>
                                <span class="text-xs text-muted">{{ $damage->created_at->translatedFormat('d M Y') }} · {{ $damage->reporter->name }}</span>
                            </div>
                            <p class="mt-1 text-ink-2">{{ $damage->severity->shortLabel() }}, {{ $damage->quantity }} unit: {{ \Illuminate\Support\Str::limit($damage->description, 90) }}</p>
                        </div>
                    @empty
                        <p class="text-sm text-muted">Belum pernah dilaporkan rusak.</p>
                    @endforelse
                </x-ui.card>

                <x-ui.card>
                    <h2 class="mb-3 font-bold text-ink">Pemeliharaan</h2>
                    @foreach ($plans as $plan)
                        <div wire:key="pl-{{ $plan->id }}" class="mb-2 flex items-center justify-between gap-2 rounded-lg bg-surface px-3 py-2 text-sm">
                            <span class="min-w-0"><span class="block truncate font-semibold text-ink">{{ $plan->title }}</span><span class="text-xs text-muted">{{ $plan->frequency->label() }}</span></span>
                            <x-ui.chip :tone="match ($plan->dueState()) { 'overdue' => 'danger', 'soon' => 'warning', default => 'success' }">{{ $plan->next_due_on->translatedFormat('d M Y') }}</x-ui.chip>
                        </div>
                    @endforeach
                    @forelse ($logs as $log)
                        <div wire:key="lg-{{ $log->id }}" class="border-b border-line py-2 text-sm last:border-0">
                            <div class="flex flex-wrap items-center gap-2"><x-ui.chip :tone="$log->kind->color()">{{ $log->kind->label() }}</x-ui.chip><span class="text-xs text-muted">{{ $log->performed_on->translatedFormat('d M Y') }}</span></div>
                            <p class="mt-1 text-ink-2">{{ $log->title }}@if ($log->description): {{ \Illuminate\Support\Str::limit($log->description, 80) }}@endif</p>
                        </div>
                    @empty
                        @if ($plans->isEmpty())<p class="text-sm text-muted">Belum ada rencana atau catatan pemeliharaan.</p>@endif
                    @endforelse
                </x-ui.card>
            </div>

            <x-ui.card>
                <h2 class="mb-3 font-bold text-ink">Riwayat perubahan</h2>
                @forelse ($history as $entry)
                    <div wire:key="h-{{ $entry->id }}" class="flex gap-3 border-b border-line py-2 text-sm last:border-0">
                        <span class="w-32 shrink-0 text-xs text-muted">{{ $entry->created_at->translatedFormat('d M Y H:i') }}</span>
                        <span class="min-w-0 text-ink-2">{{ $entry->description }} <span class="text-xs text-muted">· {{ $entry->causer?->name ?? 'Sistem' }}</span>
                            @if ($entry->properties->get('reason'))<span class="block text-xs text-muted">Alasan: {{ $entry->properties->get('reason') }}</span>@endif
                        </span>
                    </div>
                @empty
                    <p class="text-sm text-muted">Belum ada perubahan tercatat. Data awal berasal dari daftar alat Panduan Bab IV.</p>
                @endforelse
            </x-ui.card>

            @if ($canManage)
                <x-ui.card class="border-danger/30">
                    <h2 class="font-bold text-danger-text">Hapus dari inventaris</h2>
                    <p class="mt-1 text-sm text-muted">Untuk alat yang hilang atau dihapusbukukan. Riwayat dan kodenya tetap tersimpan, kode tidak dipakai ulang.</p>
                    <form wire:submit="deleteItem" class="mt-3 flex flex-wrap items-start gap-3">
                        <div class="min-w-64 flex-1"><flux:input wire:model="reason" placeholder="Alasan, mis. rusak berat dan dihapusbukukan" aria-label="Alasan penghapusan" /></div>
                        <flux:button type="submit" variant="danger" icon="trash" wire:confirm="Hapus alat {{ $item->code }} dari inventaris?">Hapus alat</flux:button>
                    </form>
                </x-ui.card>
            @endif
        </div>
    </div>

    @if ($canManage)
        @include('livewire.lab._item-form')
    @endif
    @include('livewire.lab._damage-form')
</div>
