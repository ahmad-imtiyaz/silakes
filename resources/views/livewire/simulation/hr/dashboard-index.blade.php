<div>
    <x-ui.page-header title="Dasbor Ketenagaan" description="Sebaran pegawai, kebutuhan dan kekurangan tenaga, cuti, kehadiran, dokumen yang memerlukan tindak lanjut, dan siklus pegawai (rekrutmen sampai akhir masa kerja). Angka di layar sama dengan laporan cetak dan ekspor.">
        <x-slot:actions>
            <div class="w-44"><flux:input type="month" wire:model.live="month" aria-label="Bulan" /></div>
            <flux:button icon="printer" :href="route('sim.hr.dashboard.print', [$workspace, 'bulan' => $month])" target="_blank">Cetak laporan SDM</flux:button>
            <flux:dropdown>
                <flux:button icon="arrow-down-tray" icon:trailing="chevron-down">Ekspor</flux:button>
                <flux:menu>
                    <flux:menu.item :href="route('sim.hr.dashboard.export', [$workspace, 'xlsx', 'bulan' => $month])">Excel (.xlsx)</flux:menu.item>
                    <flux:menu.item :href="route('sim.hr.dashboard.export', [$workspace, 'csv', 'bulan' => $month])">CSV (.csv)</flux:menu.item>
                </flux:menu>
            </flux:dropdown>
        </x-slot:actions>
    </x-ui.page-header>

    <div wire:loading.delay class="mb-3 h-1 w-full animate-pulse rounded bg-primary-200"></div>

    <div class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat class="h-full" label="Pegawai aktif" :value="$data['employees']['active']" icon="user-group" :hint="$data['employees']['inactive'].' pegawai tidak aktif'" />
        <x-ui.stat class="h-full" label="Kekurangan tenaga" :value="$shortage === 0 ? '0' : abs($shortage).' orang'" icon="user-minus" :tone="$shortage < 0 ? 'danger' : 'success'" :hint="$data['workforce'] === [] ? 'Belum ada lembar ABK final' : 'Dari '.count($data['workforce']).' lembar ABK final'" />
        <x-ui.stat class="h-full" label="Hari cuti disetujui" :value="$data['leave']['approved_days']" icon="calendar" tone="sky" :hint="$data['leave']['submitted'].' pengajuan menunggu persetujuan'" />
        <x-ui.stat class="h-full" label="Persen hadir" :value="$data['attendance']['rate'] === null ? '–' : angka($data['attendance']['rate']).'%'" icon="check-badge" tone="teal" :hint="$data['attendance']['present'].' hadir dari '.($data['attendance']['scheduled'] - $data['attendance']['on_leave']).' jadwal (tanpa cuti)'" />
    </div>

    <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        @php($canSeeDocuments = \App\Simulation\Hr\HrAccess::canOpen())
        @foreach ([['expired', 'Dokumen kedaluwarsa', 'exclamation-triangle', 'text-danger-text bg-danger-bg', 'pengingat'], ['expiring', 'Segera berakhir (≤ '.$settings->reminderDays.' hari)', 'clock', 'text-warning-text bg-warning-bg', 'pengingat'], ['pending', 'Menunggu verifikasi', 'shield-exclamation', 'text-sky bg-primary-50', 'menunggu'], ['missing', 'Pegawai dengan dokumen wajib belum ada', 'document-minus', 'text-danger-text bg-danger-bg', 'wajib']] as [$key, $label, $icon, $tone, $filter])
            @php($tag = $canSeeDocuments ? 'a' : 'div')
            <{{ $tag }} @if ($canSeeDocuments) href="{{ route('sim.hr.documents', [$workspace, 'saringan' => $filter]) }}" wire:navigate @endif
                class="flex items-center gap-3 rounded-2xl border border-line bg-white p-3 {{ $canSeeDocuments ? 'transition hover:border-primary-200 hover:bg-primary-50/50' : '' }}">
                <div class="grid size-9 shrink-0 place-items-center rounded-xl {{ $tone }}"><flux:icon :icon="$icon" class="size-5" /></div>
                <div class="min-w-0 flex-1 text-sm text-ink-2">{{ $label }}</div>
                <div class="font-display text-xl font-extrabold text-ink">{{ $data['documents'][$key] }}</div>
            </{{ $tag }}>
        @endforeach
    </div>
    <p class="-mt-4 mb-6 text-xs text-muted">Sebaran pegawai dan dokumen memakai keadaan hari ini; cuti dan kehadiran mengikuti bulan {{ $data['period']['start']->translatedFormat('F Y') }} (kehadiran hanya shift yang sudah selesai).</p>

    <div class="mb-6 grid gap-6 lg:grid-cols-2">
        <x-ui.card>
            <h2 class="mb-1 text-base font-extrabold text-primary-900">Pegawai aktif per unit</h2>
            <p class="mb-4 text-xs text-muted">Rincian per profesi ada di tabel di bawah.</p>
            <x-chart.bars :items="collect($data['employees']['units'])->map(fn ($u) => ['label' => $u['unit'], 'value' => $u['total'], 'display' => $u['total'].' orang', 'hint' => $u['unit'].': '.collect($u['professions'])->map(fn ($n, $p) => $p.' '.$n)->join(', ')])->all()" label-width="w-44" empty="Belum ada pegawai aktif." />
        </x-ui.card>
        <x-ui.card>
            <h2 class="mb-1 text-base font-extrabold text-primary-900">Kebutuhan vs tersedia</h2>
            <p class="mb-4 text-xs text-muted">Dari lembar ABK final terbaru per unit dan profesi.</p>
            @forelse ($data['workforce'] as $row)
                <div class="mb-3 flex items-center gap-3 rounded-xl border border-line px-4 py-3">
                    <div class="min-w-0 flex-1">
                        <div class="font-semibold text-ink">{{ $row['profession'] }} · {{ $row['unit'] }}</div>
                        <div class="text-xs text-muted">{{ $row['analysis']->analysis_number }} ({{ $row['analysis']->year }}) · butuh {{ $row['required'] }}, tersedia {{ $row['available'] }}{{ $row['current'] !== $row['available'] ? ', aktif saat ini '.$row['current'] : '' }}</div>
                    </div>
                    <x-ui.chip :tone="$row['gap'] < 0 ? 'danger' : ($row['gap'] > 0 ? 'info' : 'success')">{{ $row['gap'] < 0 ? 'Kurang '.abs($row['gap']) : ($row['gap'] > 0 ? 'Lebih '.$row['gap'] : 'Cukup') }}</x-ui.chip>
                </div>
            @empty
                <x-ui.empty-state title="Belum ada lembar ABK final" description="Susun dan finalisasi lembar ABK di menu Analisis Beban Kerja untuk melihat kebutuhan dan kekurangan tenaga." />
            @endforelse
        </x-ui.card>
    </div>

    @php($cycle = $data['lifecycle'])
    @php($cycleLinks = \App\Simulation\Hr\HrAccess::canOpenLifecycle())
    <x-ui.card class="mb-6">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div class="min-w-0 flex-1">
                <h2 class="text-base font-extrabold text-primary-900">Siklus pegawai</h2>
                <p class="text-xs text-muted">Rekrutmen sampai akhir masa kerja. Pegawai baru, mutasi, dan pegawai keluar mengikuti bulan {{ $data['period']['start']->translatedFormat('F Y') }}; angka lain keadaan hari ini.</p>
            </div>
            <div class="shrink-0 rounded-xl bg-primary-50 px-4 py-2 sm:text-right">
                <div class="text-xs text-primary-700">Angka pergantian pegawai</div>
                <div class="font-display text-2xl font-extrabold text-primary-900">{{ $cycle['turnover'] === null ? '–' : angka($cycle['turnover'], 2).'%' }}</div>
                <div class="text-xs text-muted">{{ $cycle['leavers'] }} keluar ÷ rata-rata {{ angka(($cycle['active_start'] + $cycle['active_end']) / 2, 1) }} pegawai aktif</div>
            </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([
                ['Lowongan terbuka', $cycle['open_requests'], $cycle['applicants'].' pelamar', 'megaphone', 'sim.hr.recruitment', []],
                ['Pegawai baru bulan ini', $cycle['new_hires'], $cycle['in_orientation'].' dalam masa orientasi', 'user-plus', 'sim.hr.orientations', []],
                ['SPK segera berakhir', $cycle['spk']['expiring'], $cycle['spk']['missing'].' tenaga kesehatan tanpa SPK berlaku', 'shield-check', 'sim.hr.credentials', ['keadaan' => 'expiring']],
                ['Rata-rata jam pelatihan', angka($cycle['training_average'], 1).' jam', '12 bulan terakhir per pegawai aktif', 'academic-cap', 'sim.hr.trainings', ['tab' => 'jam']],
                ['Mutasi berlaku bulan ini', $cycle['transfers'], 'Rotasi, promosi, penyesuaian jabatan', 'arrows-right-left', 'sim.hr.changes', []],
                ['Pegawai keluar bulan ini', $cycle['leavers'], 'Hari kerja terakhir dalam bulan ini', 'user-minus', 'sim.hr.changes', ['tab' => 'akhir']],
            ] as [$label, $value, $hint, $icon, $route, $query])
                @php($tag = $cycleLinks ? 'a' : 'div')
                <{{ $tag }} @if ($cycleLinks) href="{{ route($route, [$workspace, ...$query]) }}" wire:navigate @endif
                    class="flex items-center gap-3 rounded-2xl border border-line bg-white p-3 {{ $cycleLinks ? 'transition hover:border-primary-200 hover:bg-primary-50/50' : '' }}">
                    <div class="grid size-9 shrink-0 place-items-center rounded-xl bg-primary-50 text-primary"><flux:icon :icon="$icon" class="size-5" /></div>
                    <div class="min-w-0 flex-1"><div class="text-sm text-ink-2">{{ $label }}</div><div class="text-xs text-muted">{{ $hint }}</div></div>
                    <div class="font-display text-xl font-extrabold text-ink">{{ $value }}</div>
                </{{ $tag }}>
            @endforeach
            <div class="rounded-2xl border border-line bg-white p-3 sm:col-span-2">
                <div class="mb-2 text-sm text-ink-2">Predikat penilaian kinerja terakhir yang ditetapkan</div>
                <x-chart.bars :items="collect($cycle['ratings'])->map(fn ($n, $label) => ['label' => $label, 'value' => $n, 'display' => $n.' pegawai'])->values()->all()" label-width="w-28" empty="Belum ada penilaian kinerja yang ditetapkan." />
            </div>
        </div>
    </x-ui.card>

    <h2 class="mb-3 text-lg font-extrabold text-primary-900">Laporan SDM per periode · {{ $data['period']['start']->translatedFormat('F Y') }}</h2>
    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($report->sections as $section)
            <x-finance.report-section :section="$section" :class="$loop->first || count($section->columns) > 3 ? 'lg:col-span-2' : ''" />
        @endforeach
    </div>
</div>
