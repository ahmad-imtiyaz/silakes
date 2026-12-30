@php
    $selectClass = 'h-10 rounded-lg border border-line bg-white px-3 text-sm text-ink focus:outline-hidden focus:ring-2 focus:ring-primary-200';
@endphp
<div>
    <x-ui.page-header :title="$readOnly ? 'Dokumen Lab' : 'Dokumen Terkendali'"
        :description="$readOnly ? 'Pedoman, SK, uraian tugas, dan SOP laboratorium yang sedang berlaku. Unduh untuk dibaca atau dicetak.' : 'Daftar kendali dokumen pengelolaan lab (Panduan Bab 9.1 indikator 1): revisi, tanggal berlaku, tinjau ulang, dan PIC. Dokumen bertanda wajib menjadi dasar indikator ketersediaan dokumen.'">
        <x-slot:actions>
            @unless ($readOnly)
                <flux:button variant="outline" icon="printer" :href="route('admin.quality.documents.print')" target="_blank">Cetak daftar</flux:button>
                <flux:button variant="primary" icon="plus" wire:click="openForm">Tambah dokumen</flux:button>
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    @unless ($readOnly)
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Dokumen wajib berlaku" :value="$stats['required_active'].' / '.$stats['required']" icon="document-check" tone="success" hint="Indikator 1 · target 100%" />
            <x-ui.stat label="Belum ada berkas" :value="$stats['missing']" icon="document-minus" tone="danger" />
            <x-ui.stat label="Perlu ditinjau ulang" :value="$stats['review_due']" icon="arrow-path" tone="warning" />
            <x-ui.stat label="Ditinjau ≤ 30 hari" :value="$stats['soon']" icon="clock" tone="sky" />
        </div>
    @endunless

    <div class="mb-4 flex flex-wrap items-center gap-3">
        @unless ($readOnly)
            <select wire:model.live="filter" aria-label="Saring dokumen" class="{{ $selectClass }}">
                <option value="semua">Semua dokumen</option>
                <option value="wajib">Dokumen wajib</option>
                @foreach (\App\Enums\ControlledDocumentState::cases() as $state)
                    <option value="{{ $state->value }}">{{ $state->label() }}</option>
                @endforeach
            </select>
        @endunless
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari kode atau judul…" aria-label="Cari dokumen" class="{{ $selectClass }} w-64" />
    </div>

    @if ($documents->isEmpty())
        <x-ui.card>
            <x-ui.empty-state image="kosong-data" title="Belum ada dokumen" :description="$readOnly ? 'Kepala Lab belum mengunggah dokumen yang berlaku.' : 'Tambahkan pedoman, SK, uraian tugas, atau SOP lab.'" />
        </x-ui.card>
    @else
        <div class="card overflow-x-auto" wire:loading.delay.class="opacity-60" wire:target="filter, search">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Dokumen</th>
                        <th class="px-4 py-3">Rev.</th>
                        <th class="px-4 py-3">Berlaku</th>
                        <th class="px-4 py-3">Tinjau ulang</th>
                        <th class="px-4 py-3">Keadaan</th>
                        <th class="px-4 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @foreach ($documents as $doc)
                        @php($state = $doc->stateOn())
                        <tr wire:key="doc-{{ $doc->id }}" @class(['hover:bg-surface/60', 'opacity-60' => $doc->isWithdrawn()])>
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold text-primary-800">{{ $doc->code }}</td>
                            <td class="min-w-60 px-4 py-3">
                                <span class="font-semibold text-ink">{{ $doc->title }}</span>
                                <span class="mt-0.5 flex flex-wrap items-center gap-1.5 text-xs text-muted">
                                    <x-ui.chip :tone="$doc->type->color()">{{ $doc->type->label() }}</x-ui.chip>
                                    @if ($doc->is_required)<x-ui.chip tone="info">Wajib</x-ui.chip>@endif
                                    @if ($doc->owner)<span>PIC {{ $doc->owner->name }}</span>@endif
                                </span>
                            </td>
                            <td class="px-4 py-3 text-ink-2">{{ $doc->file_path ? $doc->revision : '–' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $doc->effective_on?->translatedFormat('d M Y') ?? '–' }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-ink-2">
                                {{ $doc->review_on?->translatedFormat('d M Y') ?? '–' }}
                                @if ($doc->reviewSoon())<span class="block text-xs text-warning-text">Segera ditinjau</span>@endif
                            </td>
                            <td class="px-4 py-3"><x-ui.chip :tone="$state->color()" dot>{{ $state->label() }}</x-ui.chip></td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1 whitespace-nowrap">
                                    @if ($doc->file_path)
                                        <flux:tooltip content="Unduh berkas"><flux:button size="sm" variant="ghost" icon="arrow-down-tray" aria-label="Unduh berkas" :href="route('lab-quality.document', $doc)" target="_blank" /></flux:tooltip>
                                    @endif
                                    <flux:tooltip content="Riwayat revisi"><flux:button size="sm" variant="ghost" icon="clock" aria-label="Riwayat revisi" wire:click="openHistory({{ $doc->id }})" /></flux:tooltip>
                                    @unless ($readOnly)
                                        <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openForm({{ $doc->id }})">{{ $doc->file_path ? 'Ubah' : 'Unggah' }}</flux:button>
                                        @if ($doc->isWithdrawn())
                                            <flux:tooltip content="Berlakukan kembali"><flux:button size="sm" variant="ghost" icon="arrow-uturn-left" aria-label="Berlakukan kembali" wire:click="restore({{ $doc->id }})" /></flux:tooltip>
                                        @else
                                            <flux:tooltip content="Cabut dokumen"><flux:button size="sm" variant="ghost" icon="no-symbol" aria-label="Cabut dokumen" wire:click="openWithdraw({{ $doc->id }})" /></flux:tooltip>
                                        @endif
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @unless ($readOnly)
        <flux:modal name="lab-document-form" class="w-full max-w-2xl">
            <form wire:submit="saveDocument" class="space-y-4">
                <div>
                    <flux:heading size="lg">{{ $docId ? 'Ubah dokumen '.$dCode : 'Tambah dokumen terkendali' }}</flux:heading>
                    <flux:text class="mt-1">Unggah berkas PDF untuk menerbitkan revisi baru. Berkas lama tetap tersimpan di riwayat revisi.</flux:text>
                </div>
                <div class="grid gap-4 sm:grid-cols-[180px_minmax(0,1fr)]">
                    <flux:input wire:model="dCode" label="Kode" required maxlength="40" />
                    <flux:input wire:model="dTitle" label="Judul dokumen" required maxlength="200" />
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <flux:label for="d-type">Jenis</flux:label>
                        <select id="d-type" wire:model="dType" class="mt-2 w-full {{ $selectClass }}">
                            @foreach (\App\Enums\ControlledDocumentType::cases() as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <flux:label for="d-owner">PIC dokumen</flux:label>
                        <select id="d-owner" wire:model="dOwnerId" class="mt-2 w-full {{ $selectClass }}">
                            <option value="">–</option>
                            @foreach ($owners as $owner)<option value="{{ $owner->id }}">{{ $owner->name }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <flux:checkbox wire:model="dRequired" label="Dokumen pengelolaan wajib (dihitung di indikator 1)" />
                <div class="rounded-xl border border-line p-4">
                    <p class="mb-3 text-sm font-semibold text-ink">{{ $editing?->file_path ? 'Revisi berlaku: Rev. '.$editing->revision.' · '.$editing->file_name : 'Belum ada berkas' }}</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:input type="date" wire:model="dEffectiveOn" label="Tanggal berlaku" />
                        <flux:input type="date" wire:model="dReviewOn" label="Tinjau ulang" description="Kosongkan: otomatis 1 tahun setelah berlaku." />
                    </div>
                    <div class="mt-4">
                        <flux:label for="d-file">Berkas PDF {{ $editing?->file_path ? '(revisi baru, opsional)' : '' }}</flux:label>
                        <input id="d-file" type="file" wire:model="dFile" accept="application/pdf" class="mt-2 block w-full text-sm text-ink-2 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-primary-700" />
                        <div wire:loading wire:target="dFile" class="mt-1 text-xs text-muted">Mengunggah…</div>
                        @error('dFile')<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
                    </div>
                    @if ($editing?->file_path)
                        <div class="mt-4"><flux:input wire:model="dChangeNote" label="Catatan perubahan revisi" maxlength="500" /></div>
                    @endif
                </div>
                <flux:textarea wire:model="dNotes" label="Catatan" rows="2" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="lab-document-withdraw" class="w-full max-w-md">
            <form wire:submit="withdraw" class="space-y-4">
                <flux:heading size="lg">Cabut dokumen {{ $withdrawing?->code }}</flux:heading>
                <flux:text>Dokumen yang dicabut tidak lagi dihitung berlaku dan disembunyikan dari laboran.</flux:text>
                <flux:textarea wire:model="withdrawReason" label="Alasan pencabutan" rows="2" required />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Cabut</flux:button>
                </div>
            </form>
        </flux:modal>
    @endunless

    <flux:modal name="lab-document-history" class="w-full max-w-2xl">
        <flux:heading size="lg">Riwayat revisi {{ $history?->code }}</flux:heading>
        <flux:text class="mt-1">{{ $history?->title }}</flux:text>
        @if ($history && $history->revisions->isNotEmpty())
            <ul class="mt-4 divide-y divide-line text-sm">
                @foreach ($history->revisions as $rev)
                    <li class="flex flex-wrap items-center justify-between gap-2 py-2">
                        <span><span class="font-semibold text-ink">Rev. {{ $rev->revision }}</span> · berlaku {{ $rev->effective_on->translatedFormat('d M Y') }}
                            <span class="block text-xs text-muted">{{ $rev->change_note ?? '–' }} · diunggah {{ $rev->uploader?->name ?? '–' }}, {{ $rev->created_at->translatedFormat('d M Y') }}</span></span>
                        <flux:button size="sm" variant="ghost" icon="arrow-down-tray" :href="route('lab-quality.revision', $rev)" target="_blank">{{ $rev->file_name }}</flux:button>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="mt-4 text-sm text-muted">Belum ada berkas yang diunggah.</p>
        @endif
    </flux:modal>
</div>
