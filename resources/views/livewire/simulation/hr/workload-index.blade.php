<div>
    <x-ui.page-header title="Analisis Beban Kerja" description="Lembar ABK menghitung berapa tenaga yang sebenarnya dibutuhkan satu unit untuk satu profesi: beban kegiatan pokok setahun dibagi waktu kerja tersedia, ditambah tugas penunjang, lalu dibandingkan dengan pegawai aktif. Metode latihan: pola ABK Kesehatan (SBK, FTP, STP).">
        <x-slot:actions>
            @if ($canManage)
                <flux:button variant="primary" icon="plus" :href="route('sim.hr.workload.create', $workspace)" wire:navigate>Susun lembar ABK</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-ui.stat label="Lembar ABK final" :value="$stats['final']" icon="document-check" tone="success" />
        <x-ui.stat label="Draf" :value="$stats['draft']" icon="pencil-square" tone="warning" />
        <x-ui.stat label="Unit kekurangan tenaga" :value="$stats['short']" icon="user-minus" tone="danger" hint="Lembar final dengan selisih negatif" />
    </div>

    @if ($case !== null && $case->unit !== null)
        <x-ui.card class="mb-6 border-primary-200 bg-primary-50/40">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <flux:icon.academic-cap class="size-5 text-primary" />
                        <h2 class="text-base font-extrabold text-primary-900">Kasus latihan dari paket data</h2>
                    </div>
                    <p class="mt-1 text-sm text-ink-2">
                        Hitung kebutuhan <strong>{{ mb_strtolower($case->profession) }}</strong> di <strong>{{ $case->unit->name }}</strong> tahun <strong>{{ $case->year }}</strong>,
                        lalu bandingkan dengan pegawai aktif. {{ $case->note }}
                    </p>
                    <div class="mt-3 grid gap-4 text-sm md:grid-cols-3">
                        <div>
                            <div class="text-xs font-semibold uppercase tracking-wide text-muted">Asumsi waktu kerja</div>
                            <ul class="mt-1 space-y-0.5 text-ink-2">
                                <li>Hari kerja setahun: <span class="font-semibold text-ink">{{ $case->assumptions['working_days'] }}</span></li>
                                <li>Cuti tahunan: <span class="font-semibold text-ink">{{ $case->assumptions['annual_leave_days'] }}</span> · libur nasional: <span class="font-semibold text-ink">{{ $case->assumptions['holiday_days'] }}</span></li>
                                <li>Pelatihan: <span class="font-semibold text-ink">{{ $case->assumptions['training_days'] }}</span> · tidak hadir lain: <span class="font-semibold text-ink">{{ $case->assumptions['other_absence_days'] }}</span></li>
                                <li>Jam kerja efektif: <span class="font-semibold text-ink">{{ angka($case->assumptions['effective_hours_per_day']) }} jam/hari</span></li>
                            </ul>
                        </div>
                        <div class="md:col-span-2">
                            <div class="text-xs font-semibold uppercase tracking-wide text-muted">Kegiatan (volume setahun × norma waktu)</div>
                            <ul class="mt-1 space-y-0.5 text-ink-2">
                                @foreach ($case->activities as $activity)
                                    <li>
                                        <x-ui.chip :tone="$activity['kind'] === 'main' ? 'info' : 'gray'">{{ $activity['kind'] === 'main' ? 'Pokok' : 'Penunjang' }}</x-ui.chip>
                                        {{ $activity['name'] }}: <span class="font-semibold text-ink">{{ angka($activity['volume']) }} {{ $activity['output_unit'] }}</span> × {{ angka($activity['minutes_per_unit']) }} menit
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
                @if ($canManage)
                    <flux:button icon="document-duplicate" :href="route('sim.hr.workload.create', [$workspace, 'kasus' => 1])" wire:navigate>Susun dari kasus latihan</flux:button>
                @endif
            </div>
        </x-ui.card>
    @endif

    <div class="mb-4 w-44">
        <flux:select wire:model.live="status" aria-label="Status lembar ABK">
            <flux:select.option value="">Semua status</flux:select.option>
            @foreach ($statuses as $option)
                <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
            @endforeach
        </flux:select>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($analyses->isEmpty())
            <x-ui.empty-state image="kosong-data" title="Belum ada lembar ABK" description="Susun lembar ABK untuk satu unit, satu profesi, dan satu tahun. Kasus latihan di atas bisa dipakai sebagai awal." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr>
                            <th class="px-5 py-2.5">Lembar ABK</th>
                            <th class="px-4 py-2.5">Unit &amp; profesi</th>
                            <th class="px-4 py-2.5 text-right">Kebutuhan</th>
                            <th class="px-4 py-2.5 text-right">Tersedia</th>
                            <th class="px-4 py-2.5 text-right">Selisih</th>
                            <th class="px-4 py-2.5 text-right">Usulan</th>
                            <th class="px-5 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($analyses as $analysis)
                            @php($row = $rows[$analysis->id])
                            <tr wire:key="abk-{{ $analysis->id }}" class="hover:bg-surface/60">
                                <td class="px-5 py-3">
                                    <a href="{{ route('sim.hr.workload', [$workspace, $analysis->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $analysis->analysis_number }}</a>
                                    <div class="text-xs text-muted">Tahun {{ $analysis->year }}</div>
                                </td>
                                <td class="px-4 py-3"><div class="text-ink">{{ $analysis->profession }}</div><div class="text-xs text-muted">{{ $analysis->serviceUnit->name }}</div></td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">
                                    @if ($row['required'] !== null)
                                        <span class="font-semibold text-ink">{{ $row['rounded'] }} orang</span>
                                        <div class="text-xs text-muted">{{ angka($row['required'], 2, false) }}</div>
                                    @else
                                        –
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $row['available'] }} orang</td>
                                <td @class(['px-4 py-3 text-right font-semibold tabular-nums', 'text-danger-text' => ($row['gap'] ?? 0) < 0, 'text-success-text' => ($row['gap'] ?? 0) > 0])>{{ $row['gap'] === null ? '–' : ($row['gap'] > 0 ? '+'.$row['gap'] : $row['gap']) }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $row['proposed'] === null ? '–' : ($row['proposed'] > 0 ? 'tambah '.$row['proposed'] : ($row['proposed'] < 0 ? 'kurangi '.abs($row['proposed']) : 'tetap')) }}</td>
                                <td class="px-5 py-3"><x-ui.chip :tone="$analysis->status->color()" dot>{{ $analysis->status->label() }}</x-ui.chip></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
    <p class="mt-3 text-xs text-muted">Pada draf, tenaga tersedia = pegawai aktif saat ini. Saat difinalisasi, kebutuhan dan tenaga tersedia dibekukan di lembar.</p>
</div>
