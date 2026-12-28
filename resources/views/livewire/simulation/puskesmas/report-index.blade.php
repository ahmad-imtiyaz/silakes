<div>
    <x-ui.page-header title="Pelaporan & Profil Puskesmas" description="Rekap bulanan cakupan per program dan desa, pemeriksaan kelengkapan angka dan penyebut, lalu profil ringkas wilayah, layanan, dan capaian program. Laporan bulanan final ikut tampil di modul Sistem Informasi (U-03).">
        <x-slot:actions>
            @if ($tab === 'profil')
                <flux:button icon="arrow-down-tray" :href="route('sim.puskesmas.summary.export', [$workspace, 'xlsx', 'bulan' => $month])">Excel</flux:button>
                <flux:button icon="arrow-down-tray" :href="route('sim.puskesmas.summary.export', [$workspace, 'csv', 'bulan' => $month])">CSV</flux:button>
                <flux:button icon="printer" :href="route('sim.puskesmas.summary.print', [$workspace, 'bulan' => $month])" target="_blank">Cetak profil ringkas</flux:button>
            @elseif ($canManage && $indicatorModel)
                <flux:button variant="primary" icon="document-plus" wire:click="openSave">Simpan sebagai draf laporan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-4 inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian pelaporan">
        @foreach ($tabs as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="mb-5 flex flex-wrap items-end gap-3">
        <div class="w-44"><flux:input type="month" wire:model.live="month" label="Bulan" :max="now()->format('Y-m')" /></div>
        @if ($tab === 'bulanan')
            <div class="min-w-72">
                <flux:select wire:model.live="indicator" label="Indikator program">
                    @foreach ($indicators as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->program->code }} · {{ $option->code }} {{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="w-52">
                <flux:select wire:model.live="region" label="Desa/kelurahan">
                    <flux:select.option value="">Semua desa (gabungan)</flux:select.option>
                    @foreach ($regions as $id => $name)
                        <flux:select.option value="{{ $id }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
    </div>

    @if ($tab === 'bulanan')
        @if (! $indicatorModel)
            <x-ui.card><x-ui.empty-state title="Belum ada indikator program" description="Susun indikator di menu Profil Program & Indikator lebih dulu." /></x-ui.card>
        @else
            <x-ui.card wire:loading.class="opacity-60" class="transition-opacity duration-200">
                <div class="mb-4">
                    <h2 class="text-lg font-bold text-ink">{{ $table->title }}</h2>
                    <p class="text-sm text-muted">{{ $indicatorModel->program->name }} · {{ $filters->periodLabel() }} · target {{ angka($indicatorModel->target_percent, 1) }}%</p>
                </div>
                <x-sim.report-table :table="$table" />
            </x-ui.card>
            <x-ui.card class="mt-6">
                <h2 class="text-base font-bold text-ink">Pemeriksaan kelengkapan angka dan penyebut</h2>
                <p class="mb-3 text-sm text-muted">V-1 dan V-2 harus lolos sebelum final. Peringatan V-3–V-5 boleh difinalkan bila dijelaskan di catatan laporan.</p>
                <x-sim.program-checks :checks="$checks" columns />
            </x-ui.card>
        @endif

        <x-ui.card padding="p-0" class="mt-6 overflow-hidden">
            <div class="border-b border-line px-5 py-3">
                <h2 class="text-base font-bold text-ink">Laporan bulanan tersimpan</h2>
                <p class="text-xs text-muted">Draf dihitung ulang dari data terbaru; laporan final angkanya dibekukan.</p>
            </div>
            @if ($reports->isEmpty())
                <x-ui.empty-state title="Belum ada laporan bulanan" description="Pilih bulan dan indikator, periksa angkanya, lalu simpan sebagai draf laporan." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr><th class="px-5 py-2.5">Laporan</th><th class="px-4 py-2.5">Periode</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5">Disusun</th><th class="px-5 py-2.5">Final</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($reports as $report)
                                <tr wire:key="report-{{ $report->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><a href="{{ route('sim.puskesmas.report', [$workspace, $report->id]) }}" wire:navigate class="font-semibold text-primary hover:text-primary-700">{{ $report->title }}</a></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $report->period_start->translatedFormat('F Y') }}</td>
                                    <td class="px-4 py-3"><x-ui.chip :tone="$report->status->color()" dot>{{ $report->status->label() }}</x-ui.chip></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $report->generator?->name ?? '–' }}</td>
                                    <td class="px-5 py-3 text-ink-2">{{ $report->finalized_at ? $report->finalized_at->translatedFormat('d M Y H:i').' · '.($report->finalizer?->name ?? '–') : '–' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>

        @if ($canManage && $indicatorModel)
            <flux:modal name="program-report-save" class="w-full max-w-lg">
                <form wire:submit="save" class="space-y-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-primary-900">Simpan draf laporan bulanan</h2>
                        <p class="text-sm text-muted">{{ $indicatorModel->code }} · {{ $filters->periodLabel() }}{{ $region !== '' ? ' · '.($regions[(int) $region] ?? '') : ' · semua desa' }}. Draf bisa difinalkan setelah pemeriksaan lolos.</p>
                    </div>
                    <flux:input wire:model="title" label="Judul laporan" placeholder="Kosongkan untuk judul otomatis" />
                    <flux:textarea wire:model="notes" label="Catatan laporan" rows="4" placeholder="Jelaskan peringatan pemeriksaan, mis. penyebut Desa B memuat data ganda yang sudah ditandai." />
                    <div class="flex justify-end gap-2">
                        <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                        <flux:button type="submit" variant="primary">Simpan draf</flux:button>
                    </div>
                </form>
            </flux:modal>
        @endif
    @else
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Jumlah penduduk" :value="$profile->meta['Jumlah penduduk']" icon="users" tone="teal" />
            <x-ui.stat label="Jumlah KK" :value="$profile->meta['Jumlah KK']" icon="home" tone="teal" />
            <x-ui.stat label="Jejaring" :value="angka($networkCount)" icon="building-office-2" tone="teal" :hint="$profile->meta['Jejaring']" />
            <x-ui.stat label="Kunjungan" :value="$profile->meta['Kunjungan']" icon="clipboard-document-list" tone="teal" :hint="'Rujukan keluar '.$profile->meta['Rujukan keluar']" />
        </div>
        <p class="mb-4 text-sm text-muted">{{ $profile->description }}</p>
        <div class="space-y-6">
            @foreach ($profile->sections as $section)
                <x-finance.report-section :section="$section" />
            @endforeach
        </div>
    @endif
</div>
