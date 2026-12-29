<div>
    <x-ui.page-header title="Pelatihan" description="Kebutuhan pelatihan dihitung otomatis dari kompetensi wajib jadwal (P-1): pegawai di unit yang mensyaratkan sertifikat tetapi sertifikatnya tidak ada, belum diverifikasi, atau segera berakhir. Bagian SDM menyusun kegiatan pelatihan, Pimpinan menyetujui, lalu hasil per peserta dicatat. Peserta lulus mendapat jam pelatihan dan sertifikat yang langsung tercatat di register dokumen.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.hr.training-needs.print', [$workspace, 'unit' => $unit])" target="_blank">Cetak kebutuhan &amp; jam pelatihan</flux:button>
            @if ($canManage)
                <flux:button variant="primary" icon="plus" :href="route('sim.hr.training.create', $workspace)" wire:navigate>Susun pelatihan</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Kebutuhan pelatihan (P-1)" :value="$stats['needs']" icon="exclamation-triangle" tone="warning" />
        <x-ui.stat label="Belum direncanakan" :value="$stats['unplanned']" icon="calendar" tone="danger" hint="Belum masuk kegiatan pelatihan" />
        <x-ui.stat label="Pelatihan menunggu persetujuan" :value="$stats['waiting']" icon="clock" tone="sky" />
        <x-ui.stat label="Rata-rata jam 12 bulan" :value="angka($stats['average'], 1).' jam'" icon="academic-cap" tone="teal" :hint="'Target '.angka($target, 1).' jam per pegawai per tahun'" />
    </div>

    @if ($canApprove && $stats['waiting'] > 0)
        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.bell-alert class="size-5" />
            <span>{{ $stats['waiting'] }} kegiatan pelatihan menunggu persetujuan Anda sebagai Pimpinan.</span>
            <flux:button size="sm" class="ml-auto" wire:click="$set('tab', 'kegiatan')">Tampilkan</flux:button>
        </div>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian pelatihan">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        @if ($tab !== 'kegiatan')
            <div class="w-60">
                <flux:select wire:model.live="unit" aria-label="Unit">
                    <flux:select.option value="">Semua unit</flux:select.option>
                    @foreach ($units as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        @endif
    </div>

    @if ($tab === 'kebutuhan' && $canManage && $topics->isNotEmpty())
        <div class="mb-4 flex flex-wrap items-center gap-2 text-sm text-ink-2">
            <span>Susun pelatihan dari kebutuhan yang belum direncanakan:</span>
            @foreach ($topics as $topic => $count)
                <flux:button size="sm" variant="primary" icon="document-plus" :href="route('sim.hr.training.create', [$workspace, 'kompetensi' => $topic])" wire:navigate>{{ $topic }} ({{ $count }} pegawai)</flux:button>
            @endforeach
        </div>
    @endif

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($tab === 'kebutuhan')
            @if ($needs->isEmpty())
                <x-ui.empty-state title="Tidak ada kebutuhan pelatihan" description="Semua pegawai di unit yang mensyaratkan kompetensi sudah punya sertifikat terverifikasi yang masih berlaku lebih dari 90 hari." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Pegawai</th>
                                <th class="px-4 py-2.5">Asal</th>
                                <th class="px-4 py-2.5">Kompetensi</th>
                                <th class="px-4 py-2.5">Alasan</th>
                                <th class="px-4 py-2.5">Batas waktu</th>
                                <th class="px-5 py-2.5">Rencana pelatihan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($needs as $need)
                                <tr wire:key="need-{{ $need->employee->id }}-{{ $need->topic }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><a href="{{ route('sim.hr.employee', [$workspace, $need->employee->id]) }}" wire:navigate class="font-medium text-ink hover:text-primary">{{ $need->employee->name }}</a><div class="text-xs text-muted">{{ $need->employee->employee_number }} · {{ $need->employee->profession }} · {{ $need->employee->serviceUnit?->name }}</div></td>
                                    <td class="px-4 py-3"><x-ui.chip :tone="$need->source->color()">{{ $need->source->label() }}</x-ui.chip></td>
                                    <td class="px-4 py-3 font-semibold text-ink">{{ $need->topic }}</td>
                                    <td class="px-4 py-3 text-ink-2">{{ $need->reason }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $need->dueOn?->translatedFormat('d M Y') ?? 'Segera' }}</td>
                                    <td class="px-5 py-3">
                                        @if ($need->plannedTraining)
                                            <a href="{{ route('sim.hr.training', [$workspace, $need->plannedTraining->id]) }}" wire:navigate><x-ui.chip :tone="$need->plannedTraining->status->color()">{{ $need->plannedTraining->training_number }} · {{ $need->plannedTraining->status->label() }}</x-ui.chip></a>
                                        @else
                                            <x-ui.chip tone="gray">Belum direncanakan</x-ui.chip>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="border-t border-line px-5 py-3 text-xs text-muted">P-1 dibaca dari kebutuhan shift (Jadwal &amp; Shift) yang mensyaratkan kompetensi, mis. perawat IGD bersertifikat BTCLS. P-2 dibaca dari rencana pengembangan pada penilaian kinerja yang sudah ditetapkan (menu Penilaian Kinerja).</p>
        @elseif ($tab === 'kegiatan')
            @if ($trainings->isEmpty())
                <x-ui.empty-state image="kosong-data" title="Belum ada kegiatan pelatihan" description="Susun kegiatan pelatihan dari daftar kebutuhan atau untuk pengembangan pegawai lain." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Nomor</th>
                                <th class="px-4 py-2.5">Pelatihan</th>
                                <th class="px-4 py-2.5">Tanggal</th>
                                <th class="px-4 py-2.5 text-right">JPL</th>
                                <th class="px-4 py-2.5 text-right">Peserta</th>
                                <th class="px-4 py-2.5">Sertifikat</th>
                                <th class="px-5 py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($trainings as $training)
                                <tr wire:key="plt-{{ $training->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><a href="{{ route('sim.hr.training', [$workspace, $training->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $training->training_number }}</a></td>
                                    <td class="px-4 py-3"><div class="font-medium text-ink">{{ $training->title }}</div><div class="text-xs text-muted">{{ $training->kind->label() }} · {{ $training->organizer }}</div></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $training->starts_on->translatedFormat('d M Y') }}@if (! $training->starts_on->isSameDay($training->ends_on)) – {{ $training->ends_on->translatedFormat('d M Y') }}@endif</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ angka($training->hours, 1) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">{{ $training->participants_count }}@if ($training->status === \App\Enums\TrainingStatus::Completed) <span class="text-xs text-muted">({{ $training->passed_count }} lulus)</span>@endif</td>
                                    <td class="px-4 py-3 text-ink-2">{{ $training->certificate_name ? $training->certificate_name.' · '.$training->certificate_valid_years.' th' : '–' }}</td>
                                    <td class="px-5 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            <x-ui.chip :tone="$training->status->color()" dot>{{ $training->status->label() }}</x-ui.chip>
                                            @if ($training->is_history)<x-ui.chip tone="gray">Riwayat paket</x-ui.chip>@endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @else
            @if ($hourRows->isEmpty())
                <x-ui.empty-state title="Tidak ada pegawai aktif" description="Pilih unit lain." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Pegawai</th>
                                <th class="px-4 py-2.5">Unit</th>
                                <th class="w-64 px-4 py-2.5">Jam 12 bulan terakhir</th>
                                <th class="px-5 py-2.5">Terhadap target</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($hourRows as $row)
                                <tr wire:key="hrs-{{ $row['employee']->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><div class="font-medium text-ink">{{ $row['employee']->name }}</div><div class="text-xs text-muted">{{ $row['employee']->employee_number }} · {{ $row['employee']->profession }}</div></td>
                                    <td class="px-4 py-3 text-ink-2">{{ $row['employee']->serviceUnit?->name }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2">
                                            <div class="h-2 flex-1 overflow-hidden rounded-full bg-primary-50"><div class="h-full rounded-full bg-primary" style="width: {{ min(100, $row['target'] > 0 ? round($row['hours'] / $row['target'] * 100) : 0) }}%"></div></div>
                                            <span class="w-16 text-right text-xs tabular-nums text-ink-2">{{ angka($row['hours'], 1) }} jam</span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$row['met'] ? 'success' : 'gray'">{{ $row['met'] ? 'Tercapai' : 'Kurang '.angka($row['target'] - $row['hours'], 1).' jam' }}</x-ui.chip></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            <p class="border-t border-line px-5 py-3 text-xs text-muted">Jam pelatihan = jumlah JPL kegiatan yang diluluskan dalam 12 bulan terakhir (termasuk riwayat paket). Target {{ angka($target, 1) }} jam per tahun adalah angka latihan; keterangan, bukan kebutuhan.</p>
        @endif
    </x-ui.card>
</div>
