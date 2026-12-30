<div>
    <x-ui.page-header title="Dashboard Mutu" :description="'Capaian indikator mutu aktif pada periode terakhir yang sudah selesai ('.$periodLabel.' untuk indikator bulanan), tren enam periode, dan indikator yang perlu perhatian. Angka hanya dari pengukuran yang sudah divalidasi Tim Mutu.'">
        <x-slot:actions>
            <flux:button icon="printer" href="{{ route('sim.quality.dashboard.print', $workspace) }}" target="_blank">Cetak rekap</flux:button>
            @if ($canOpenIndicators)
                <flux:button variant="primary" icon="chart-bar" href="{{ route('sim.quality.indicators', $workspace) }}" wire:navigate>Indikator Mutu</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-ui.stat label="Indikator aktif" :value="angka($total)" icon="chart-bar" />
        <x-ui.stat label="Tercapai" :value="angka($tally['achieved'])" icon="check-circle" tone="success" />
        <x-ui.stat label="Tidak tercapai" :value="angka($tally['not_achieved'])" icon="x-circle" tone="danger" />
        <x-ui.stat label="Belum ada data" :value="angka($tally['no_data'])" icon="minus-circle" tone="warning" :hint="angka($tally['not_applicable']).' tidak berlaku'" />
        <x-ui.stat label="Menunggu validasi" :value="angka($pendingDrafts)" icon="clock" tone="sky" hint="Draf periode dinilai" />
    </div>

    @if ($total > 0)
        <x-ui.card class="mb-6">
            <h2 class="mb-3 text-base font-extrabold text-primary-900">Sebaran status capaian</h2>
            <x-chart.segmented unit="indikator" :parts="[
                ['label' => 'Tercapai', 'value' => $tally['achieved'], 'class' => 'bg-success', 'text' => 'text-white'],
                ['label' => 'Tidak tercapai', 'value' => $tally['not_achieved'], 'class' => 'bg-danger', 'text' => 'text-white'],
                ['label' => 'Tidak berlaku', 'value' => $tally['not_applicable'], 'class' => 'bg-zinc-300', 'text' => 'text-ink'],
                ['label' => 'Belum ada data', 'value' => $tally['no_data'], 'class' => 'bg-warning', 'text' => 'text-ink'],
            ]" />
        </x-ui.card>
    @endif

    <div class="mb-6 grid gap-6 xl:grid-cols-3">
        <x-ui.card class="xl:col-span-2">
            <h2 class="text-base font-extrabold text-primary-900">Perlu perhatian</h2>
            <p class="mb-3 text-xs text-muted">Dari angka tervalidasi terakhir: turun tiga kali berturut-turut, atau dua kali berturut-turut di bawah target.</p>
            @forelse ($attention as $s)
                <a href="{{ route('sim.quality.indicator', [$workspace, $s->indicator->id]) }}" wire:navigate wire:key="att-{{ $s->indicator->id }}"
                    class="mb-2 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line px-4 py-3 transition hover:border-primary-200 hover:bg-primary-50/50">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-ink"><span class="font-mono text-primary-700">{{ $s->indicator->code }}</span> {{ $s->indicator->name }}</div>
                        <div class="text-xs text-muted">{{ $s->indicator->unit->name }} · target {{ $s->indicator->targetText() }} · {{ $s->period->label() }}</div>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @php($lastPoint = $s->lastMeasured())
                        <span class="text-sm font-semibold tabular-nums">{{ $lastPoint ? \App\Simulation\Quality\Achievement::format($lastPoint['rekap']->achievement->result, $s->indicator->unit_label).' ('.$lastPoint['period']->shortLabel().')' : '–' }}</span>
                        @if ($s->isDeclining())
                            <x-ui.chip tone="danger">Turun 3 periode</x-ui.chip>
                        @endif
                        @if ($s->isRepeatedlyBelowTarget())
                            <x-ui.chip tone="warning">Di bawah target 2 periode</x-ui.chip>
                        @endif
                    </div>
                </a>
            @empty
                <x-ui.empty-state title="Tidak ada tanda peringatan" description="Belum ada indikator yang turun terus-menerus atau berulang di bawah target." />
            @endforelse
        </x-ui.card>

        <x-ui.card>
            <h2 class="mb-3 text-base font-extrabold text-primary-900">Per unit pengelola</h2>
            <ul class="space-y-2.5">
                @foreach ($units as $u)
                    <li wire:key="unit-{{ $loop->index }}">
                        <div class="flex items-center justify-between gap-2 text-sm">
                            <button type="button" wire:click="$set('unit', @js($u['name']))" class="truncate text-left font-medium text-ink hover:text-primary-700">{{ $u['name'] }}</button>
                            <span class="shrink-0 text-xs tabular-nums text-muted">{{ $u['achieved'] }}/{{ $u['total'] }} tercapai</span>
                        </div>
                        <div class="mt-1 flex h-2 overflow-hidden rounded-full bg-surface" aria-hidden="true">
                            <div class="bg-success" style="width: {{ $u['achieved'] / max(1, $u['total']) * 100 }}%"></div>
                            <div class="bg-danger" style="width: {{ $u['not_achieved'] / max(1, $u['total']) * 100 }}%"></div>
                            <div class="bg-warning/60" style="width: {{ $u['other'] / max(1, $u['total']) * 100 }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-ui.card>
    </div>

    <div class="mb-6">
        <h2 class="mb-3 text-base font-extrabold text-primary-900">Keselamatan pasien & perbaikan</h2>
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <x-ui.card padding="p-4">
                <div class="flex items-center justify-between"><span class="text-sm font-semibold text-ink-2">Insiden</span><flux:icon.shield-exclamation class="size-5 text-primary-500" /></div>
                <div class="mt-1 text-2xl font-extrabold text-primary-900">{{ angka($safety['incidents']['month']) }} <span class="text-xs font-semibold text-muted">bulan ini</span></div>
                <div class="mt-1 text-xs text-muted">{{ $safety['incidents']['awaiting'] }} menunggu telaah · {{ $safety['incidents']['investigating'] }} diinvestigasi</div>
                @if ($safety['incidents']['late'] > 0)<x-ui.chip tone="danger" class="mt-2">{{ $safety['incidents']['late'] }} telaah lewat 2 × 24 jam</x-ui.chip>@endif
                @if ($canOpenIncidents)<a href="{{ route('sim.quality.incidents', $workspace) }}" wire:navigate class="mt-2 block text-xs font-semibold text-primary-700 hover:underline">Buka Insiden →</a>@endif
            </x-ui.card>
            <x-ui.card padding="p-4">
                <div class="flex items-center justify-between"><span class="text-sm font-semibold text-ink-2">Tindak lanjut</span><flux:icon.clipboard-document-check class="size-5 text-primary-500" /></div>
                <div class="mt-1 text-2xl font-extrabold text-primary-900">{{ angka($safety['actions']['open'] + $safety['actions']['awaiting']) }} <span class="text-xs font-semibold text-muted">belum ditutup</span></div>
                <div class="mt-1 text-xs text-muted">{{ $safety['actions']['awaiting'] }} perlu dinilai · {{ $safety['actions']['closed'] }} ditutup efektif</div>
                @if ($safety['actions']['overdue'] > 0)<x-ui.chip tone="danger" class="mt-2">{{ $safety['actions']['overdue'] }} lewat tenggat</x-ui.chip>@endif
                @if ($canOpenIndicators)<a href="{{ route('sim.quality.actions', $workspace) }}" wire:navigate class="mt-2 block text-xs font-semibold text-primary-700 hover:underline">Buka Tindak Lanjut →</a>@endif
            </x-ui.card>
            <x-ui.card padding="p-4">
                <div class="flex items-center justify-between"><span class="text-sm font-semibold text-ink-2">Audit internal</span><flux:icon.clipboard-document-list class="size-5 text-primary-500" /></div>
                <div class="mt-1 text-2xl font-extrabold text-primary-900">{{ angka($safety['findings']['open']) }} <span class="text-xs font-semibold text-muted">temuan terbuka</span></div>
                <div class="mt-1 text-xs text-muted">{{ $safety['findings']['open_audits'] }} audit belum ditutup</div>
                @if ($safety['findings']['without_action'] > 0)<x-ui.chip tone="warning" class="mt-2">{{ $safety['findings']['without_action'] }} temuan tanpa tindakan</x-ui.chip>@endif
                @if ($canOpenIndicators)<a href="{{ route('sim.quality.audits', $workspace) }}" wire:navigate class="mt-2 block text-xs font-semibold text-primary-700 hover:underline">Buka Audit →</a>@endif
            </x-ui.card>
            <x-ui.card padding="p-4">
                <div class="flex items-center justify-between"><span class="text-sm font-semibold text-ink-2">Risiko & FMEA</span><flux:icon.fire class="size-5 text-primary-500" /></div>
                <div class="mt-1 text-2xl font-extrabold text-primary-900">{{ angka($safety['risks']['high']) }} <span class="text-xs font-semibold text-muted">risiko tinggi</span></div>
                <div class="mt-1 text-xs text-muted">dari {{ $safety['risks']['total'] }} risiko · FMEA {{ $safety['fmea']['final'] }} final, {{ $safety['fmea']['draft'] }} draf</div>
                @if ($safety['risks']['high_without_residual'] > 0)<x-ui.chip tone="warning" class="mt-2">{{ $safety['risks']['high_without_residual'] }} belum dinilai residual</x-ui.chip>@endif
                @if ($canOpenIndicators)<a href="{{ route('sim.quality.risks', $workspace) }}" wire:navigate class="mt-2 block text-xs font-semibold text-primary-700 hover:underline">Buka Register Risiko →</a>@endif
            </x-ui.card>
        </div>
        @if ($safety['overdue']->isNotEmpty())
            <x-ui.card padding="p-4" class="mt-4 border-danger/30">
                <div class="mb-2 text-sm font-extrabold text-danger-text">Tindak lanjut lewat tenggat</div>
                <ul class="divide-y divide-line text-sm">
                    @foreach ($safety['overdue'] as $a)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-1.5"><span><span class="font-mono font-semibold text-primary-800">{{ $a->action_number }}</span> {{ $a->title }}</span><span class="text-xs text-muted">PJ {{ $a->pic?->name }} · tenggat {{ $a->due_on->translatedFormat('d M Y') }}</span></li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-line px-5 py-3">
            <div>
                <h2 class="text-base font-extrabold text-primary-900">Capaian indikator</h2>
                <p class="text-xs text-muted">{{ $statuses->count() }} indikator ditampilkan.</p>
            </div>
            <div class="flex flex-wrap items-end gap-2">
                <flux:select wire:model.live="category" size="sm" aria-label="Kategori" class="w-40">
                    <flux:select.option value="">Semua kategori</flux:select.option>
                    @foreach ($categories as $c)
                        <flux:select.option value="{{ $c->value }}">{{ $c->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="unit" size="sm" aria-label="Unit" class="w-56">
                    <flux:select.option value="">Semua unit</flux:select.option>
                    @foreach ($unitNames as $name)
                        <flux:select.option value="{{ $name }}">{{ $name }}</flux:select.option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="outcome" size="sm" aria-label="Status capaian" class="w-44">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @foreach ($outcomes as $o)
                        <flux:select.option value="{{ $o->value }}">{{ $o->label() }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                    <tr><th class="px-5 py-2.5">Indikator</th><th class="px-5 py-2.5">Periode</th><th class="px-5 py-2.5">Target</th><th class="px-5 py-2.5 text-right">Capaian</th><th class="px-5 py-2.5">Status</th><th class="px-5 py-2.5">Tren 6 periode</th></tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($statuses as $s)
                        <tr wire:key="st-{{ $s->indicator->id }}">
                            <td class="px-5 py-2.5">
                                <a href="{{ route('sim.quality.indicator', [$workspace, $s->indicator->id]) }}" wire:navigate class="font-medium text-ink hover:text-primary-700"><span class="font-mono text-xs font-semibold text-primary-700">{{ $s->indicator->code }}</span> {{ $s->indicator->name }}</a>
                                <div class="text-xs text-muted">{{ $s->indicator->unit->name }}{{ $s->rekap->validatedUnits > 1 ? ' · rekap '.$s->rekap->validatedUnits.' unit' : '' }}</div>
                            </td>
                            <td class="px-5 py-2.5 whitespace-nowrap text-xs">{{ $s->period->label() }}</td>
                            <td class="px-5 py-2.5 whitespace-nowrap tabular-nums">{{ $s->indicator->targetText() }}</td>
                            <td class="px-5 py-2.5 text-right tabular-nums">
                                <div class="font-semibold">{{ \App\Simulation\Quality\Achievement::format($s->rekap->achievement->result, $s->indicator->unit_label) }}</div>
                                @if ($s->rekap->achievement->result === null && ($lastPoint = $s->lastMeasured()))
                                    <div class="text-xs text-muted">terakhir {{ $lastPoint['period']->shortLabel() }}: {{ \App\Simulation\Quality\Achievement::format($lastPoint['rekap']->achievement->result, $s->indicator->unit_label) }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-2.5">
                                <x-ui.chip :tone="$s->rekap->achievement->outcome->color()">{{ $s->rekap->achievement->outcome->label() }}</x-ui.chip>
                                @if ($s->draftCount() > 0)
                                    <div class="mt-0.5 text-xs text-muted">{{ $s->draftCount() }} draf</div>
                                @endif
                            </td>
                            <td class="px-5 py-2.5">
                                @php($trendValues = array_map(fn ($p) => $p['rekap']->achievement->result, $s->trend))
                                @php($trendTop = max([...array_filter($trendValues, fn ($v) => $v !== null), (float) $s->indicator->target_value, 1]))
                                <div class="flex h-8 w-28 items-end gap-0.5" role="img" aria-label="Tren: {{ collect($s->trend)->map(fn ($p) => $p['period']->shortLabel().' '.\App\Simulation\Quality\Achievement::format($p['rekap']->achievement->result, $s->indicator->unit_label))->implode(', ') }}">
                                    @foreach ($s->trend as $point)
                                        @php($v = $point['rekap']->achievement->result)
                                        <div @class(['flex-1 rounded-t-sm', 'bg-primary-500' => $point['rekap']->achievement->outcome === \App\Enums\MeasurementOutcome::Achieved, 'bg-danger/70' => $point['rekap']->achievement->outcome === \App\Enums\MeasurementOutcome::NotAchieved, 'bg-line' => $v === null])
                                            style="height: {{ $v === null ? 8 : max(8, $v / $trendTop * 100) }}%"></div>
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8"><x-ui.empty-state title="Tidak ada indikator" description="Ubah saringan kategori, unit, atau status." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</div>
