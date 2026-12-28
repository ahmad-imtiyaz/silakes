<div>
    <a href="{{ route('sim.puskesmas.reports', $workspace) }}" wire:navigate class="mb-2 inline-flex items-center gap-1 text-sm font-semibold text-primary hover:text-primary-700"><flux:icon.arrow-left class="size-4" /> Pelaporan & Profil Puskesmas</a>

    <x-ui.page-header :title="$report->title" :description="$labels['program'].' · '.$labels['period']">
        <x-slot:actions>
            <x-ui.chip :tone="$report->status->color()" dot>{{ $report->status->label() }}</x-ui.chip>
            <flux:button icon="arrow-down-tray" :href="route('sim.puskesmas.report.export', [$workspace, $report->id, 'xlsx'])">Excel</flux:button>
            <flux:button icon="arrow-down-tray" :href="route('sim.puskesmas.report.export', [$workspace, $report->id, 'csv'])">CSV</flux:button>
            <flux:button icon="printer" :href="route('sim.puskesmas.report.print', [$workspace, $report->id])" target="_blank">Cetak / PDF</flux:button>
            @if ($canManage && ! $isFinal)
                <flux:button variant="primary" icon="lock-closed" wire:click="finalize" wire:confirm="Finalkan laporan ini? Pemeriksaan V-1–V-5 dijalankan lagi, lalu angkanya dibekukan.">Finalkan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    @if ($isFinal)
        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-success/30 bg-success-bg p-4 text-sm text-success-text">
            <flux:icon.lock-closed class="mt-0.5 size-5 shrink-0" />
            <p>Angka laporan ini <strong>dibekukan</strong> pada {{ $report->finalized_at?->translatedFormat('d M Y H:i') }} oleh {{ $report->finalizer?->name ?? '–' }}. Laporan ini juga tampil di modul Sistem Informasi (U-03) dan menjadi tahap "laporan" pada penelusuran kegiatan.</p>
        </div>
    @else
        <div class="mb-4 flex items-start gap-3 rounded-2xl border border-warning/40 bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.arrow-path class="mt-0.5 size-5 shrink-0" />
            <p>Ini masih <strong>draf</strong>: angkanya dihitung ulang dari register sasaran dan peserta kegiatan terbaru setiap kali dibuka.</p>
        </div>
    @endif

    <x-ui.card class="mb-6">
        <h2 class="mb-4 text-lg font-bold text-ink">{{ $table->title }}</h2>
        <x-sim.report-table :table="$table" />
    </x-ui.card>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <x-ui.card>
                <h2 class="text-base font-bold text-ink">Pemeriksaan kelengkapan angka dan penyebut</h2>
                <p class="mb-3 text-sm text-muted">{{ $isFinal ? 'Hasil pemeriksaan saat laporan difinalkan.' : 'V-1 dan V-2 harus lolos. Peringatan V-3–V-5 boleh difinalkan bila catatan laporan menjelaskannya.' }}</p>
                <x-sim.program-checks :checks="$checks" />
            </x-ui.card>
        </div>

        <div class="space-y-6">
            <x-ui.card>
                <h2 class="text-base font-bold text-ink">Keterangan</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div><dt class="text-xs text-muted">Program &amp; indikator</dt><dd class="text-ink">{{ $labels['program'] }}</dd></div>
                    <div><dt class="text-xs text-muted">Desa/kelurahan</dt><dd class="text-ink">{{ $labels['region'] }}</dd></div>
                    <div><dt class="text-xs text-muted">Periode</dt><dd class="text-ink">{{ $labels['period'] }}</dd></div>
                    <div><dt class="text-xs text-muted">Disusun</dt><dd class="text-ink">{{ $report->created_at->translatedFormat('d M Y H:i') }} · {{ $report->generator?->name ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Final</dt><dd class="text-ink">{{ $isFinal ? $report->finalized_at?->translatedFormat('d M Y H:i').' · '.($report->finalizer?->name ?? '–') : 'Belum' }}</dd></div>
                </dl>
            </x-ui.card>

            <x-ui.card>
                <h2 class="text-base font-bold text-ink">Catatan laporan</h2>
                @if ($canManage && ! $isFinal)
                    <form wire:submit="saveNotes" class="mt-3 space-y-3">
                        <flux:textarea wire:model="notes" rows="6" placeholder="Jelaskan peringatan pemeriksaan dan temuan, mis. cakupan Desa B di bawah target." aria-label="Catatan laporan" />
                        <div class="flex flex-wrap justify-between gap-2">
                            <flux:button type="submit" size="sm" variant="primary">Simpan catatan</flux:button>
                            <flux:button size="sm" variant="ghost" icon="trash" wire:click="delete" wire:confirm="Hapus draf laporan ini?">Hapus draf</flux:button>
                        </div>
                    </form>
                @else
                    <p class="mt-3 whitespace-pre-line text-sm text-ink-2">{{ $report->notes ?: 'Tidak ada catatan.' }}</p>
                @endif
            </x-ui.card>
        </div>
    </div>
</div>
