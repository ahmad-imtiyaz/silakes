<div>
    <x-ui.page-header title="Rekap & indikator" description="Pilih sumber data, lalu saring per periode, unit, dan penjamin untuk melihat hasil pengelompokannya beserta definisi setiap indikator. Ekspor atau simpan sebagai laporan.">
        <x-slot:actions>
            <flux:button icon="chart-bar" :href="route('sim.reports.dashboard', [$workspace, ...$this->filterParams()])" wire:navigate>Dasbor</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-5 flex flex-wrap gap-2" role="tablist" aria-label="Jenis rekap">
        @foreach ($types as $t)
            @php($blocked = $fromImport && ! $t->supportsImport())
            <button type="button" role="tab" aria-selected="{{ $type === $t->value ? 'true' : 'false' }}" wire:click="$set('type', '{{ $t->value }}')"
                @disabled($blocked) @if ($blocked) title="{{ \App\Enums\ReportType::IMPORT_UNSUPPORTED }}" @endif
                @class(['min-h-9 rounded-xl border px-4 text-sm font-semibold transition', 'border-primary bg-primary text-white' => $type === $t->value, 'border-line bg-white text-ink-2 hover:border-primary-200 hover:bg-primary-50' => $type !== $t->value && ! $blocked, 'cursor-not-allowed border-line bg-surface text-muted opacity-60' => $blocked])>
                {{ $t->label() }}
            </button>
        @endforeach
        <button type="button" role="tab" aria-selected="{{ $type === 'kamus' ? 'true' : 'false' }}" wire:click="$set('type', 'kamus')"
            @class(['inline-flex min-h-9 items-center gap-1.5 rounded-xl border px-4 text-sm font-semibold transition', 'border-primary bg-primary text-white' => $type === 'kamus', 'border-line bg-white text-ink-2 hover:border-primary-200 hover:bg-primary-50' => $type !== 'kamus'])>
            <flux:icon.book-open class="size-4" /> Kamus indikator
        </button>
    </div>

    @if ($fromImport && $reportType !== null)
        <div class="mb-4 flex items-start gap-2 rounded-xl border border-primary-200 bg-primary-50 px-4 py-3 text-sm text-primary-700" role="note">
            <flux:icon.arrow-up-tray class="mt-0.5 size-4 shrink-0" />
            <p>Sumber data impor: hanya rekap <strong>Kunjungan</strong>, <strong>Waktu tunggu</strong>, dan <strong>10 besar diagnosis</strong> yang bisa dihitung. {{ \App\Enums\ReportType::IMPORT_UNSUPPORTED }}</p>
        </div>
    @endif

    @if ($reportType !== null)
        <x-sim.report-filters :units="$this->filterUnits" :payers="$this->filterPayers" :preset="$preset" :unit-and-payer="$reportType->usesUnitAndPayerFilters()" :sources="$this->sourceImports">
            <div class="ml-auto flex flex-wrap gap-2">
                <flux:button icon="arrow-down-tray" :href="route('sim.reports.recap.export', [$workspace, 'xlsx', 'jenis' => $type, ...$this->filterParams()])">Excel</flux:button>
                <flux:button icon="arrow-down-tray" :href="route('sim.reports.recap.export', [$workspace, 'csv', 'jenis' => $type, ...$this->filterParams()])">CSV</flux:button>
                <flux:button icon="printer" :href="route('sim.reports.recap.print', [$workspace, 'jenis' => $type, ...$this->filterParams()])" target="_blank">Cetak / PDF</flux:button>
                @if ($canManage)
                    <flux:button variant="primary" icon="document-plus" wire:click="openSave">Simpan sebagai laporan</flux:button>
                @endif
            </div>
        </x-sim.report-filters>

        <x-ui.card wire:loading.class="opacity-60" class="transition-opacity duration-200">
            <div class="mb-4">
                <h2 class="text-lg font-bold text-ink">{{ $table->title }}</h2>
                <p class="text-sm text-muted">{{ $fromImport ? $reportType->importDescription() : $reportType->description() }} Periode {{ $this->filters()->periodLabel() }}.</p>
                <p class="mt-1 text-xs text-muted">Sumber data: <span class="font-semibold text-ink-2">{{ $this->filters()->sourceLabel() }}</span></p>
            </div>
            <x-sim.report-table :table="$table" />
        </x-ui.card>

        @if ($canManage)
        <flux:modal name="save-report" class="w-full max-w-lg">
            <form wire:submit="save" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Simpan sebagai laporan</h2>
                    <p class="text-sm text-muted">Laporan disimpan sebagai <strong>draf</strong>: angkanya masih dihitung ulang dari data terbaru sampai difinalisasi.</p>
                </div>
                <flux:input wire:model="title" label="Judul laporan" />
                <flux:textarea wire:model="notes" label="Catatan analisis (opsional)" rows="4" placeholder="Mis. BOR di bawah acuan karena…" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan draf</flux:button>
                </div>
            </form>
        </flux:modal>
        @endif
    @else
        <x-ui.card>
            <h2 class="text-lg font-bold text-ink">Kamus indikator</h2>
            <p class="mb-4 text-sm text-muted">Definisi, rumus, satuan, sumber data, dan nilai acuan setiap angka di dasbor, rekap, dan laporan.</p>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($indicators as $key => $i)
                    <div class="rounded-xl border border-line p-4" wire:key="ind-{{ $key }}">
                        <h3 class="font-bold text-primary-800">{{ $i['name'] }}</h3>
                        <p class="mt-1 text-sm text-ink-2">{{ $i['definition'] }}</p>
                        <dl class="mt-2 space-y-1 text-sm">
                            <div><dt class="inline text-muted">Rumus:</dt> <dd class="inline text-ink">{{ $i['formula'] }}</dd></div>
                            <div><dt class="inline text-muted">Satuan:</dt> <dd class="inline text-ink">{{ $i['unit'] }}</dd></div>
                            <div><dt class="inline text-muted">Sumber:</dt> <dd class="inline text-ink">{{ $i['source'] }}</dd></div>
                            @if ($i['reference'])<div><dt class="inline text-muted">Nilai acuan:</dt> <dd class="inline text-ink">{{ $i['reference'] }}</dd></div>@endif
                        </dl>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif
</div>
