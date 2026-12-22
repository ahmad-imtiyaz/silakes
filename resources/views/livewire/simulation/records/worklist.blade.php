<div>
    <x-ui.page-header title="Daftar RME" description="Setiap kunjungan yang sudah dilayani membuka satu RME. Pilih kunjungan untuk mengisi, mengecek, mengode, atau memfinalisasi." />

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $status === $key ? 'true' : 'false' }}" wire:click="$set('status', '{{ $key }}')" @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $status === $key, 'text-ink-2 hover:text-primary-700' => $status !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        <div class="w-full sm:w-72">
            <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" placeholder="Cari nama, No. RM, No. kunjungan" aria-label="Cari RME" />
        </div>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($visits->isEmpty())
            <x-ui.empty-state title="Tidak ada RME di daftar ini" description="Coba tab lain atau ubah kata pencarian. RME baru muncul setelah pasien mulai dilayani." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Pasien</th>
                            <th class="px-5 py-2.5">Kunjungan</th>
                            <th class="px-5 py-2.5">Status RME</th>
                            <th class="px-5 py-2.5">Kelengkapan</th>
                            <th class="px-5 py-2.5 text-right">Kode</th>
                            <th class="px-5 py-2.5"><span class="sr-only">Buka</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($visits as $visit)
                            @php($record = $visit->medicalRecord)
                            <tr wire:key="v-{{ $visit->id }}" class="hover:bg-surface/60">
                                <td class="px-5 py-3"><x-sim.patient :patient="$visit->patient" /></td>
                                <td class="px-5 py-3">
                                    <div class="font-mono text-xs font-semibold text-ink">{{ $visit->visit_number }}</div>
                                    <div class="text-xs text-muted">{{ $visit->serviceUnit->name }} · {{ $visit->registered_at->translatedFormat('d M Y') }}</div>
                                </td>
                                <td class="px-5 py-3">
                                    @if ($record)
                                        <x-ui.chip :tone="$record->status->color()" dot>{{ $record->status->label() }}</x-ui.chip>
                                        @if ($record->version > 1)
                                            <span class="ml-1 text-xs text-muted">v{{ $record->version }}</span>
                                        @endif
                                    @else
                                        <x-ui.chip tone="gray">Belum dibuat</x-ui.chip>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($record?->latestCheck)
                                        <x-ui.chip :tone="$record->latestCheck->is_complete ? 'success' : 'warning'">{{ $record->latestCheck->is_complete ? 'Lengkap' : 'Dikembalikan' }}</x-ui.chip>
                                    @elseif ($record?->status === \App\Enums\MedicalRecordStatus::Final)
                                        <span class="text-xs text-muted">Sudah final</span>
                                    @else
                                        <span class="text-xs text-muted">Belum dicek</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-ink">{{ $record?->codes_count ?? 0 }}</td>
                                <td class="px-5 py-3 text-right">
                                    <flux:button size="sm" variant="outline" icon-trailing="chevron-right" :href="route('sim.records.show', [$workspace, $visit->id])" wire:navigate>Buka RME</flux:button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($visits->hasPages())
                <div class="border-t border-line px-5 py-3">{{ $visits->links() }}</div>
            @endif
        @endif
    </x-ui.card>
</div>
