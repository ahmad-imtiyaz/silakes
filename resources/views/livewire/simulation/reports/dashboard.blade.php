@php
    use App\Enums\PaymentMethod;
    use App\Simulation\Reports\ReportTable;

    $num = fn ($v, $d = 1) => $v === null ? '–' : ReportTable::number((float) $v, $d);
    $source = fn (string $tab, array $extra = []) => $canSource ? route('sim.reports.source', [$workspace, ...$this->filterParams(['tab' => $tab, ...$extra])]) : null;
    $total = $visits['total'];
@endphp

<div>
    <x-ui.page-header title="Dasbor operasional" description="Ringkasan pelayanan dihitung langsung dari data ruang simulasi ini. Angkanya sama dengan halaman Rekap dan berkas ekspor untuk saringan yang sama.">
        <x-slot:actions>
            <flux:button icon="table-cells" :href="route('sim.reports.recap', [$workspace, ...$this->filterParams()])" wire:navigate>Rekap & indikator</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <x-sim.report-filters :units="$this->filterUnits" :payers="$this->filterPayers" :preset="$preset" />

    <div wire:loading.class="opacity-60" class="transition-opacity duration-200">
        @if ($total === 0)
            <div class="mb-6 flex items-start gap-3 rounded-2xl border border-primary-200 bg-primary-50/60 p-4 text-sm text-primary-800">
                <flux:icon.information-circle class="mt-0.5 size-5 shrink-0" />
                <p>Belum ada kunjungan pada periode dan saringan ini. Coba periode lain, atau daftarkan pasien di modul Pelayanan. Paket data <strong>“Data Sebulan”</strong> sudah berisi riwayat 30 hari untuk latihan.</p>
            </div>
        @endif

        {{-- Angka utama --}}
        <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            @php
                $tiles = [
                    ['key' => 'visits', 'label' => 'Kunjungan', 'value' => number_format($total, 0, ',', '.'), 'hint' => $visits['new_patients'].' pasien baru · '.$visits['returning'].' pasien lama', 'icon' => 'users', 'href' => $source('kunjungan')],
                    ['key' => 'median_wait', 'label' => 'Median waktu tunggu', 'value' => $wait['median'] === null ? '–' : $num($wait['median']).' menit', 'hint' => $wait['over_60'].' kunjungan menunggu > 60 menit', 'icon' => 'clock', 'href' => $source('kunjungan')],
                    ['key' => 'bor', 'label' => 'BOR', 'value' => $beds['bor'] === null ? '–' : $num($beds['bor']).'%', 'hint' => 'Acuan 60–85% · '.$beds['patient_days'].' hari perawatan', 'icon' => 'home-modern', 'href' => $source('rawat-inap')],
                    ['key' => 'record_first_pass', 'label' => 'RME lengkap saat cek pertama', 'value' => $records['first_pass_percent'] === null ? '–' : $num($records['first_pass_percent']).'%', 'hint' => $records['first_pass'].' dari '.$records['checked'].' RME diperiksa', 'icon' => 'document-check', 'href' => $source('rme')],
                    ['key' => 'revenue', 'label' => 'Pendapatan diterima', 'value' => rupiah($revenue['net']), 'hint' => $revenue['receipts'].' kuitansi'.($revenue['corrections'] < 0 ? ' · koreksi '.rupiah($revenue['corrections']) : ''), 'icon' => 'banknotes', 'href' => $source('pembayaran')],
                ];
                // Ruang Puskesmas: tidak ada tempat tidur; tampilkan contoh indikator program (U-06 → U-03).
                if ($puskesmas) {
                    $first = $programs[0] ?? null;
                    $tiles[2] = ['key' => 'program_coverage', 'label' => $first ? 'Cakupan '.$first['indicator']->code.' · '.$first['previous']->monthStart->translatedFormat('F Y') : 'Cakupan program', 'value' => $first && $first['previous']->total->coverage() !== null ? $num($first['previous']->total->coverage()).'%' : '–', 'hint' => $first ? 'Target '.$num((float) $first['indicator']->target_percent, 1).'% · '.$first['previous']->total->numerator.' dari '.($first['previous']->total->denominator ?? '–').' sasaran' : 'Belum ada indikator program', 'icon' => 'flag', 'href' => route('sim.reports.recap', [$workspace, 'jenis' => 'program_coverage'])];
                }
            @endphp
            @foreach ($tiles as $tile)
                <div class="card flex flex-col p-5" wire:key="tile-{{ $tile['key'] }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon :icon="$tile['icon']" class="size-5" /></span>
                        <x-sim.indicator-info :key="$tile['key']" />
                    </div>
                    <div class="mt-3 min-h-10 text-sm leading-5 text-muted">{{ $tile['label'] }}</div>
                    <div @class(['mt-1 font-display font-extrabold text-ink', 'text-2xl' => mb_strlen($tile['value']) <= 10, 'text-xl' => mb_strlen($tile['value']) > 10])>{{ $tile['value'] }}</div>
                    <div class="mt-0.5 text-xs text-muted">{{ $tile['hint'] }}</div>
                    @if ($tile['href'])
                        <a href="{{ $tile['href'] }}" wire:navigate class="mt-auto inline-flex min-h-9 items-center gap-1 pt-2 text-xs font-semibold text-primary hover:text-primary-700">Lihat data sumber <flux:icon.arrow-right class="size-3.5" /></a>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($quality)
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-white px-5 py-3 text-sm">
                <div class="flex items-center gap-3">
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon.presentation-chart-line class="size-5" /></span>
                    <div>
                        <div class="font-semibold text-ink">Indikator mutu (U-04) · {{ $quality['period'] }}</div>
                        <div class="text-xs text-muted">{{ $quality['tally']['achieved'] }} tercapai · {{ $quality['tally']['not_achieved'] }} tidak tercapai · {{ $quality['tally']['no_data'] }} belum ada data dari {{ $quality['total'] }} indikator aktif (angka tervalidasi)</div>
                    </div>
                </div>
                @if ($quality['href'])
                    <a href="{{ $quality['href'] }}" wire:navigate class="inline-flex min-h-9 items-center gap-1 text-xs font-semibold text-primary hover:text-primary-700">Buka Dashboard Mutu <flux:icon.arrow-right class="size-3.5" /></a>
                @endif
            </div>
        @endif

        <div class="mb-6 grid gap-6 lg:grid-cols-3">
            {{-- Tren kunjungan --}}
            <x-ui.card class="lg:col-span-2">
                <div class="mb-5 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ink">Tren kunjungan per hari</h2>
                        <p class="text-sm text-muted">{{ $this->filters()->periodLabel() }} · {{ number_format($total, 0, ',', '.') }} kunjungan</p>
                    </div>
                    <x-sim.indicator-info key="visits" />
                </div>
                <x-chart.columns :series="$visits['by_day']" unit="kunjungan" height="h-72" />
            </x-ui.card>

            @if ($puskesmas)
            {{-- Cakupan program (ruang Puskesmas) --}}
            <x-ui.card>
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ink">Cakupan program (U-06)</h2>
                        <p class="text-sm text-muted">Orang sasaran dilayani ÷ penyebut, per desa domisili</p>
                    </div>
                    <x-sim.indicator-info key="program_coverage" />
                </div>
                @forelse ($programs as $item)
                    <div class="mb-5 last:mb-0" wire:key="prog-{{ $item['indicator']->id }}">
                        <div class="mb-2 text-sm font-semibold text-ink">{{ $item['indicator']->code }} {{ $item['indicator']->name }} <span class="font-normal text-muted">· target {{ $num((float) $item['indicator']->target_percent) }}%</span></div>
                        @foreach (['previous', 'current'] as $period)
                            @php($result = $item[$period])
                            <div class="mb-2">
                                <div class="text-xs font-semibold uppercase tracking-wide text-muted">{{ $result->monthStart->translatedFormat('F Y') }}</div>
                                <x-chart.bars stacked :scale="100" empty="Belum ada sasaran yang dilayani bulan ini." :items="collect([...$result->rows, $result->total])->map(fn ($row) => [
                                    'label' => $row->region->name ?? 'Gabungan', 'value' => (float) ($row->coverage() ?? 0),
                                    'display' => $row->coverage() === null ? 'penyebut kosong' : $num($row->coverage()).'% ('.$row->numerator.'/'.$row->denominator.')',
                                ])->all()" />
                            </div>
                        @endforeach
                    </div>
                @empty
                    <x-ui.empty-state title="Belum ada indikator program" description="Indikator disusun di menu Profil Program & Indikator." />
                @endforelse
                <a href="{{ route('sim.reports.recap', [$workspace, 'jenis' => 'program_coverage']) }}" wire:navigate class="mt-2 inline-flex min-h-9 items-center gap-1 text-xs font-semibold text-primary hover:text-primary-700">Rekap cakupan per desa <flux:icon.arrow-right class="size-3.5" /></a>
            </x-ui.card>
            @else
            {{-- Tempat tidur --}}
            <x-ui.card>
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-ink">Tempat tidur saat ini</h2>
                        <p class="text-sm text-muted">{{ $beds['beds'] }} tempat tidur · status sekarang</p>
                    </div>
                </div>
                <x-chart.segmented unit="tempat tidur" :parts="[
                    ['label' => 'Terisi', 'value' => $beds['current']['occupied'], 'class' => 'bg-primary', 'text' => 'text-white'],
                    ['label' => 'Kosong', 'value' => $beds['current']['available'], 'class' => 'bg-success', 'text' => 'text-white'],
                    ['label' => 'Dibersihkan', 'value' => $beds['current']['cleaning'], 'class' => 'bg-warning', 'text' => 'text-ink'],
                    ['label' => 'Diblokir', 'value' => $beds['current']['blocked'], 'class' => 'bg-muted', 'text' => 'text-white'],
                ]" />

                <h3 class="mt-6 text-sm font-bold text-ink">Indikator periode ini</h3>
                <dl class="mt-2 divide-y divide-line text-sm">
                    @foreach ([['bor', $beds['bor'], '%'], ['alos', $beds['alos'], 'hari'], ['bto', $beds['bto'], 'kali'], ['toi', $beds['toi'], 'hari']] as [$key, $value, $unitLabel])
                        @php($info = \App\Simulation\Reports\IndicatorCatalog::get($key))
                        <div class="flex items-center gap-2 py-2">
                            <dt class="text-ink-2">{{ strtok($info['name'], ' ') }}</dt>
                            <x-sim.indicator-info :key="$key" />
                            <dd class="ml-auto text-right">
                                <span class="font-semibold tabular-nums text-ink">{{ $value === null ? 'Tidak dapat dihitung' : $num($value, 2).($unitLabel === '%' ? '%' : ' '.$unitLabel) }}</span>
                                <span class="block text-xs text-muted">Acuan {{ $info['reference'] }}</span>
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-ui.card>
            @endif
        </div>

        <div class="mb-6 grid gap-6 lg:grid-cols-3">
            <div class="space-y-6">
                <x-ui.card>
                    <h2 class="mb-3 text-base font-bold text-ink">Kunjungan per unit</h2>
                    <x-chart.bars stacked :items="collect($visits['by_unit'])->sortByDesc('total')->map(fn ($u) => [
                        'label' => $u['name'], 'value' => $u['total'], 'display' => number_format($u['total'], 0, ',', '.'),
                        'href' => $source('kunjungan', ['unit' => $u['id']]),
                        'hint' => $u['name'].': '.$u['total'].' kunjungan ('.$u['new'].' pasien baru, '.$u['admitted'].' dirawat inap)',
                    ])->values()->all()" />
                </x-ui.card>

                <x-ui.card>
                    <h2 class="mb-3 text-base font-bold text-ink">Kunjungan per penjamin</h2>
                    <x-chart.bars stacked :items="collect($visits['by_payer'])->sortByDesc('total')->map(fn ($p) => [
                        'label' => $p['name'], 'value' => $p['total'],
                        'display' => number_format($p['total'], 0, ',', '.').($total > 0 ? ' · '.$num($p['total'] / $total * 100).'%' : ''),
                        'href' => $source('kunjungan', ['penjamin' => $p['id']]),
                    ])->values()->all()" />
                </x-ui.card>
            </div>

            <x-ui.card>
                <div class="mb-3 flex items-start justify-between gap-3">
                    <h2 class="text-base font-bold text-ink">10 besar diagnosis utama</h2>
                    <x-sim.indicator-info key="top_diagnoses" />
                </div>
                <x-chart.bars stacked empty="Belum ada RME final yang dikode pada periode ini." :items="array_map(fn ($d) => [
                    'label' => $d['code'].' · '.$d['description'], 'value' => $d['total'], 'display' => $d['total'].' · '.$num($d['percent']).'%',
                    'hint' => $d['code'].' '.$d['description'].': '.$d['total'].' kasus',
                ], $diagnoses['rows'])" />
                <p class="mt-2 text-xs text-muted">Diagnosis utama pada RME final yang sudah dikode. Kode dari daftar kode latihan.</p>
            </x-ui.card>

            <div class="space-y-6">
                <x-ui.card>
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-ink">Median waktu tunggu per unit</h2>
                            <p class="text-sm text-muted">Dari daftar sampai mulai dilayani</p>
                        </div>
                        <x-sim.indicator-info key="median_wait" />
                    </div>
                    <x-chart.bars stacked :items="collect($wait['by_unit'])->map(fn ($u) => [
                        'label' => $u['name'], 'value' => $u['median'] ?? 0, 'display' => $u['median'] === null ? '–' : $num($u['median']).' menit',
                        'hint' => $u['name'].': median '.$num($u['median']).' menit, rata-rata '.$num($u['average']).' menit, '.$u['count'].' kunjungan',
                    ])->values()->all()" />
                </x-ui.card>

                <x-ui.card>
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-ink">Pendapatan per cara bayar</h2>
                            <p class="text-sm text-muted">Sebelum koreksi · bersih {{ rupiah($revenue['net']) }}</p>
                        </div>
                        <x-sim.indicator-info key="revenue" />
                    </div>
                    <x-chart.bars stacked empty="Belum ada pembayaran pada periode ini." :items="array_map(fn ($m) => [
                        'label' => PaymentMethod::from($m)->label(), 'value' => $revenue['by_method'][$m], 'display' => rupiah($revenue['by_method'][$m]),
                        'href' => $source('pembayaran'),
                    ], array_keys($revenue['by_method']))" />
                </x-ui.card>
            </div>
        </div>

        <p class="text-xs text-muted">Kunjungan batal tidak dihitung ({{ $visits['cancelled'] }} pada periode ini). Indikator tempat tidur memakai seluruh tempat tidur fasilitas, tidak terpengaruh saringan unit dan penjamin. Klik ikon <span class="font-semibold">i</span> untuk melihat definisi dan rumus setiap angka.</p>
    </div>
</div>
