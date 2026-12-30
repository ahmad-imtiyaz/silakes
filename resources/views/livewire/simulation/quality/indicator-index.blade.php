<div>
    <x-ui.page-header title="Indikator Mutu" description="Mendefinisikan indikator, target, pengukuran, dan analisis tren capaian mutu. Kepala Unit mengisi pengukuran unitnya, indikator otomatis diambil dari data aplikasi, lalu Tim Mutu memvalidasi sebelum angka masuk rekap rumah sakit.">
        <x-slot:actions>
            <flux:button icon="printer" href="{{ route('sim.quality.dictionary.print', $workspace) }}" target="_blank">Cetak kamus</flux:button>
            <flux:button icon="presentation-chart-bar" href="{{ route('sim.quality.dashboard', $workspace) }}" wire:navigate>Dashboard Mutu</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Indikator di master" :value="angka($counts['all'])" icon="book-open" hint="{{ $units->count() }} unit pengelola" />
        <x-ui.stat label="Indikator aktif" :value="angka($counts['active'])" icon="check-badge" tone="success" hint="Unitnya ada di rumah sakit ini" />
        <x-ui.stat label="Otomatis dari data aplikasi" :value="angka($counts['auto'])" icon="cpu-chip" tone="sky" hint="Bisa ditelusuri ke dokumen asal" />
        <x-ui.stat label="Menunggu validasi" :value="angka($counts['pending'])" icon="clock" :tone="$counts['pending'] > 0 ? 'warning' : 'primary'" hint="Draf pengukuran semua periode" />
    </div>

    <div class="mb-6 inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
        @foreach (['pengukuran' => 'Pengukuran', 'kamus' => 'Kamus indikator', 'impor' => 'Impor & ekspor master'] as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['inline-flex min-h-9 items-center gap-2 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'pengukuran')
        <x-ui.card class="mb-6">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-5">
                <flux:select wire:model.live="month" label="Bulan" description="Indikator bulanan">
                    @foreach ($monthOptions as $option)
                        <flux:select.option value="{{ $option->start->format('Y-m') }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="semester" label="Semester" description="Indikator semesteran">
                    @foreach ($semesterOptions as $option)
                        <flux:select.option value="{{ $option->key() }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="unit" label="Unit">
                    <flux:select.option value="">Semua unit</flux:select.option>
                    @foreach ($units as $u)
                        <flux:select.option value="{{ $u->id }}">{{ $u->name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="status" label="Keadaan">
                    @foreach (\App\Livewire\Simulation\Quality\IndicatorIndex::MEASURE_FILTERS as $key => $label)
                        <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model.live.debounce.400ms="search" label="Cari" icon="magnifying-glass" placeholder="Kode atau nama" />
            </div>
            <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-muted">
                <span>Bawaan: periode terakhir yang sudah selesai. Periode yang sudah selesai bisa divalidasi; periode berjalan hanya bisa diisi sebagai draf.</span>
                <span class="flex gap-2">
                    <a class="font-semibold text-primary-700 underline" href="{{ route('sim.quality.measurements.export', [$workspace, 'xlsx']) }}?bulan={{ $monthPeriod->start->format('Y-m') }}&semester={{ $semesterPeriod->key() }}">Unduh pengukuran (.xlsx)</a>
                    <a class="font-semibold text-primary-700 underline" href="{{ route('sim.quality.measurements.export', [$workspace, 'csv']) }}?bulan={{ $monthPeriod->start->format('Y-m') }}&semester={{ $semesterPeriod->key() }}">.csv</a>
                </span>
            </div>
        </x-ui.card>

        @if ($collectionSheet !== [])
            <x-ui.card class="mb-6 border-sky/30 bg-sky-bg/40">
                <div class="flex items-start gap-3">
                    <flux:icon.clipboard-document-list class="mt-0.5 size-5 shrink-0 text-sky" />
                    <div>
                        <h2 class="text-sm font-extrabold text-primary-900">Lembar pengumpulan data dari unit</h2>
                        <p class="mb-2 text-xs text-muted">Catatan petugas untuk bulan lalu (fiktif). Pindahkan ke pengukuran sesuai definisi indikator.</p>
                        <ul class="space-y-1 text-sm text-ink-2">
                            @foreach ($collectionSheet as $sheet)
                                <li><span class="font-mono font-semibold">{{ $sheet['code'] }}</span> · {{ $sheet['unit'] ?? '' }}: {{ $sheet['text'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </x-ui.card>
        @endif

        <div class="space-y-3" wire:loading.class="opacity-60" wire:target="month,semester,unit,status,search">
            @forelse ($rows as $row)
                @php($indicator = $row['indicator'])
                @php($period = $row['period'])
                <x-ui.card wire:key="row-{{ $indicator->id }}-{{ $period->key() }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('sim.quality.indicator', [$workspace, $indicator->id]) }}" wire:navigate class="font-mono text-sm font-bold text-primary-700 hover:underline">{{ $indicator->code }}</a>
                                <x-ui.chip :tone="$indicator->category->color()">{{ $indicator->category->label() }}</x-ui.chip>
                                <x-ui.chip :tone="$indicator->isAuto() ? 'info' : 'gray'">{{ $indicator->isAuto() ? 'Data aplikasi' : 'Isian manual' }}</x-ui.chip>
                                <span class="text-xs text-muted">{{ $period->label() }}</span>
                            </div>
                            <a href="{{ route('sim.quality.indicator', [$workspace, $indicator->id]) }}" wire:navigate class="mt-1 block font-semibold text-ink hover:text-primary-700">{{ $indicator->name }}</a>
                            <div class="text-xs text-muted">{{ $indicator->unit->name }} · target {{ $indicator->targetText() }} · PJ {{ $indicator->pic?->name ?? '–' }}</div>
                        </div>
                        <div class="text-right">
                            <div class="text-xs text-muted">Rekap RS (tervalidasi)</div>
                            <div class="font-display text-xl font-extrabold tabular-nums text-primary-800">{{ \App\Simulation\Quality\Achievement::format($row['rekap']->achievement->result, $indicator->unit_label) }}</div>
                            <x-ui.chip :tone="$row['rekap']->achievement->outcome->color()">{{ $row['rekap']->achievement->outcome->label() }}</x-ui.chip>
                        </div>
                    </div>

                    <div class="mt-3 space-y-2">
                        @foreach ($row['measurements'] as $m)
                            @include('livewire.simulation.quality._measurement-cell', ['m' => $m, 'indicator' => $indicator, 'period' => $period])
                        @endforeach
                        @if ($row['missingUnits'] !== [] || $canRecord)
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($row['missingUnits'] !== [])
                                    <span class="text-xs text-muted">Belum ada pengukuran: {{ implode(', ', $row['missingUnits']) }}.</span>
                                @endif
                                @if ($indicator->isAuto())
                                    @if ($canManage && ! $row['measurements']->contains(fn ($m) => $m->isValidated()))
                                        <flux:button size="xs" icon="arrow-path" wire:click="fetchAuto({{ $indicator->id }}, {{ $period->start->format('Ymd') }})" wire:loading.attr="disabled">Ambil dari data aplikasi</flux:button>
                                    @endif
                                @elseif ($canRecord)
                                    <flux:button size="xs" icon="plus" wire:click="openMeasurement({{ $indicator->id }}, {{ $period->start->format('Ymd') }})">{{ $row['missingUnits'] !== [] ? 'Isi pengukuran' : 'Isi untuk unit lain' }}</flux:button>
                                @endif
                            </div>
                        @endif
                    </div>
                </x-ui.card>
            @empty
                <x-ui.card>
                    <x-ui.empty-state title="Tidak ada indikator yang cocok" description="Ubah saringan unit, keadaan, atau kata kunci." />
                </x-ui.card>
            @endforelse
        </div>
    @elseif ($tab === 'kamus')
        <x-ui.card class="mb-4">
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
                <flux:select wire:model.live="active" label="Status">
                    <flux:select.option value="aktif">Aktif</flux:select.option>
                    <flux:select.option value="nonaktif">Nonaktif</flux:select.option>
                    <flux:select.option value="semua">Semua</flux:select.option>
                </flux:select>
                <flux:select wire:model.live="unit" label="Unit pengelola">
                    <flux:select.option value="">Semua unit</flux:select.option>
                    @foreach ($units as $u)
                        <flux:select.option value="{{ $u->id }}">{{ $u->name }} ({{ $u->indicators_count }})</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="category" label="Kategori">
                    <flux:select.option value="">Semua kategori</flux:select.option>
                    @foreach ($categories as $c)
                        <flux:select.option value="{{ $c->value }}">{{ $c->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:input wire:model.live.debounce.400ms="search" label="Cari" icon="magnifying-glass" placeholder="Kode atau nama" />
            </div>
            @if ($canManage)
                <div class="mt-3 flex justify-end">
                    <flux:button size="sm" variant="primary" icon="plus" wire:click="openIndicator">Tambah indikator</flux:button>
                </div>
            @endif
        </x-ui.card>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-4 py-2.5">Kode</th><th class="px-4 py-2.5">Indikator</th><th class="px-4 py-2.5">Unit pengelola</th>
                            <th class="px-4 py-2.5">Target</th><th class="px-4 py-2.5">Periode</th><th class="px-4 py-2.5">Sumber</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($dictionary as $indicator)
                            <tr wire:key="dict-{{ $indicator->id }}" @class(['text-muted' => ! $indicator->is_active])>
                                <td class="px-4 py-2.5 font-mono text-xs font-semibold"><a class="text-primary-700 hover:underline" href="{{ route('sim.quality.indicator', [$workspace, $indicator->id]) }}" wire:navigate>{{ $indicator->code }}</a></td>
                                <td class="px-4 py-2.5">
                                    <div class="font-medium text-ink">{{ $indicator->name }}</div>
                                    <div class="text-xs"><x-ui.chip :tone="$indicator->category->color()">{{ $indicator->category->label() }}</x-ui.chip></div>
                                </td>
                                <td class="px-4 py-2.5 text-xs">{{ $indicator->unit->name }}<div class="text-muted">PJ {{ $indicator->pic?->name ?? '–' }}</div></td>
                                <td class="px-4 py-2.5 whitespace-nowrap tabular-nums">{{ $indicator->targetText() }}</td>
                                <td class="px-4 py-2.5 text-xs">{{ $indicator->period_type->label() }}</td>
                                <td class="px-4 py-2.5 text-xs">
                                    @if ($indicator->isAuto())
                                        <x-ui.chip tone="info">Data aplikasi</x-ui.chip>
                                        <div class="mt-0.5 text-muted">{{ $autoSources[$indicator->auto_source]['module'] ?? '' }}</div>
                                    @else
                                        <x-ui.chip>Isian manual</x-ui.chip>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5"><x-ui.chip :tone="$indicator->is_active ? 'success' : 'gray'" dot>{{ $indicator->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.chip></td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    @if ($canManage)
                                        <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="openIndicator({{ $indicator->id }})" aria-label="Ubah {{ $indicator->code }}" />
                                        <flux:button size="xs" variant="ghost" wire:click="toggleActive({{ $indicator->id }})">{{ $indicator->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</flux:button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-8"><x-ui.empty-state title="Tidak ada indikator" description="Ubah saringan atau kata kunci." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($dictionary && $dictionary->hasPages())
                <div class="border-t border-line px-4 py-3">{{ $dictionary->links() }}</div>
            @endif
        </x-ui.card>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <x-ui.card class="lg:col-span-1">
                <h2 class="text-base font-extrabold text-primary-900">Format berkas master</h2>
                <p class="mt-1 text-sm text-ink-2">Satu baris = satu indikator dengan 14 kolom seperti berkas <em>Master Indikator Mutu RS per Unit</em>: kode, unit pengelola, nama, kategori (INM/Internal simulasi), operator (≥ atau ≤), nilai target, satuan (% atau indeks), periode (Bulanan/Semesteran), data A, data B, rumus, sumber data, definisi, dan acuan target.</p>
                <ul class="mt-3 list-disc space-y-1 pl-5 text-xs text-muted">
                    <li>Impor bersifat semua-atau-tidak: satu baris salah membatalkan seluruh berkas.</li>
                    <li>Kode baru otomatis aktif; unit pengelola baru otomatis dibuat.</li>
                    <li>Periode dan rumus tidak bisa diubah bila indikator sudah punya pengukuran.</li>
                    <li>Status aktif, penanggung jawab, dan sumber data aplikasi tidak diubah oleh impor.</li>
                </ul>
                <div class="mt-4 flex flex-wrap gap-2">
                    <flux:button size="sm" icon="arrow-down-tray" href="{{ route('sim.quality.master.export', [$workspace, 'xlsx']) }}">Unduh master (.xlsx)</flux:button>
                    <flux:button size="sm" icon="arrow-down-tray" href="{{ route('sim.quality.master.export', [$workspace, 'csv']) }}">.csv</flux:button>
                    @if ($canManage)
                        <flux:button size="sm" variant="primary" icon="arrow-up-tray" wire:click="openImport">Impor master</flux:button>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card padding="p-0" class="overflow-hidden lg:col-span-2">
                <div class="border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">Riwayat impor</h2>
                </div>
                @if ($imports->isEmpty())
                    <div class="p-6"><x-ui.empty-state title="Belum ada impor" description="Master bawaan berasal dari paket data. Unduh, ubah, lalu impor kembali untuk berlatih memelihara kamus indikator." /></div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Waktu</th><th class="px-5 py-2.5">Berkas</th><th class="px-5 py-2.5 text-right">Baris</th><th class="px-5 py-2.5 text-right">Baru</th><th class="px-5 py-2.5 text-right">Diperbarui</th><th class="px-5 py-2.5">Unit baru</th><th class="px-5 py-2.5">Oleh</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($imports as $import)
                                    <tr wire:key="imp-{{ $import->id }}">
                                        <td class="px-5 py-2.5 whitespace-nowrap text-xs">{{ $import->created_at->translatedFormat('d M Y H.i') }}</td>
                                        <td class="px-5 py-2.5 text-xs">{{ $import->file_name }}</td>
                                        <td class="px-5 py-2.5 text-right tabular-nums">{{ $import->row_count }}</td>
                                        <td class="px-5 py-2.5 text-right tabular-nums">{{ $import->added_count }}</td>
                                        <td class="px-5 py-2.5 text-right tabular-nums">{{ $import->updated_count }}</td>
                                        <td class="px-5 py-2.5 text-xs">{{ $import->added_units ? implode(', ', $import->added_units) : '–' }}</td>
                                        <td class="px-5 py-2.5 text-xs">{{ $import->importer?->name ?? '–' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>
    @endif

    @include('livewire.simulation.quality._measurement-modals')

    @if ($canManage)
        <flux:modal name="master-import" class="w-full max-w-2xl">
            <form wire:submit="submitImport" class="space-y-4">
                <div>
                    <flux:heading size="lg">Impor master indikator</flux:heading>
                    <flux:text class="mt-1">Berkas .xlsx atau .csv dengan 14 kolom master, maksimal 2 MB.</flux:text>
                </div>
                <flux:input type="file" wire:model="file" accept=".xlsx,.csv" label="Berkas" />
                <div wire:loading wire:target="file" class="text-xs text-muted">Mengunggah…</div>
                @if ($importErrors !== [])
                    <div class="max-h-64 overflow-y-auto rounded-xl border border-danger/20 bg-danger-bg p-3 text-xs text-danger-text">
                        <div class="mb-1 font-semibold">{{ count($importErrors) }} kesalahan (baris = baris di berkas):</div>
                        <ul class="space-y-0.5">
                            @foreach ($importErrors as $error)
                                <li>Baris {{ $error['row'] }}{{ $error['column'] !== '' ? ' · '.$error['column'] : '' }}: {{ $error['message'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="submitImport,file">Impor</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="indicator-form" class="w-full max-w-3xl">
            <form wire:submit="saveIndicator" class="space-y-4">
                <flux:heading size="lg">{{ $editId ? 'Ubah indikator '.($form['code'] ?? '') : 'Tambah indikator' }}</flux:heading>
                <div class="grid gap-3 sm:grid-cols-3">
                    <flux:input wire:model="form.code" label="Kode" :disabled="$editId !== null" placeholder="mis. MUT-03" />
                    <div class="sm:col-span-2"><flux:input wire:model="form.name" label="Nama indikator" /></div>
                    <flux:select wire:model="formUnit" label="Unit pengelola">
                        <flux:select.option value="">Pilih unit</flux:select.option>
                        @foreach ($units as $u)
                            <flux:select.option value="{{ $u->id }}">{{ $u->name }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="formPic" label="Penanggung jawab">
                        <flux:select.option value="">–</flux:select.option>
                        @foreach ($employees as $e)
                            <flux:select.option value="{{ $e->id }}">{{ $e->name }} · {{ $e->position }}</flux:select.option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="form.category" label="Kategori">
                        <flux:select.option value="INM">INM</flux:select.option>
                        <flux:select.option value="Internal simulasi">Internal simulasi</flux:select.option>
                    </flux:select>
                    <flux:select wire:model="form.operator" label="Operator target">
                        <flux:select.option value="≥">≥ (paling sedikit)</flux:select.option>
                        <flux:select.option value="≤">≤ (paling banyak)</flux:select.option>
                    </flux:select>
                    <flux:input wire:model="form.target" label="Nilai target" inputmode="decimal" />
                    <flux:select wire:model="form.unit_label" label="Satuan">
                        <flux:select.option value="%">%</flux:select.option>
                        <flux:select.option value="indeks (0–100)">indeks (0–100)</flux:select.option>
                    </flux:select>
                    <flux:select wire:model="form.period" label="Periode">
                        <flux:select.option value="Bulanan">Bulanan</flux:select.option>
                        <flux:select.option value="Semesteran">Semesteran</flux:select.option>
                    </flux:select>
                    <div class="sm:col-span-2"><flux:input wire:model="form.formula" label="Rumus" description="(A ÷ B) × 100 untuk persen, (A ÷ B) × 25 untuk indeks." /></div>
                </div>
                <flux:textarea wire:model="form.numerator" label="Data A (pembilang)" rows="2" />
                <flux:textarea wire:model="form.denominator" label="Data B (penyebut)" rows="2" />
                <div class="grid gap-3 sm:grid-cols-2">
                    <flux:input wire:model="form.data_source" label="Sumber data" />
                    <flux:input wire:model="form.reference" label="Acuan target" />
                </div>
                <flux:textarea wire:model="form.definition" label="Definisi dan aturan ukur" rows="2" />
                <flux:checkbox wire:model="formActive" label="Aktif (diukur dan tampil di Dashboard Mutu)" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
