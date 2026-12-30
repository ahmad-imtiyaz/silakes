<div>
    <div class="mb-2">
        <a href="{{ route('sim.quality.indicators', $workspace) }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:underline">
            <flux:icon.arrow-left class="size-4" /> Indikator Mutu
        </a>
    </div>
    <x-ui.page-header :title="$indicator->code.' · '.$indicator->name" :description="$indicator->unit->name.' · target '.$indicator->targetText().' · '.$indicator->period_type->label()">
        <x-slot:actions>
            <flux:button icon="printer" href="{{ route('sim.quality.indicator.print', [$workspace, $indicator->id]) }}" target="_blank">Cetak lembar indikator</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 flex flex-wrap items-center gap-2">
        <x-ui.chip :tone="$indicator->category->color()">{{ $indicator->category->label() }}</x-ui.chip>
        <x-ui.chip :tone="$indicator->isAuto() ? 'info' : 'gray'">{{ $indicator->isAuto() ? 'Data aplikasi' : 'Isian manual' }}</x-ui.chip>
        <x-ui.chip :tone="$indicator->is_active ? 'success' : 'gray'" dot>{{ $indicator->is_active ? 'Aktif' : 'Nonaktif' }}</x-ui.chip>
        @if ($status->isDeclining())
            <x-ui.chip tone="danger">Turun 3 periode berturut-turut</x-ui.chip>
        @endif
        @if ($status->isRepeatedlyBelowTarget())
            <x-ui.chip tone="warning">Di bawah target 2 periode berturut-turut</x-ui.chip>
        @endif
    </div>

    <div class="mb-6 grid gap-6 xl:grid-cols-5">
        <x-ui.card class="xl:col-span-3">
            <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-primary-900">Tren capaian rumah sakit</h2>
                    <p class="text-xs text-muted">Rekap = jumlah A ÷ jumlah B dari pengukuran yang sudah divalidasi, {{ \App\Simulation\Quality\QualityDashboard::TREND_PERIODS }} periode terakhir yang selesai.</p>
                </div>
                <div class="text-right">
                    <div class="text-xs text-muted">{{ $status->period->label() }}</div>
                    <div class="font-display text-2xl font-extrabold tabular-nums text-primary-800">{{ \App\Simulation\Quality\Achievement::format($status->rekap->achievement->result, $indicator->unit_label) }}</div>
                    <x-ui.chip :tone="$status->rekap->achievement->outcome->color()">{{ $status->rekap->achievement->outcome->label() }}</x-ui.chip>
                </div>
            </div>
            <x-chart.quality-trend
                :points="array_map(fn ($p) => ['label' => $p['period']->shortLabel(), 'value' => $p['rekap']->achievement->result, 'achieved' => $p['rekap']->achievement->outcome === \App\Enums\MeasurementOutcome::Achieved], $status->trend)"
                :target="(float) $indicator->target_value" :operator="$indicator->target_operator->symbol()" :unit="$indicator->unit_label" />
        </x-ui.card>

        <x-ui.card class="xl:col-span-2">
            <h2 class="mb-3 text-base font-extrabold text-primary-900">Profil indikator</h2>
            <dl class="space-y-2.5 text-sm">
                <div><dt class="text-xs text-muted">Data A (pembilang)</dt><dd class="text-ink">{{ $indicator->numerator_definition }}</dd></div>
                <div><dt class="text-xs text-muted">Data B (penyebut)</dt><dd class="text-ink">{{ $indicator->denominator_definition }}</dd></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><dt class="text-xs text-muted">Rumus</dt><dd class="text-ink">{{ $indicator->formula_text }}</dd></div>
                    <div><dt class="text-xs text-muted">Target</dt><dd class="font-semibold text-ink">{{ $indicator->targetText() }}</dd></div>
                </div>
                <div><dt class="text-xs text-muted">Sumber data</dt><dd class="text-ink">{{ $indicator->data_source ?: '–' }}</dd></div>
                <div><dt class="text-xs text-muted">Definisi dan aturan ukur</dt><dd class="text-ink">{{ $indicator->definition ?: '–' }}</dd></div>
                <div><dt class="text-xs text-muted">Acuan target</dt><dd class="text-ink">{{ $indicator->target_reference ?: '–' }}</dd></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><dt class="text-xs text-muted">Unit pengelola</dt><dd class="text-ink">{{ $indicator->unit->name }}</dd></div>
                    <div><dt class="text-xs text-muted">Penanggung jawab</dt><dd class="text-ink">{{ $indicator->pic?->name ?? '–' }}</dd></div>
                </div>
            </dl>
            @if ($source)
                <div class="mt-4 rounded-xl bg-primary-50 p-3 text-xs text-primary-800">
                    <div class="font-semibold">Diambil dari data aplikasi: {{ $source['module'] }}</div>
                    <div class="mt-1"><span class="font-semibold">A:</span> {{ $source['numerator'] }}</div>
                    <div class="mt-0.5"><span class="font-semibold">B:</span> {{ $source['denominator'] }}</div>
                </div>
            @endif
        </x-ui.card>
    </div>

    @if ($traced)
        <x-ui.card class="mb-6 border-primary-200 ring-2 ring-primary-100">
            <div class="mb-3 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-primary-900">Telusuri ke sumber · {{ \App\Simulation\Quality\QualityPeriod::fromStart($indicator->period_type, $traced->period_start)->label() }}</h2>
                    <p class="text-xs text-muted">Daftar {{ $traced->source_refs['label'] ?? 'pengenal' }} yang membentuk angka saat diambil ({{ $traced->entered_at?->translatedFormat('d M Y H.i') }}). Jumlah baris = A dan B.</p>
                </div>
                <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="$set('trace', null)">Tutup</flux:button>
            </div>
            <div class="grid gap-4 md:grid-cols-3">
                @foreach ([
                    ['B (penyebut)', $traced->source_refs['denominator'] ?? [], 'gray'],
                    ['A (pembilang): memenuhi kriteria', $traced->source_refs['numerator'] ?? [], 'success'],
                    ['Tidak memenuhi kriteria (B − A)', $traceFailed, 'danger'],
                ] as [$label, $refs, $tone])
                    <div>
                        <div class="mb-1.5 text-xs font-semibold text-ink-2">{{ $label }} · {{ count($refs) }}</div>
                        <div class="flex max-h-56 flex-wrap gap-1.5 overflow-y-auto">
                            @forelse ($refs as $ref)
                                <x-ui.chip :tone="$tone"><span class="font-mono">{{ $ref }}</span></x-ui.chip>
                            @empty
                                <span class="text-xs text-muted">Tidak ada.</span>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="border-b border-line px-5 py-3">
            <h2 class="text-base font-extrabold text-primary-900">Pengukuran per periode</h2>
            <p class="text-xs text-muted">Terbaru di atas. Catatan analisis tren ditulis Tim Mutu untuk menjelaskan naik-turunnya capaian.</p>
        </div>
        <div class="divide-y divide-line">
            @foreach ($periods as $row)
                @php($period = $row['period'])
                <div class="px-5 py-4" wire:key="period-{{ $period->key() }}">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="font-semibold text-ink">{{ $period->label() }}</span>
                            @unless ($period->isFinished())
                                <x-ui.chip>Berjalan</x-ui.chip>
                            @endunless
                        </div>
                        <div class="flex items-center gap-2 text-sm">
                            <span class="text-xs text-muted">Rekap RS</span>
                            <span class="font-semibold tabular-nums">{{ \App\Simulation\Quality\Achievement::format($row['rekap']->achievement->result, $indicator->unit_label) }}</span>
                            <x-ui.chip :tone="$row['rekap']->achievement->outcome->color()">{{ $row['rekap']->achievement->outcome->label() }}</x-ui.chip>
                        </div>
                    </div>
                    <div class="space-y-2">
                        @foreach ($row['measurements'] as $m)
                            <div class="flex items-start gap-2">
                                <div class="min-w-0 flex-1">@include('livewire.simulation.quality._measurement-cell', ['m' => $m, 'indicator' => $indicator, 'period' => $period])</div>
                                @if (is_array($m->source_refs) && $m->source_refs !== [])
                                    <flux:button size="sm" icon="magnifying-glass" wire:click="$set('trace', {{ $m->id }})" class="mt-1">Telusuri</flux:button>
                                @endif
                                @if ($m->isValidated() && $m->outcome === \App\Enums\MeasurementOutcome::NotAchieved)
                                    @foreach ($measurementActions[$m->id] ?? [] as $a)
                                        <a href="{{ route('sim.quality.actions', $workspace) }}?cari={{ $a->action_number }}&status=" wire:navigate class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-primary-700 hover:underline">{{ $a->action_number }} · {{ $a->status->label() }}</a>
                                    @endforeach
                                    @if ($canAct)
                                        <flux:button size="sm" icon="plus" wire:click="actionForMeasurement({{ $m->id }})" class="mt-1">Buat tindak lanjut</flux:button>
                                    @endif
                                @endif
                            </div>
                        @endforeach
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($row['measurements']->isEmpty())
                                <span class="text-xs text-muted">Belum ada pengukuran.</span>
                            @endif
                            @if ($indicator->is_active)
                                @if ($indicator->isAuto())
                                    @if ($canManage && ! $row['measurements']->contains(fn ($m) => $m->isValidated()))
                                        <flux:button size="xs" icon="arrow-path" wire:click="fetchAuto({{ $indicator->id }}, {{ $period->start->format('Ymd') }})">Ambil dari data aplikasi</flux:button>
                                    @endif
                                @elseif ($canRecord)
                                    <flux:button size="xs" icon="plus" wire:click="openMeasurement({{ $indicator->id }}, {{ $period->start->format('Ymd') }})">Isi pengukuran</flux:button>
                                @endif
                            @endif
                        </div>
                    </div>
                    <div class="mt-3 rounded-xl bg-surface px-3 py-2 text-sm">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-semibold text-muted">Analisis tren</div>
                                @if ($row['note'])
                                    <p class="text-ink-2">{{ $row['note']->note }}</p>
                                    <p class="text-xs text-muted">{{ $row['note']->author?->name ?? 'Tim Mutu' }} · {{ $row['note']->updated_at->translatedFormat('d M Y') }}</p>
                                @else
                                    <p class="text-xs text-muted">Belum ada catatan.</p>
                                @endif
                            </div>
                            @if ($canManage)
                                <flux:button size="xs" variant="ghost" icon="pencil-square" wire:click="openNote({{ $period->start->format('Ymd') }})">{{ $row['note'] ? 'Ubah' : 'Tulis' }}</flux:button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    @include('livewire.simulation.quality._measurement-modals')

    @if ($canAct)
        @include('livewire.simulation.quality._action-modal')
    @endif

    @if ($canManage)
        <flux:modal name="trend-note" class="w-full max-w-lg">
            <form wire:submit="saveNote" class="space-y-4">
                <div>
                    <flux:heading size="lg">Analisis tren {{ $notePeriodLabel }}</flux:heading>
                    <flux:text class="mt-1">Jelaskan pola capaian (naik, turun, di bawah target) dan dugaan penyebabnya. Kosongkan untuk menghapus.</flux:text>
                </div>
                <flux:textarea wire:model="noteText" rows="4" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
