<div>
    <x-ui.page-header title="Penilaian Kinerja" :description="'Kepala Unit menyusun penilaian kinerja per periode dari sasaran kerja (hasil kerja uraian jabatan berlaku), lalu aplikasi menghitung nilai dari data yang sudah ada: sasaran kerja '.angka($weights['S']).'%, kehadiran sesuai jadwal '.angka($weights['H']).'%, jam pelatihan '.angka($weights['L']).'%, dan dokumen izin '.angka($weights['D']).'%. Pegawai menanggapi, lalu Bagian SDM menetapkan. Rencana pengembangan menjadi kebutuhan pelatihan P-2.'">
        <x-slot:actions>
            @if ($canAssess)
                <flux:button variant="primary" icon="plus" :href="route('sim.hr.performance.create', $workspace)" wire:navigate>Susun penilaian</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Draf atau dikembalikan" :value="$stats['draft']" icon="pencil-square" tone="primary" hint="Disusun Kepala Unit" />
        <x-ui.stat label="Menunggu tanggapan pegawai" :value="$stats['submitted']" icon="chat-bubble-left-right" tone="sky" />
        <x-ui.stat label="Menunggu penetapan" :value="$stats['responded']" icon="clock" tone="warning" hint="Ditetapkan Bagian SDM" />
        <x-ui.stat label="Ditetapkan" :value="$stats['finalized']" icon="check-badge" tone="success" :hint="$stats['average'] !== null ? 'Rata-rata nilai '.angka($stats['average'], 2) : 'Belum ada nilai'" />
    </div>

    @if ($canRespond && $stats['submitted'] > 0)
        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.bell-alert class="size-5" />
            <span>{{ $stats['submitted'] }} penilaian kinerja menunggu tanggapan Anda sebagai Pegawai (setuju atau keberatan).</span>
        </div>
    @endif
    @if ($canFinalize && $stats['responded'] > 0)
        <div class="mb-6 flex flex-wrap items-center gap-3 rounded-2xl border border-warning bg-warning-bg p-4 text-sm text-warning-text">
            <flux:icon.bell-alert class="size-5" />
            <span>{{ $stats['responded'] }} penilaian kinerja sudah ditanggapi pegawai dan menunggu penetapan Bagian SDM.</span>
        </div>
    @endif

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian penilaian kinerja">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>{{ $label }}</button>
            @endforeach
        </div>
        <div class="w-60">
            <flux:select wire:model.live="unit" aria-label="Unit">
                <flux:select.option value="">Semua unit</flux:select.option>
                @foreach ($units as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
    </div>

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        @if ($tab === 'penilaian')
            @if ($reviews->isEmpty())
                <x-ui.empty-state image="kosong-data" title="Belum ada penilaian kinerja" description="Kepala Unit menyusun penilaian kinerja untuk pegawai di unitnya. Jabatan pegawai harus punya uraian jabatan yang disetujui dan berlaku." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Nomor</th>
                                <th class="px-4 py-2.5">Pegawai</th>
                                <th class="px-4 py-2.5">Periode</th>
                                <th class="px-4 py-2.5 text-right">Nilai</th>
                                <th class="px-4 py-2.5">Predikat</th>
                                <th class="px-5 py-2.5">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($reviews as $review)
                                <tr wire:key="pkp-{{ $review->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><a href="{{ route('sim.hr.performance', [$workspace, $review->id]) }}" wire:navigate class="font-mono text-xs font-semibold text-primary hover:text-primary-700">{{ $review->review_number }}</a></td>
                                    <td class="px-4 py-3"><div class="font-medium text-ink">{{ $review->employee->name }}</div><div class="text-xs text-muted">{{ $review->employee->employee_number }} · {{ $review->employee->profession }} · {{ $review->employee->serviceUnit?->name }}</div></td>
                                    <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $review->period_start->translatedFormat('d M Y') }} – {{ $review->period_end->translatedFormat('d M Y') }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-ink">{{ $review->score !== null ? angka($review->score, 2) : '–' }}</td>
                                    <td class="px-4 py-3">@if ($review->rating)<x-ui.chip :tone="$review->rating->color()">{{ $review->rating->label() }}</x-ui.chip>@else<span class="text-xs text-muted">Dihitung saat diajukan</span>@endif</td>
                                    <td class="px-5 py-3"><x-ui.chip :tone="$review->status->color()" dot>{{ $review->status->label() }}</x-ui.chip></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @else
            @if ($employees->isEmpty())
                <x-ui.empty-state title="Tidak ada pegawai aktif" description="Tidak ada pegawai aktif yang cocok dengan saringan unit ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Pegawai</th>
                                <th class="px-4 py-2.5">Penilaian terakhir ditetapkan</th>
                                <th class="px-4 py-2.5">Sedang berjalan</th>
                                <th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($employees as $employee)
                                @php $last = $latest[$employee->id] ?? null; $running = $open[$employee->id] ?? null; @endphp
                                <tr wire:key="emp-{{ $employee->id }}" class="hover:bg-surface/60">
                                    <td class="px-5 py-3"><a href="{{ route('sim.hr.employee', [$workspace, $employee->id]) }}" wire:navigate class="font-medium text-ink hover:text-primary">{{ $employee->name }}</a><div class="text-xs text-muted">{{ $employee->employee_number }} · {{ $employee->profession }} · {{ $employee->serviceUnit?->name }}</div></td>
                                    <td class="px-4 py-3">
                                        @if ($last)
                                            <a href="{{ route('sim.hr.performance', [$workspace, $last->id]) }}" wire:navigate class="font-semibold text-ink hover:text-primary">{{ angka($last->score, 2) }}</a>
                                            <x-ui.chip :tone="$last->rating?->color() ?? 'gray'">{{ $last->rating?->label() }}</x-ui.chip>
                                            <div class="text-xs text-muted">{{ $last->period_start->translatedFormat('d M Y') }} – {{ $last->period_end->translatedFormat('d M Y') }}</div>
                                        @else
                                            <span class="text-xs text-muted">Belum ada</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($running)
                                            <a href="{{ route('sim.hr.performance', [$workspace, $running->id]) }}" wire:navigate><x-ui.chip :tone="$running->status->color()">{{ $running->review_number }} · {{ $running->status->label() }}</x-ui.chip></a>
                                        @else
                                            <span class="text-xs text-muted">–</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        @if ($canAssess && ! $running)
                                            <flux:button size="sm" icon="document-plus" :href="route('sim.hr.performance.create', [$workspace, 'pegawai' => $employee->id])" wire:navigate>Susun penilaian</flux:button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endif
    </x-ui.card>
</div>
