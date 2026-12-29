<div>
    <x-ui.page-header title="Laporan Kegiatan Lab"
        description="Ringkasan kegiatan lab untuk Prodi (Panduan Bab 7.3): praktikum, pemakaian ruang, checklist & logbook, peminjaman, kerusakan, dan pemeliharaan.">
        <x-slot:actions>
            <flux:button variant="primary" icon="printer" :href="route($printRoute, ['periode' => $mode, 'bulan' => $month])" target="_blank">Cetak / PDF</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    @if (str_starts_with($printRoute, 'admin.'))
        @include('admin._report-tabs', ['active' => 'kegiatan'])
    @endif

    <div class="mb-6 flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
            <button type="button" role="tab" aria-selected="{{ $mode === 'bulan' ? 'true' : 'false' }}" wire:click="setMode('bulan')" @class(['rounded-lg px-4 py-2 text-sm font-semibold', 'bg-primary-50 text-primary-700' => $mode === 'bulan', 'text-ink-2 hover:text-ink' => $mode !== 'bulan'])>Per bulan</button>
            <button type="button" role="tab" aria-selected="{{ $mode === 'semester' ? 'true' : 'false' }}" wire:click="setMode('semester')" @disabled(! $term) @class(['rounded-lg px-4 py-2 text-sm font-semibold disabled:opacity-50', 'bg-primary-50 text-primary-700' => $mode === 'semester', 'text-ink-2 hover:text-ink' => $mode !== 'semester'])>Semester {{ $term?->name }}</button>
        </div>
        @if ($mode === 'bulan')
            <div class="flex items-center gap-1 rounded-xl border border-line bg-white p-1">
                <button type="button" wire:click="shiftMonth(-1)" class="grid size-8 place-items-center rounded-lg text-ink-2 hover:bg-surface" aria-label="Bulan sebelumnya"><flux:icon.chevron-left variant="mini" /></button>
                <span class="min-w-32 text-center text-sm font-semibold text-ink">{{ $report->label() }}</span>
                <button type="button" wire:click="shiftMonth(1)" class="grid size-8 place-items-center rounded-lg text-ink-2 hover:bg-surface" aria-label="Bulan berikutnya"><flux:icon.chevron-right variant="mini" /></button>
            </div>
        @else
            <span class="text-sm font-semibold text-ink">{{ $report->label() }}</span>
        @endif
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Sesi praktikum terlaksana" :value="$report->get('sessions.held')" icon="beaker" />
        <x-ui.stat label="Pemesanan ruang disetujui" :value="$report->get('bookings.approved')" icon="building-office-2" tone="sky" />
        <x-ui.stat label="Peminjaman alat" :value="$report->get('loans.requested')" icon="hand-raised" tone="teal" />
        <x-ui.stat label="Kerusakan dilaporkan" :value="$report->get('damage.reported')" icon="exclamation-triangle" tone="warning" />
    </div>

    <x-ui.card wire:loading.delay.class="opacity-60" wire:target="setMode, shiftMonth, month">
        @include('lab._activity-report', ['report' => $report])
    </x-ui.card>
</div>
