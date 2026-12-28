<div class="ml-auto flex flex-wrap gap-2">
    <flux:button icon="arrow-down-tray" :href="route('sim.reports.recap.export', [$workspace, 'xlsx', 'jenis' => $type, ...$params])">Excel</flux:button>
    <flux:button icon="arrow-down-tray" :href="route('sim.reports.recap.export', [$workspace, 'csv', 'jenis' => $type, ...$params])">CSV</flux:button>
    <flux:button icon="printer" :href="route('sim.reports.recap.print', [$workspace, 'jenis' => $type, ...$params])" target="_blank">Cetak / PDF</flux:button>
    @if ($canManage)
        <flux:button variant="primary" icon="document-plus" wire:click="openSave">Simpan sebagai laporan</flux:button>
    @endif
</div>
