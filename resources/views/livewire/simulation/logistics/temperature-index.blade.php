<div>
    <x-ui.page-header title="Pemantauan Suhu" description="Bacaan suhu penyimpanan dari sensor tiruan (tiap 30 menit) dan catatan manual petugas. Bacaan di luar batas membentuk penyimpangan yang harus ditindaklanjuti Petugas Gudang Farmasi dan diverifikasi Pemberi Persetujuan.">
        <x-slot:actions>
            @if ($canMonitor)
                <flux:button icon="pencil-square" wire:click="openManual">Catat suhu manual</flux:button>
                <flux:button variant="primary" icon="arrow-path" wire:click="fetchSensor" wire:loading.attr="disabled" wire:target="fetchSensor">Ambil data sensor</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex rounded-xl border border-line bg-white p-1" role="tablist">
            @foreach (['titik' => 'Titik pantau', 'penyimpangan' => 'Penyimpangan'] as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['inline-flex min-h-9 items-center gap-2 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                    {{ $label }}
                    @if ($key === 'penyimpangan' && $openCount > 0)
                        <span @class(['rounded-full px-1.5 text-xs tabular-nums', 'bg-white/20' => $tab === $key, 'bg-danger-bg text-danger-text' => $tab !== $key])>{{ $openCount }}</span>
                    @endif
                </button>
            @endforeach
        </div>
        <p class="text-xs text-muted">Aplikasi tidak menilai kelayakan barang. Keputusan per bets diambil petugas berdasarkan catatan stabilitas fiktif di data barang.</p>
    </div>

    @if ($tab === 'titik')
        @if ($summaries->isEmpty())
            <x-ui.card>
                <x-ui.empty-state title="Belum ada titik pantau" description="Titik pantau suhu berasal dari paket data simulasi." />
            </x-ui.card>
        @else
            <div class="mb-6 grid gap-4 md:grid-cols-2">
                @foreach ($summaries as $summary)
                    @php
                        $p = $summary['point'];
                        $isSelected = $selected?->is($p);
                    @endphp
                    <button type="button" wire:key="point-{{ $p->id }}" wire:click="$set('point', '{{ $p->code }}')" aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                        @class(['rounded-2xl border bg-white p-5 text-left shadow-card transition hover:-translate-y-0.5 hover:shadow-card-hover', 'border-primary ring-2 ring-primary-200' => $isSelected, 'border-line' => ! $isSelected])>
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="font-semibold text-ink">{{ $p->name }}</div>
                                <div class="text-xs text-muted"><span class="font-mono">{{ $p->code }}</span> · {{ $p->location->name }} · alat {{ $p->device_code ?? '–' }}</div>
                            </div>
                            @if ($summary['last'] === null)
                                <x-ui.chip tone="gray">Belum ada bacaan</x-ui.chip>
                            @elseif ($summary['out_of_range'])
                                <x-ui.chip tone="danger" dot>Di luar batas</x-ui.chip>
                            @else
                                <x-ui.chip tone="success" dot>Dalam batas</x-ui.chip>
                            @endif
                        </div>
                        <div class="mt-3 flex items-end gap-3">
                            <div class="text-3xl font-extrabold tabular-nums text-primary-800">{{ \App\Simulation\Logistics\TemperatureMonitor::format($summary['last']?->temperature) }}</div>
                            <div class="pb-1 text-xs text-muted">
                                @if ($summary['last'])
                                    {{ $summary['last']->source->label() }} · {{ $summary['last']->read_at->translatedFormat('d M H.i') }}
                                @endif
                            </div>
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                            <x-ui.chip :tone="$p->storage_condition->color()">{{ $p->storage_condition->label() }}</x-ui.chip>
                            <span class="text-ink-2">Batas {{ $p->rangeLabel() }}</span>
                            @if ($summary['open'] > 0)
                                <x-ui.chip tone="danger">{{ $summary['open'] }} penyimpangan terbuka</x-ui.chip>
                            @endif
                            @if ($summary['waiting'] > 0)
                                <x-ui.chip tone="info">{{ $summary['waiting'] }} menunggu verifikasi</x-ui.chip>
                            @endif
                        </div>
                    </button>
                @endforeach
            </div>

            @if ($selected)
                <x-ui.card class="mb-6">
                    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-extrabold text-primary-900">{{ $selected->name }}</h2>
                            <p class="text-xs text-muted">
                                {{ $selected->location->name }} · batas {{ $selected->rangeLabel() }}
                                @if ($selected->asset)
                                    · terpasang di aset <a class="font-semibold text-primary-700 underline" href="{{ route('sim.logistics.asset', [$workspace, $selected->asset->id]) }}" wire:navigate>{{ $selected->asset->asset_number }} {{ $selected->asset->name }}</a>
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <div class="inline-flex rounded-lg border border-line bg-white p-0.5" role="group" aria-label="Rentang grafik">
                                @foreach (\App\Livewire\Simulation\Logistics\TemperatureIndex::RANGES as $key => $label)
                                    <button type="button" wire:click="$set('range', '{{ $key }}')" aria-pressed="{{ $rangeKey === $key ? 'true' : 'false' }}"
                                        @class(['min-h-8 rounded-md px-3 text-xs font-semibold', 'bg-primary-50 text-primary-700' => $rangeKey === $key, 'text-ink-2 hover:bg-surface' => $rangeKey !== $key])>{{ $label }}</button>
                                @endforeach
                            </div>
                            @if ($canMonitor)
                                <flux:button size="sm" icon="pencil-square" wire:click="openManual({{ $selected->id }})">Catat manual</flux:button>
                            @endif
                        </div>
                    </div>

                    <dl class="mb-4 grid grid-cols-2 gap-3 text-sm sm:grid-cols-5">
                        @foreach ([
                            ['Bacaan', angka($stats['count'])],
                            ['Terendah', \App\Simulation\Logistics\TemperatureMonitor::format($stats['min'])],
                            ['Tertinggi', \App\Simulation\Logistics\TemperatureMonitor::format($stats['max'])],
                            ['Rata-rata', \App\Simulation\Logistics\TemperatureMonitor::format($stats['avg'])],
                            ['Di luar batas', angka($stats['out']).' bacaan'],
                        ] as [$label, $value])
                            <div class="rounded-xl bg-surface p-3">
                                <dt class="text-xs text-muted">{{ $label }}</dt>
                                <dd @class(['font-semibold tabular-nums', 'text-danger-text' => $label === 'Di luar batas' && $stats['out'] > 0, 'text-ink' => ! ($label === 'Di luar batas' && $stats['out'] > 0)])>{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div wire:loading.delay.class="opacity-50" wire:key="chart-{{ $selected->id }}-{{ $rangeKey }}-{{ $readings->count() }}">
                        <x-chart.temperature :points="$chartPoints" :min="$selected->min_temp" :max="$selected->max_temp" :from="$from" :to="$to" />
                    </div>
                    @if ($readings->isEmpty() && $canMonitor)
                        <p class="mt-2 text-center text-xs text-muted">Tekan <strong>Ambil data sensor</strong> untuk mengisi bacaan sampai jam sekarang.</p>
                    @endif

                    <div class="mt-5 flex flex-wrap items-end justify-between gap-3 border-t border-line pt-4">
                        <p class="text-xs text-muted">Kartu suhu bulanan: terendah, tertinggi, dan rata-rata per hari beserta catatan manual, untuk ditempel di dekat lemari/ruang simpan.</p>
                        <form method="get" action="{{ route('sim.logistics.temperature.card', [$workspace, $selected->id]) }}" target="_blank" class="flex items-end gap-2">
                            <flux:select name="bulan" size="sm" aria-label="Bulan kartu suhu" class="w-40">
                                @foreach ($months as $month)
                                    <flux:select.option value="{{ $month->format('Y-m') }}">{{ $month->translatedFormat('F Y') }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:button type="submit" size="sm" icon="printer">Cetak kartu suhu</flux:button>
                        </form>
                    </div>
                </x-ui.card>

                <x-ui.card padding="p-0" class="overflow-hidden">
                    <div class="border-b border-line px-5 py-3">
                        <h2 class="text-base font-extrabold text-primary-900">{{ $rangeKey === '7h' ? 'Ringkasan per hari' : 'Tabel bacaan' }}</h2>
                        <p class="text-xs text-muted">{{ $from->translatedFormat('d M Y H.i') }} – {{ $to->translatedFormat('d M Y H.i') }}, terbaru di atas.</p>
                    </div>
                    @if ($readings->isEmpty())
                        <p class="px-5 py-6 text-center text-sm text-muted">Belum ada bacaan pada rentang ini.</p>
                    @elseif ($rangeKey === '7h')
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                    <tr><th class="px-5 py-2.5">Tanggal</th><th class="px-5 py-2.5 text-right">Bacaan</th><th class="px-5 py-2.5 text-right">Terendah</th><th class="px-5 py-2.5 text-right">Tertinggi</th><th class="px-5 py-2.5 text-right">Rata-rata</th><th class="px-5 py-2.5 text-right">Di luar batas</th><th class="px-5 py-2.5 text-right">Manual</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($daily as $day)
                                        <tr wire:key="day-{{ $day['date']->format('Ymd') }}">
                                            <td class="px-5 py-2.5 whitespace-nowrap text-ink">{{ $day['date']->translatedFormat('D, d M Y') }}</td>
                                            <td class="px-5 py-2.5 text-right tabular-nums">{{ $day['count'] }}</td>
                                            <td class="px-5 py-2.5 text-right tabular-nums">{{ \App\Simulation\Logistics\TemperatureMonitor::format($day['min']) }}</td>
                                            <td class="px-5 py-2.5 text-right tabular-nums">{{ \App\Simulation\Logistics\TemperatureMonitor::format($day['max']) }}</td>
                                            <td class="px-5 py-2.5 text-right tabular-nums">{{ \App\Simulation\Logistics\TemperatureMonitor::format($day['avg']) }}</td>
                                            <td class="px-5 py-2.5 text-right">
                                                @if ($day['out'] > 0)
                                                    <x-ui.chip tone="danger">{{ $day['out'] }} bacaan</x-ui.chip>
                                                @else
                                                    <span class="text-muted">–</span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-2.5 text-right tabular-nums text-ink-2">{{ $day['manual'] ?: '–' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="max-h-[28rem] overflow-y-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="sticky top-0 bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                    <tr><th class="px-5 py-2.5">Jam</th><th class="px-5 py-2.5 text-right">Suhu</th><th class="px-5 py-2.5">Sumber</th><th class="px-5 py-2.5">Keterangan</th></tr>
                                </thead>
                                <tbody class="divide-y divide-line">
                                    @foreach ($readings->sortByDesc('read_at') as $reading)
                                        @php($outside = $selected->isOutOfRange((float) $reading->temperature))
                                        <tr wire:key="reading-{{ $reading->id }}" @class(['bg-danger-bg/40' => $outside])>
                                            <td class="px-5 py-2 whitespace-nowrap text-ink">{{ $reading->read_at->translatedFormat('d M H.i') }}</td>
                                            <td @class(['px-5 py-2 text-right tabular-nums font-semibold', 'text-danger-text' => $outside, 'text-ink' => ! $outside])>{{ \App\Simulation\Logistics\TemperatureMonitor::format($reading->temperature) }}</td>
                                            <td class="px-5 py-2 text-ink-2">{{ $reading->source->label() }}@if ($reading->recorder) · {{ $reading->recorder->name }}@endif</td>
                                            <td class="px-5 py-2 text-ink-2">
                                                @if ($outside)<x-ui.chip tone="danger">Di luar batas</x-ui.chip>@endif
                                                {{ $reading->note }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </x-ui.card>
            @endif
        @endif
    @else
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-muted">Penyimpangan = bacaan berurutan di luar batas pada satu titik. Selesai saat ada bacaan yang kembali normal.</p>
            <div class="w-52">
                <flux:select wire:model.live="status" aria-label="Status penyimpangan">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach ($statuses as $option)
                        <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
            @if ($excursions->isEmpty())
                <x-ui.empty-state title="Tidak ada penyimpangan" description="Penyimpangan muncul otomatis saat bacaan sensor atau catatan manual berada di luar batas titik pantau." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">No.</th>
                                <th class="px-5 py-2.5">Titik pantau</th>
                                <th class="px-5 py-2.5">Waktu</th>
                                <th class="px-5 py-2.5 text-right">Puncak</th>
                                <th class="px-5 py-2.5">Lama</th>
                                <th class="px-5 py-2.5 text-right">Bets terdampak</th>
                                <th class="px-5 py-2.5">Status</th>
                                <th class="px-5 py-2.5"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($excursions as $excursion)
                                <tr wire:key="excursion-{{ $excursion->id }}" class="align-top">
                                    <td class="px-5 py-3 font-mono font-semibold text-primary-800">{{ $excursion->excursion_number }}</td>
                                    <td class="px-5 py-3"><div class="font-semibold text-ink">{{ $excursion->point->name }}</div><div class="text-xs text-muted">batas {{ $excursion->point->rangeLabel() }}</div></td>
                                    <td class="px-5 py-3 whitespace-nowrap text-ink-2">
                                        {{ $excursion->started_at->translatedFormat('d M H.i') }} – {{ $excursion->ended_at?->translatedFormat('d M H.i') ?? 'masih berlangsung' }}
                                    </td>
                                    <td class="px-5 py-3 text-right tabular-nums font-semibold text-danger-text">{{ \App\Simulation\Logistics\TemperatureMonitor::format($excursion->peak_temp) }}</td>
                                    <td class="px-5 py-3 text-ink-2">{{ \App\Simulation\Logistics\TemperatureMonitor::duration($excursion->duration_minutes) }}</td>
                                    <td class="px-5 py-3 text-right tabular-nums">{{ count((array) $excursion->affected_batches) }}</td>
                                    <td class="px-5 py-3">
                                        <x-ui.chip :tone="$excursion->status->color()" dot>{{ $excursion->status->label() }}</x-ui.chip>
                                        @if ($excursion->isOngoing())<div class="mt-1"><x-ui.chip tone="warning">Masih berlangsung</x-ui.chip></div>@endif
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap">
                                        <flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.logistics.excursion.print', [$workspace, $excursion->id])" target="_blank" aria-label="Cetak laporan {{ $excursion->excursion_number }}" />
                                        <flux:button size="sm" variant="ghost" icon-trailing="chevron-right" :href="route('sim.logistics.excursion', [$workspace, $excursion->id])" wire:navigate>Buka</flux:button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-line px-5 py-3">{{ $excursions->links() }}</div>
            @endif
        </x-ui.card>
    @endif

    @if ($canMonitor)
        <flux:modal name="manual-reading" class="w-full max-w-md">
            <form wire:submit="recordManual" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Catat suhu manual</h2>
                    <p class="text-sm text-muted">Mis. pemeriksaan pagi dan sore atau saat sensor dianggap mati. Hanya untuk 7 hari terakhir dan tidak di masa depan.</p>
                </div>
                <flux:select wire:model="formPoint" label="Titik pantau">
                    @foreach ($allPoints as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->code }} · {{ $option->name }} ({{ $option->rangeLabel() }})</flux:select.option>
                    @endforeach
                </flux:select>
                <div class="grid grid-cols-2 gap-4">
                    <flux:input type="datetime-local" wire:model="formAt" label="Jam pembacaan" :max="now()->format('Y-m-d\TH:i')" />
                    <flux:input wire:model="formTemperature" label="Suhu (°C)" placeholder="mis. 4,5" inputmode="decimal" />
                </div>
                <flux:input wire:model="formNote" label="Catatan (opsional)" placeholder="mis. pintu lemari tertutup rapat" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" icon="check">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
