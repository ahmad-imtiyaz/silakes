<div>
    <x-ui.page-header title="Laporan" description="Laporan yang disimpan dari halaman Rekap. Draf masih mengikuti data terbaru; laporan final angkanya dibekukan dan bisa diekspor kapan saja.">
        <x-slot:actions>
            @if ($canManage)
                <flux:button variant="primary" icon="document-plus" :href="route('sim.reports.recap', $workspace)" wire:navigate>Buat laporan dari rekap</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-5 inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
        @foreach (['semua' => 'Semua', 'draf' => 'Draf', 'final' => 'Final'] as $key => $label)
            <button type="button" role="tab" aria-selected="{{ $status === $key ? 'true' : 'false' }}" wire:click="$set('status', '{{ $key }}')"
                @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $status === $key, 'text-ink-2 hover:bg-primary-50' => $status !== $key])>
                {{ $label }} <span class="ml-1 text-xs opacity-80">{{ $counts[$key] }}</span>
            </button>
        @endforeach
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($reports->isEmpty())
            <x-ui.empty-state title="Belum ada laporan" description="Buka halaman Rekap & indikator, pilih jenis rekap dan periodenya, lalu klik “Simpan sebagai laporan”.">
                @if ($canManage)
                    <flux:button variant="primary" icon="table-cells" :href="route('sim.reports.recap', $workspace)" wire:navigate>Buka rekap</flux:button>
                @endif
            </x-ui.empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">Judul</th><th class="px-5 py-2.5">Jenis</th><th class="px-5 py-2.5">Periode</th><th class="px-5 py-2.5">Status</th><th class="px-5 py-2.5">Dibuat</th><th class="px-5 py-2.5"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($reports as $report)
                            <tr wire:key="r-{{ $report->id }}">
                                <td class="px-5 py-3 font-semibold text-ink">{{ $report->title }}</td>
                                <td class="px-5 py-3 text-ink-2">{{ $report->type->label() }}@if (! empty($report->filters['source']))<div class="text-xs text-muted">Sumber: data impor</div>@endif</td>
                                <td class="px-5 py-3 whitespace-nowrap text-ink-2">{{ $report->period_start->translatedFormat('d M Y') }} – {{ $report->period_end->translatedFormat('d M Y') }}</td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$report->status->color()" dot>{{ $report->status->label() }}</x-ui.chip></td>
                                <td class="px-5 py-3 text-xs text-muted">{{ $report->created_at->translatedFormat('d M Y H:i') }}<br>{{ $report->generator?->name ?? '–' }}</td>
                                <td class="px-5 py-3 text-right"><flux:button size="sm" variant="ghost" icon-trailing="chevron-right" :href="route('sim.reports.show', [$workspace, $report->id])" wire:navigate>Buka</flux:button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-line px-5 py-3">{{ $reports->links() }}</div>
        @endif
    </x-ui.card>
</div>
