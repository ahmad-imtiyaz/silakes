<div>
    <x-ui.page-header :title="$import->import_number.' · '.($import->isFinal() ? 'Impor final' : 'Pemeriksaan awal')" :back="route('sim.imports.index', $workspace)" back-label="Daftar impor"
        :description="$import->template->label().' · periode '.$import->periodLabel()">
        <x-slot:actions>
            @if ($canSeeRows)
                <flux:button icon="arrow-down-tray" :href="route('sim.imports.errors', [$workspace, $import->id])">Daftar kesalahan (.xlsx)</flux:button>
            @endif
            @if ($canImport)
                <flux:button icon="arrow-path" wire:click="recheck" wire:loading.attr="disabled" wire:target="recheck">Periksa ulang</flux:button>
                <flux:modal.trigger name="delete"><flux:button variant="ghost" icon="trash">Hapus impor</flux:button></flux:modal.trigger>
            @endif
            @if ($canRecap)
                <flux:button variant="primary" icon="table-cells" :href="route('sim.reports.recap', [$workspace, 'sumber' => $import->id, 'periode' => 'kustom', 'dari' => $import->period_start->toDateString(), 'sampai' => $import->period_end->toDateString()])" wire:navigate>Olah di Rekap & Indikator</flux:button>
            @endif
            @if ($canVerify)
                <flux:modal.trigger name="finalize">
                    <flux:button variant="primary" icon="check-badge" :disabled="$counts['rejected'] > 0">Finalisasi</flux:button>
                </flux:modal.trigger>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    {{-- Status impor --}}
    @if ($import->isFinal())
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-success/30 bg-success-bg p-4 text-sm text-success-text" role="status">
            <flux:icon.lock-closed class="mt-0.5 size-5 shrink-0" />
            <div><strong>Final</strong> sejak {{ $import->finalized_at?->translatedFormat('d M Y H:i') }} oleh {{ $import->finalizer?->name ?? '–' }}. Data impor ini terkunci: tidak bisa dikoreksi atau dihapus. Bila ada perbaikan, buat impor baru.</div>
        </div>
    @elseif ($counts['rejected'] > 0)
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-warning/30 bg-warning-bg p-4 text-sm text-warning-text" role="status">
            <flux:icon.exclamation-triangle class="mt-0.5 size-5 shrink-0" />
            <div>Masih ada <strong>{{ $counts['rejected'] }} baris gagal</strong>. Operator Data mengoreksi baris itu (dengan alasan) atau membuangnya bila memang tidak dipakai. Setelah tidak ada baris gagal, Analis memfinalisasi impor.</div>
        </div>
    @else
        <div class="mb-5 flex items-start gap-3 rounded-2xl border border-primary-200 bg-primary-50 p-4 text-sm text-primary-700" role="status">
            <flux:icon.check-circle class="mt-0.5 size-5 shrink-0" />
            <div>Tidak ada baris gagal. Analis bisa memeriksa hasil koreksi lalu <strong>memfinalisasi</strong> impor ini.</div>
        </div>
    @endif

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.stat label="Total baris" :value="number_format($counts['total'], 0, ',', '.')" icon="table-cells" :hint="'Dipakai: '.number_format($counts['usable'], 0, ',', '.')" />
        <x-ui.stat label="Diterima" :value="number_format($counts['accepted'], 0, ',', '.')" icon="check-circle" tone="success" />
        <x-ui.stat label="Gagal" :value="number_format($counts['rejected'], 0, ',', '.')" icon="x-circle" tone="danger" />
        <x-ui.stat label="Dikoreksi" :value="number_format($counts['corrected'], 0, ',', '.')" icon="pencil-square" />
        <x-ui.stat label="Dibuang" :value="number_format($counts['excluded'], 0, ',', '.')" icon="archive-box-x-mark" tone="sky" />
    </div>

    <x-ui.card class="mb-6">
        <dl class="grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <div><dt class="text-xs text-muted">Berkas</dt><dd class="break-all font-semibold text-ink">{{ $import->original_filename }}</dd></div>
            <div><dt class="text-xs text-muted">Periode laporan</dt><dd class="font-semibold text-ink">{{ $import->periodLabel() }}</dd></div>
            <div><dt class="text-xs text-muted">Diunggah</dt><dd class="text-ink">{{ $import->created_at->translatedFormat('d M Y H:i') }} · {{ $import->uploader?->name ?? '–' }}
                @if ($uploaderRole)<span class="text-muted">({{ $uploaderRole->label() }})</span>@endif</dd></div>
            <div><dt class="text-xs text-muted">Status</dt><dd><x-ui.chip :tone="$import->status->color()" dot>{{ $import->status->label() }}</x-ui.chip></dd></div>
        </dl>
        @if ($errorKinds !== [])
            <div class="mt-4 border-t border-line pt-4">
                <div class="text-xs font-semibold text-muted">Kesalahan yang ditemukan saat diunggah (jumlah baris)</div>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    @foreach ($errorKinds as $label => $total)
                        <x-ui.chip tone="danger">{{ $label }}: {{ $total }}</x-ui.chip>
                    @endforeach
                </div>
            </div>
        @endif
    </x-ui.card>

    @if (! $canSeeRows)
        <x-ui.card>
            <x-ui.empty-state title="Pimpinan melihat angka agregat" description="Baris data tingkat pasien hanya dibuka Operator Data dan Analis. Jumlah per status di atas sudah cukup untuk memantau mutu data impor." image="kosong-data" />
        </x-ui.card>
    @else
        <div class="mb-4 inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (\App\Livewire\Simulation\Imports\ImportShow::TABS as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                    {{ $label }}
                    <span class="ml-1 text-xs opacity-80">{{ match ($key) { 'gagal' => $counts['rejected'], 'diubah' => $counts['corrected'] + $counts['excluded'], default => $counts['total'] } }}</span>
                </button>
            @endforeach
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($rows->isEmpty())
                <x-ui.empty-state :title="$tab === 'gagal' ? 'Tidak ada baris gagal' : 'Belum ada baris di sini'"
                    :description="$tab === 'gagal' ? 'Semua baris lolos pemeriksaan atau sudah dikoreksi. Lihat tab “Semua baris” untuk memeriksa hasilnya.' : 'Baris yang dikoreksi atau dibuang akan tampil di tab ini beserta alasannya.'" />
            @else
                {{-- relative: teks sr-only (posisi absolut) tidak ikut melebarkan halaman --}}
                <div class="relative overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold text-muted">
                            <tr>
                                <th class="px-3 py-2.5 whitespace-nowrap">Baris</th>
                                <th class="px-3 py-2.5">Status</th>
                                @foreach ($columns as $column)
                                    <th class="px-3 py-2.5 whitespace-nowrap">{{ $column->label }}@if ($column->required)<span class="text-danger" aria-hidden="true">*</span>@endif
                                        <div class="font-mono text-[10px] font-normal text-muted">{{ $column->key }}</div></th>
                                @endforeach
                                <th class="sticky right-0 border-l border-line bg-surface px-3 py-2.5"><span class="sr-only">Tindakan</span></th>
                            </tr>
                        </thead>
                        @foreach ($rows as $row)
                            @php($excluded = $row->status === \App\Enums\ImportRowStatus::Excluded)
                            <tbody wire:key="row-{{ $row->id }}" @class(['border-t border-line', 'bg-zinc-50 text-muted' => $excluded, 'bg-white' => ! $excluded])>
                                <tr>
                                    <td class="px-3 py-2 align-top font-mono font-semibold text-ink">{{ $row->row_number }}</td>
                                    <td class="px-3 py-2 align-top"><x-ui.chip :tone="$row->status->color()" dot>{{ $row->status->label() }}</x-ui.chip></td>
                                    @foreach ($columns as $column)
                                        @php($value = (string) ($row->data[$column->key] ?? ''))
                                        @php($cellErrors = $row->errorsFor($column->key))
                                        @php($changed = $row->isChanged($column->key))
                                        <td @class(['px-3 py-2 align-top whitespace-nowrap', 'bg-danger-bg font-semibold text-danger-text' => $cellErrors !== [], 'bg-primary-50 text-primary-800' => $cellErrors === [] && $changed, 'text-ink-2' => $cellErrors === [] && ! $changed])
                                            @if ($cellErrors !== []) title="{{ implode(' ', $cellErrors) }}" @endif>
                                            {{ $value === '' ? '–' : $value }}
                                            @if ($changed)
                                                <div class="text-[11px] font-normal text-muted"><span class="sr-only">Isi asli: </span><span class="line-through">{{ ($row->original_data[$column->key] ?? '') === '' ? '(kosong)' : $row->original_data[$column->key] }}</span></div>
                                            @endif
                                        </td>
                                    @endforeach
                                    {{-- Kolom tindakan menempel di kanan agar tombol Koreksi terlihat tanpa menggeser tabel. --}}
                                    <td @class(['sticky right-0 border-l border-line px-3 py-2 align-top text-right whitespace-nowrap', 'bg-zinc-50' => $excluded, 'bg-white' => ! $excluded])>
                                        @if ($canImport)
                                            @if ($excluded)
                                                <flux:button size="sm" variant="ghost" icon="arrow-uturn-left" wire:click="restore({{ $row->id }})">Kembalikan</flux:button>
                                            @else
                                                <flux:button size="sm" :variant="$row->status === \App\Enums\ImportRowStatus::Rejected ? 'primary' : 'ghost'" icon="pencil-square" wire:click="openCorrection({{ $row->id }})">Koreksi</flux:button>
                                                <flux:button size="sm" variant="ghost" icon="archive-box-x-mark" wire:click="openExclude({{ $row->id }})" aria-label="Buang baris {{ $row->row_number }}" />
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                                @if ($row->errors || $row->correction_note || $row->exclusion_note)
                                    <tr>
                                        <td></td>
                                        <td colspan="{{ count($columns) + 1 }}" class="px-3 pb-3 text-xs">
                                            <ul class="space-y-1">
                                                @foreach ($row->errors ?? [] as $error)
                                                    <li class="flex items-start gap-2 text-danger-text">
                                                        <x-ui.chip tone="danger">{{ \App\Enums\ImportErrorKind::tryFrom($error['kind'])?->label() ?? $error['kind'] }}</x-ui.chip>
                                                        <span>{{ $error['message'] }}</span>
                                                    </li>
                                                @endforeach
                                                @if ($row->correction_note)
                                                    <li class="text-ink-2"><strong>Alasan koreksi:</strong> {{ $row->correction_note }} <span class="text-muted">· {{ $row->corrector?->name ?? '–' }}, {{ $row->corrected_at?->translatedFormat('d M Y H:i') }}</span></li>
                                                @endif
                                                @if ($row->exclusion_note)
                                                    <li class="text-ink-2"><strong>Alasan dibuang:</strong> {{ $row->exclusion_note }}</li>
                                                @endif
                                            </ul>
                                        </td>
                                        <td @class(['sticky right-0 border-l border-line', 'bg-zinc-50' => $excluded, 'bg-white' => ! $excluded])></td>
                                    </tr>
                                @endif
                            </tbody>
                        @endforeach
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $rows->links() }}</div>
            @endif
        </x-ui.card>
        <p class="mt-2 text-xs text-muted">Nomor baris sama dengan nomor baris di berkas Excel. <span class="rounded bg-danger-bg px-1 text-danger-text">Merah</span> = sel yang salah, <span class="rounded bg-primary-50 px-1 text-primary-800">ungu</span> = sel yang dikoreksi (isi aslinya dicoret di bawahnya).</p>
    @endif

    {{-- Koreksi baris --}}
    @if ($canImport)
        <flux:modal name="correct" class="w-full max-w-2xl">
            @if ($editing)
                <form wire:submit="saveCorrection" class="space-y-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-primary-900">Koreksi baris {{ $editing->row_number }}</h2>
                        <p class="text-sm text-muted">Isi asli dari berkas tetap disimpan. Setelah disimpan, baris ini diperiksa ulang.</p>
                    </div>
                    @if ($editing->errors)
                        <ul class="space-y-1 rounded-xl bg-danger-bg p-3 text-sm text-danger-text">
                            @foreach ($editing->errors as $error)
                                <li>• {{ $error['message'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($columns as $column)
                            @php($cellErrors = $editing->errorsFor($column->key))
                            <div wire:key="field-{{ $column->key }}" @class(['rounded-xl p-2', 'bg-danger-bg/60 ring-2 ring-danger/30' => $cellErrors !== []])>
                                <flux:input wire:model="values.{{ $column->key }}" :label="$column->label.($column->required ? ' *' : '')" :description="$column->format" />
                                @foreach ($cellErrors as $message)
                                    <p class="mt-1 text-xs font-semibold text-danger-text">{{ $message }}</p>
                                @endforeach
                                @if ($editing->isChanged($column->key))
                                    <p class="mt-1 text-xs text-muted">Isi asli: {{ ($editing->original_data[$column->key] ?? '') === '' ? '(kosong)' : $editing->original_data[$column->key] }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <flux:textarea wire:model="reason" label="Alasan koreksi" rows="2" placeholder="mis. Kode diagnosis salah ketik, disesuaikan dengan register poli" />
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <a href="{{ route('sim.imports.dictionary', $workspace) }}" target="_blank" class="text-sm font-medium text-primary hover:text-primary-700">Buka Kamus Data ↗</a>
                        <div class="flex gap-2">
                            <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                            <flux:button type="submit" variant="primary">Simpan koreksi</flux:button>
                        </div>
                    </div>
                </form>
            @endif
        </flux:modal>

        <flux:modal name="exclude" class="w-full max-w-md">
            <form wire:submit="saveExclude" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Buang baris {{ $editing?->row_number }}</h2>
                    <p class="text-sm text-muted">Baris yang dibuang tidak ikut diolah, tetapi tetap tersimpan dan bisa dikembalikan selama impor belum final. Pakai untuk baris yang memang tidak seharusnya ada, mis. salinan baris lain.</p>
                </div>
                <flux:textarea wire:model="reason" label="Alasan dibuang" rows="2" placeholder="mis. Salinan baris 9 (kunjungan tercatat dua kali)" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Buang baris</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="delete" class="w-full max-w-md">
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Hapus {{ $import->import_number }}?</h2>
                    <p class="text-sm text-muted">Semua {{ $counts['total'] }} baris beserta koreksinya ikut terhapus. Penghapusan tercatat di jejak aktivitas. Impor yang sudah final tidak bisa dihapus.</p>
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button variant="danger" icon="trash" wire:click="delete">Hapus impor</flux:button>
                </div>
            </div>
        </flux:modal>
    @endif

    @if ($canVerify)
        <flux:modal name="finalize" class="w-full max-w-md">
            <div class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Finalisasi {{ $import->import_number }}</h2>
                    <p class="text-sm text-muted">Semua baris diperiksa ulang sekali lagi. Setelah final, impor terkunci dan tidak bisa dikoreksi atau dihapus.</p>
                </div>
                <ul class="space-y-1 rounded-xl bg-surface p-3 text-sm text-ink-2">
                    <li><strong class="text-ink">{{ $counts['usable'] }}</strong> baris dipakai ({{ $counts['accepted'] }} diterima + {{ $counts['corrected'] }} dikoreksi)</li>
                    <li><strong class="text-ink">{{ $counts['excluded'] }}</strong> baris dibuang</li>
                </ul>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button variant="primary" icon="check-badge" wire:click="finalize">Finalisasi</flux:button>
                </div>
            </div>
        </flux:modal>
    @endif
</div>
