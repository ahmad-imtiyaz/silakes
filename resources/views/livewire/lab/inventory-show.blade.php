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

            {{-- Panduan Bab VII 7.1: pengadaan disertai dokumen penerimaan dan pemeriksaan fungsi --}}
            <x-ui.card>
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 flex-1 basis-64">
                        <h2 class="font-bold text-ink">Dokumen pengadaan</h2>
                        <p class="mt-0.5 text-xs text-muted">Panduan Bab VII 7.1: setiap pengadaan disertai dokumen penerimaan dan berita acara pemeriksaan fungsi alat.</p>
                    </div>
                    @if ($canManage)
                        <flux:button size="sm" variant="outline" icon="arrow-up-tray" wire:click="openDocumentForm">Unggah dokumen</flux:button>
                    @endif
                </div>

                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach (\App\Enums\InventoryDocumentType::required() as $type)
                        @php($has = ! in_array($type, $missingDocuments, true))
                        <x-ui.chip :tone="$has ? 'success' : 'warning'" dot>{{ $type->shortLabel() }}: {{ $has ? 'ada' : 'belum ada' }}</x-ui.chip>
                    @endforeach
                </div>

                @if ($documents->isEmpty())
                    <div class="mt-3 flex items-center gap-3 rounded-xl border border-dashed border-line bg-surface px-4 py-3 text-sm text-ink-2">
                        <flux:icon.document-text class="size-6 shrink-0 text-primary-300" />
                        <p>Belum ada dokumen. {{ $canManage ? 'Unggah hasil pindaian dokumen penerimaan dan berita acara pemeriksaan fungsi (PDF/JPG/PNG, maks. 5 MB).' : 'Laboran mengunggah dokumen penerimaan dan pemeriksaan fungsi di sini.' }}</p>
                    </div>
                @else
                    <ul class="mt-3 divide-y divide-line">
                        @foreach ($documents as $document)
                            <li wire:key="doc-{{ $document->id }}" class="flex flex-wrap items-center gap-3 py-2.5">
                                <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-primary-50 text-primary-600">
                                    @if ($document->isImage())<flux:icon.photo variant="mini" />@else<flux:icon.document-text variant="mini" />@endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ route('inventory.documents.show', $document) }}" target="_blank" class="font-semibold text-ink hover:text-primary-700">{{ $document->title }}</a>
                                    <p class="text-xs text-muted">
                                        <x-ui.chip :tone="$document->type->color()" class="mr-1">{{ $document->type->shortLabel() }}</x-ui.chip>
                                        {{ collect([$document->document_number ? 'No. '.$document->document_number : null, $document->document_date?->translatedFormat('d M Y'), $document->sizeLabel(), 'diunggah '.($document->uploader?->name ?? '–')])->filter()->implode(' · ') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-1">
                                    <flux:button size="xs" variant="ghost" icon="arrow-top-right-on-square" :href="route('inventory.documents.show', $document)" target="_blank">Buka</flux:button>
                                    @if ($canManage)
                                        <flux:button size="xs" variant="ghost" icon="trash" wire:click="confirmRemoveDocument({{ $document->id }})" aria-label="Hapus dokumen {{ $document->title }}" />
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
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

        <flux:modal name="document-form" class="w-full max-w-lg">
            <form wire:submit="addDocument" class="space-y-4">
                <div>
                    <flux:heading size="lg">Unggah dokumen pengadaan</flux:heading>
                    <flux:text class="mt-1">{{ $item->code }} · {{ $item->name }}. Berkas PDF, JPG, atau PNG, paling besar 5 MB. Hanya laboran dan Kepala Lab yang bisa membukanya.</flux:text>
                </div>
                <flux:select wire:model="docType" label="Jenis dokumen">
                    @foreach (\App\Enums\InventoryDocumentType::cases() as $type)
                        <flux:select.option :value="$type->value">{{ $type->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model="docTitle" label="Judul dokumen" placeholder="mis. BAST pengadaan komputer 2026" />
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="docNumber" label="Nomor dokumen (opsional)" placeholder="mis. 012/BAST/LAB/2026" />
                    <flux:input wire:model="docDate" type="date" label="Tanggal dokumen (opsional)" max="{{ now()->toDateString() }}" />
                </div>
                <div>
                    <label class="text-sm font-medium text-ink" for="doc-file">Berkas</label>
                    <input id="doc-file" type="file" wire:model="docFile" accept="application/pdf,image/jpeg,image/png"
                        class="mt-1.5 block w-full rounded-lg border border-line bg-white text-sm text-ink-2 file:mr-3 file:min-h-9 file:border-0 file:bg-primary-50 file:px-3 file:font-semibold file:text-primary-700">
                    <span wire:loading wire:target="docFile" class="mt-1 block text-xs text-muted">Mengunggah berkas…</span>
                    <flux:error name="docFile" />
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="arrow-up-tray" wire:loading.attr="disabled" wire:target="docFile,addDocument">Simpan dokumen</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="document-remove" class="w-full max-w-md">
            <form wire:submit="removeDocument" class="space-y-4">
                <div>
                    <flux:heading size="lg">Hapus dokumen?</flux:heading>
                    <flux:text class="mt-1">Berkas dihapus dari penyimpanan. Alasan penghapusan tercatat di riwayat perubahan alat.</flux:text>
                </div>
                <flux:input wire:model="documentReason" label="Alasan" placeholder="mis. salah unggah, berkas milik alat lain" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger" icon="trash">Hapus dokumen</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
    @include('livewire.lab._damage-form')
</div>
