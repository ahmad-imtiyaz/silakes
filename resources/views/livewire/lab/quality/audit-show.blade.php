@php
    $final = $audit->isFinal();
@endphp
<div>
    <div class="mb-4">
        <a href="{{ route('admin.quality.audits') }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:underline"><flux:icon.arrow-left variant="micro" /> Audit Kelayakan</a>
    </div>
    <x-ui.page-header :title="'Audit Kelayakan '.$audit->number"
        :description="$audit->term?->name.' · '.$audit->audited_on->translatedFormat('d M Y').' · Auditor: '.$audit->auditor_name.($audit->scope ? ' · Lingkup: '.$audit->scope : '')">
        <x-slot:actions>
            <flux:button variant="outline" icon="printer" :href="route('admin.quality.audit.print', $audit)" target="_blank">Cetak Lampiran 1</flux:button>
            @unless ($final)
                <flux:button variant="ghost" icon="pencil-square" wire:click="openHeader">Ubah data audit</flux:button>
                <flux:button variant="primary" icon="lock-closed" wire:click="openFinalize">Finalkan audit</flux:button>
            @endunless
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.stat label="Kesesuaian" :value="$tally['percent'] === null ? '–' : angka($tally['percent'], 2).'%'" icon="chart-pie" hint="Sesuai ÷ (sesuai + belum)" />
        <x-ui.stat label="Sesuai" :value="$tally['conforming']" icon="check-circle" tone="success" />
        <x-ui.stat label="Belum sesuai" :value="$tally['nonconforming']" icon="x-circle" tone="danger" />
        <x-ui.stat label="N/A" :value="$tally['not_applicable']" icon="minus-circle" tone="sky" />
        <x-ui.stat label="Belum dinilai" :value="$tally['unrated']" icon="pencil" tone="warning" />
    </div>

    @if ($final)
        <x-ui.card class="mb-6">
            <div class="flex flex-wrap items-start gap-3">
                <x-ui.chip tone="success" dot>Final</x-ui.chip>
                <div class="min-w-0 flex-1 text-sm">
                    <p class="font-semibold text-ink">Kesimpulan audit</p>
                    <p class="text-ink-2">{{ $audit->conclusion }}</p>
                    <p class="mt-1 text-xs text-muted">Difinalkan {{ $audit->finalized_at?->translatedFormat('d M Y H.i') }} oleh {{ $audit->finalizer?->name ?? '–' }}.</p>
                </div>
                @if ($plans->isNotEmpty())
                    <flux:button size="sm" variant="outline" icon="clipboard-document-list" :href="route('admin.quality.actions', ['cari' => $audit->number])" wire:navigate>Lihat {{ $plans->count() }} RTL</flux:button>
                @endif
            </div>
        </x-ui.card>
    @endif

    <div class="space-y-6">
        @foreach ($groups as $aspect => $items)
            @php($aTally = $audit->tally($aspect))
            <x-ui.card padding="p-0">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">{{ $aspect }}. {{ $aspectTitle($aspect) }}</h2>
                    <span class="text-xs text-muted">{{ $aTally['conforming'] }} sesuai · {{ $aTally['nonconforming'] }} belum · {{ $aTally['not_applicable'] }} N/A{{ $aTally['unrated'] ? ' · '.$aTally['unrated'].' belum dinilai' : '' }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold text-muted">
                            <tr>
                                <th class="w-12 px-4 py-2">No.</th>
                                <th class="px-4 py-2">Butir penilaian</th>
                                <th class="px-4 py-2">Status</th>
                                <th class="px-4 py-2">Bukti</th>
                                <th class="px-4 py-2">Risiko</th>
                                <th class="px-4 py-2">Rekomendasi</th>
                                <th class="px-4 py-2"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($items as $item)
                                <tr wire:key="item-{{ $item->id }}" class="align-top">
                                    <td class="px-4 py-3 font-semibold text-muted">{{ $item->aspect }}{{ $item->position }}</td>
                                    <td class="min-w-56 px-4 py-3 font-semibold text-ink">{{ $item->item_text }}</td>
                                    <td class="px-4 py-3">
                                        @if ($item->status)<x-ui.chip :tone="$item->status->color()">{{ $item->status->label() }}</x-ui.chip>@else<span class="text-xs text-muted">Belum dinilai</span>@endif
                                    </td>
                                    <td class="min-w-48 px-4 py-3 text-ink-2">
                                        {{ $item->evidence ?? '–' }}
                                        @if ($item->file_path)
                                            <a href="{{ route('lab-quality.audit-file', $item) }}" target="_blank" class="mt-1 flex items-center gap-1 text-xs font-semibold text-primary-700 hover:underline"><flux:icon.paper-clip variant="micro" /> {{ $item->file_name }}</a>
                                        @endif
                                    </td>
                                    <td class="min-w-40 px-4 py-3 text-ink-2">{{ $item->risk ?? '–' }}</td>
                                    <td class="min-w-40 px-4 py-3 text-ink-2">
                                        {{ $item->recommendation ?? '–' }}
                                        @if ($plan = $plans->get($item->id))
                                            <a href="{{ route('admin.quality.actions', ['cari' => $plan->number]) }}" wire:navigate class="mt-1 block text-xs font-semibold text-primary-700 hover:underline">{{ $plan->number }} · {{ $plan->status->label() }}{{ $plan->pic ? ' · '.$plan->pic->name : ' · tanpa PIC' }}</a>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @unless ($final)
                                            <flux:button size="sm" :variant="$item->status ? 'ghost' : 'outline'" icon="pencil-square" wire:click="openItem({{ $item->id }})">{{ $item->status ? 'Ubah' : 'Nilai' }}</flux:button>
                                        @endunless
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
        @endforeach
    </div>

    @unless ($final)
        <flux:modal name="lab-audit-item" class="w-full max-w-xl">
            <form wire:submit="saveItem" class="space-y-4">
                <div>
                    <flux:heading size="lg">{{ $editing?->aspect }}{{ $editing?->position }}. {{ $editing?->item_text }}</flux:heading>
                    <flux:text class="mt-1">Bukti wajib diisi. Bila belum sesuai, tulis risiko dan rekomendasi: butir ini otomatis menjadi RTL saat audit difinalkan.</flux:text>
                </div>
                <div>
                    <flux:label>Status</flux:label>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach (\App\Enums\LabAuditItemStatus::cases() as $status)
                            <label class="flex min-h-9 cursor-pointer items-center gap-2 rounded-lg border px-3 text-sm font-semibold has-checked:border-primary has-checked:bg-primary-50 has-checked:text-primary-700 border-line text-ink-2">
                                <input type="radio" wire:model.live="iStatus" value="{{ $status->value }}" class="sr-only" /> {{ $status->label() }}
                            </label>
                        @endforeach
                    </div>
                    @error('iStatus')<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
                </div>
                <flux:textarea wire:model="iEvidence" label="Bukti" rows="2" placeholder="mis. Daftar inventaris U-03 per 10 Mar 2027, foto ruang" />
                @if ($iStatus === 'nonconforming')
                    <flux:textarea wire:model="iRisk" label="Risiko" rows="2" />
                    <flux:textarea wire:model="iRecommendation" label="Rekomendasi" rows="2" />
                @endif
                <div>
                    <flux:label for="i-file">Berkas bukti (PDF/JPG/PNG, opsional)</flux:label>
                    <input id="i-file" type="file" wire:model="iFile" accept="application/pdf,image/jpeg,image/png" class="mt-2 block w-full text-sm text-ink-2 file:mr-3 file:rounded-lg file:border-0 file:bg-primary-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-primary-700" />
                    @if ($editing?->file_name)<p class="mt-1 text-xs text-muted">Berkas saat ini: {{ $editing->file_name }}</p>@endif
                    @error('iFile')<p class="mt-1 text-xs text-danger-text">{{ $message }}</p>@enderror
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="lab-audit-header" class="w-full max-w-lg">
            <form wire:submit="saveHeader" class="space-y-4">
                <flux:heading size="lg">Ubah data audit</flux:heading>
                <flux:input type="date" wire:model="hAuditedOn" label="Tanggal audit" />
                <flux:input wire:model="hAuditorName" label="Auditor / tim auditor" />
                <flux:input wire:model="hScope" label="Lingkup audit" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="lab-audit-finalize" class="w-full max-w-lg">
            <form wire:submit="finalize" class="space-y-4">
                <flux:heading size="lg">Finalkan audit {{ $audit->number }}</flux:heading>
                <flux:text>Setelah final, penilaian tidak bisa diubah. {{ $tally['nonconforming'] }} butir belum sesuai akan dibuat menjadi RTL tanpa PIC; tetapkan PIC dan target di menu RTL Temuan.</flux:text>
                @if ($tally['unrated'] > 0)
                    <p class="rounded-lg bg-warning-bg px-3 py-2 text-sm text-warning-text">Masih ada {{ $tally['unrated'] }} butir yang belum dinilai.</p>
                @endif
                <flux:textarea wire:model="conclusion" label="Kesimpulan audit" rows="3" required />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Finalkan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endunless
</div>
