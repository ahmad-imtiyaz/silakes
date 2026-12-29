<div>
    <x-ui.page-header title="Orientasi" description="Setiap pegawai baru menjalani program orientasi dari templat paket data: kegiatan umum (dicentang Bagian SDM) dan kegiatan unit (dicentang Kepala Unit setelah pendamping ditunjuk). Orientasi selesai bila semua kegiatan tercentang dan Kepala Unit menyatakan pegawai layak bekerja mandiri." />

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Orientasi berjalan" :value="$stats['running']" icon="map" tone="sky" />
        <x-ui.stat label="Belum punya pendamping" :value="$stats['noMentor']" icon="user" tone="warning" hint="Ditunjuk Kepala Unit" />
        <x-ui.stat label="Selesai, layak bekerja mandiri" :value="$stats['completed']" icon="check-badge" tone="success" />
    </div>

    <div class="mb-4 w-64">
        <flux:select wire:model.live="status" aria-label="Status orientasi">
            <flux:select.option value="">Semua program orientasi</flux:select.option>
            @foreach ($statuses as $option)
                <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($orientations->isEmpty())
            <x-ui.empty-state image="kosong-data" title="Belum ada program orientasi" description="Program orientasi dibuat otomatis saat hasil seleksi rekrutmen disetujui Pimpinan." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Nomor</th>
                            <th class="px-4 py-2.5">Pegawai</th>
                            <th class="px-4 py-2.5">Pendamping</th>
                            <th class="px-4 py-2.5">Periode</th>
                            <th class="px-4 py-2.5">Kemajuan</th>
                            <th class="px-5 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($orientations as $orientation)
                            <tr wire:key="ort-{{ $orientation->id }}" class="hover:bg-surface/60">
                                <td class="px-5 py-3"><a href="{{ route('sim.hr.orientation', [$workspace, $orientation->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $orientation->orientation_number }}</a></td>
                                <td class="px-4 py-3"><div class="font-medium text-ink">{{ $orientation->employee->name }}</div><div class="text-xs text-muted">{{ $orientation->employee->employee_number }} · {{ $orientation->employee->profession }} · {{ $orientation->employee->serviceUnit?->name }}</div></td>
                                <td class="px-4 py-3 text-ink-2">{{ $orientation->mentor ? $orientation->mentor->employee_number.' '.$orientation->mentor->name : '–' }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $orientation->starts_on->translatedFormat('d M Y') }} – {{ $orientation->planned_end_on->translatedFormat('d M Y') }}@if ($orientation->extension_count > 0)<div class="text-xs text-warning-text">diperpanjang {{ $orientation->extension_count }}×</div>@endif</td>
                                <td class="w-48 px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-primary-50"><div class="h-full rounded-full bg-primary" style="width: {{ $orientation->items_count > 0 ? round($orientation->done_count / $orientation->items_count * 100) : 0 }}%"></div></div>
                                        <span class="text-xs tabular-nums text-ink-2">{{ $orientation->done_count }}/{{ $orientation->items_count }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$orientation->status->color()" dot>{{ $orientation->status->label() }}</x-ui.chip></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</div>
