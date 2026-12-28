<div>
    <x-ui.page-header title="Kehadiran, Cuti & Lembur" description="Presensi dicocokkan dengan jadwal dinas. Pegawai mengajukan cuti dan lembur, Kepala Unit memutuskan, Bagian SDM mengoreksi presensi dan meneruskan rekap lembur yang disetujui ke keuangan.">
        <x-slot:actions>
            <flux:button icon="printer" :href="route('sim.hr.attendance.print', [$workspace, ...$printPeriod, 'unit' => $unit])" target="_blank">Cetak rekap</flux:button>
            <flux:dropdown>
                <flux:button icon="arrow-down-tray" icon:trailing="chevron-down">Ekspor</flux:button>
                <flux:menu>
                    <flux:menu.item :href="route('sim.hr.attendance.export', [$workspace, 'xlsx', ...$printPeriod, 'unit' => $unit])">Excel (.xlsx)</flux:menu.item>
                    <flux:menu.item :href="route('sim.hr.attendance.export', [$workspace, 'csv', ...$printPeriod, 'unit' => $unit])">CSV (.csv)</flux:menu.item>
                </flux:menu>
            </flux:dropdown>
            @if ($canRequestLeave)
                <flux:button icon="calendar" wire:click="openLeaveForm">Ajukan cuti</flux:button>
                <flux:button variant="primary" icon="clock" wire:click="openOvertimeForm">Ajukan lembur</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian kehadiran">
            @foreach ($tabs as $key => $label)
                @php($badge = match ($key) { 'cuti' => $pendingCount['leave'], 'lembur' => $pendingCount['overtime'], default => 0 })
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                    {{ $label }}
                    @if ($badge > 0)
                        <span @class(['ml-1 rounded-full px-1.5 text-xs', 'bg-white/20' => $tab === $key, 'bg-primary-50 text-primary-700' => $tab !== $key])>{{ $badge }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        @if ($tab === 'kehadiran')
            <div class="w-40"><flux:input type="date" wire:model.live="from" label="Dari" /></div>
            <div class="w-40"><flux:input type="date" wire:model.live="to" label="Sampai" /></div>
        @elseif ($tab === 'rekap')
            <div class="w-44"><flux:input type="month" wire:model.live="month" label="Bulan" /></div>
        @endif
        <div class="w-56">
            <flux:select wire:model.live="unit" :label="$tab === 'kehadiran' ? 'Unit jadwal' : 'Unit pegawai'">
                <flux:select.option value="">Semua unit</flux:select.option>
                @foreach ($units as $option)
                    <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                @endforeach
            </flux:select>
        </div>
        @if ($tab !== 'rekap')
            <div class="w-56"><flux:input wire:model.live.debounce.400ms="search" icon="magnifying-glass" label="Cari pegawai" placeholder="Nama atau nomor pegawai" /></div>
            <div class="w-52">
                <flux:select wire:model.live="status" label="Status">
                    <flux:select.option value="">Semua status</flux:select.option>
                    @if ($tab === 'kehadiran')
                        <flux:select.option value="tindak">Perlu tindak lanjut</flux:select.option>
                        @foreach ($statuses as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    @else
                        @foreach (\App\Enums\HrRequestStatus::cases() as $option)
                            <flux:select.option value="{{ $option->value }}">{{ $option->label() }}</flux:select.option>
                        @endforeach
                    @endif
                </flux:select>
            </div>
        @endif
        <div wire:loading.delay class="pb-2 text-xs text-muted">Memuat…</div>
    </div>

    @if ($tab === 'kehadiran')
        <div class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Terlambat" :value="$counts['late']" icon="clock" tone="warning" :hint="'Lebih dari '.$settings->lateToleranceMinutes.' menit setelah jam mulai'" />
            <x-ui.stat label="Pulang cepat" :value="$counts['early']" icon="arrow-left-start-on-rectangle" tone="warning" :hint="'Lebih dari '.$settings->lateToleranceMinutes.' menit sebelum jam selesai'" />
            <x-ui.stat label="Presensi tidak lengkap" :value="$counts['incomplete']" icon="question-mark-circle" tone="sky" hint="Tanpa jam pulang setelah shift selesai" />
            <x-ui.stat label="Tidak hadir" :value="$counts['absent']" icon="x-circle" tone="danger" hint="Tanpa presensi dan tanpa cuti" />
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($rows->isEmpty())
                <x-ui.empty-state title="Tidak ada data kehadiran" description="Coba rentang tanggal, unit, atau status lain." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Tanggal &amp; shift</th>
                                <th class="px-4 py-2.5">Pegawai</th>
                                <th class="px-4 py-2.5">Masuk</th>
                                <th class="px-4 py-2.5">Pulang</th>
                                <th class="px-4 py-2.5">Hasil pencocokan</th>
                                @if ($canCorrect)<th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($rows as $i => $row)
                                <tr wire:key="att-{{ $row->shift?->id ?? 'x' }}-{{ $row->attendance?->id ?? 'n' }}-{{ $i }}" class="align-top hover:bg-surface/60">
                                    <td class="whitespace-nowrap px-5 py-3">
                                        <div class="font-semibold text-ink">{{ ($row->shift?->shift_date ?? $row->attendance?->work_date)?->translatedFormat('D, d M Y') }}</div>
                                        <div class="text-xs text-muted">{{ $row->shift ? $row->shift->shiftType->name.' '.$row->shift->shiftType->timeRange().' · '.$row->shift->serviceUnit?->name : 'Tanpa jadwal' }}</div>
                                    </td>
                                    <td class="px-4 py-3"><div class="text-ink">{{ $row->employee->name }}</div><div class="text-xs text-muted"><span class="font-mono">{{ $row->employee->employee_number }}</span> · {{ $row->employee->profession }}</div></td>
                                    <td class="whitespace-nowrap px-4 py-3 tabular-nums text-ink-2">{{ $row->attendance?->clock_in?->format('H.i') ?? '–' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 tabular-nums text-ink-2">{{ $row->attendance?->clock_out?->format('H.i') ?? '–' }}@if ($row->attendance?->clock_out && $row->attendance->clock_in && ! $row->attendance->clock_out->isSameDay($row->attendance->clock_in))<span class="text-xs text-muted"> (+1)</span>@endif</td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            <x-ui.chip :tone="$row->status->color()" dot>{{ $row->status->label() }}{{ $row->late ? ' '.$row->lateMinutes.' mnt' : '' }}</x-ui.chip>
                                            @if ($row->late && $row->early)<x-ui.chip tone="warning">Pulang cepat {{ $row->earlyMinutes }} mnt</x-ui.chip>@endif
                                            @if ($row->late && $row->incomplete)<x-ui.chip tone="warning">Presensi tidak lengkap</x-ui.chip>@endif
                                            @if ($row->status === \App\Enums\AttendanceStatus::EarlyLeave)<span class="text-xs text-muted">{{ $row->earlyMinutes }} mnt lebih awal</span>@endif
                                            @if ($row->attendance?->isCorrected())<x-ui.chip tone="info">{{ $row->attendance->source === \App\Enums\AttendanceSource::Manual ? 'Dicatat manual' : 'Dikoreksi' }}</x-ui.chip>@endif
                                        </div>
                                        @if ($row->leave)<div class="mt-1 text-xs text-muted">{{ $row->leave->leave_number }} · {{ $row->leave->leave_type->label() }}</div>@endif
                                        @if ($row->attendance?->correction_reason)<div class="mt-1 max-w-64 text-xs text-muted">Alasan: {{ $row->attendance->correction_reason }}</div>@endif
                                    </td>
                                    @if ($canCorrect)
                                        <td class="whitespace-nowrap px-5 py-3 text-right">
                                            @if ($row->attendance)
                                                <flux:button size="sm" variant="ghost" icon="pencil-square" wire:click="openCorrection({{ $row->attendance->id }})">Koreksi</flux:button>
                                            @elseif ($row->shift && $row->status === \App\Enums\AttendanceStatus::Absent)
                                                <flux:button size="sm" variant="ghost" icon="plus" wire:click="openManual({{ $row->shift->id }})">Catat manual</flux:button>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($rows->hasPages())
                    <div class="border-t border-line px-5 py-3">{{ $rows->links() }}</div>
                @endif
            @endif
        </x-ui.card>
        <p class="mt-3 text-xs text-muted">Presensi berasal dari mesin presensi tiruan (data paket) dan catatan manual. Toleransi terlambat dan pulang cepat {{ $settings->lateToleranceMinutes }} menit. Rentang paling panjang {{ \App\Livewire\Simulation\Hr\AttendanceIndex::MAX_DAYS }} hari.</p>
    @elseif ($tab === 'cuti' || $tab === 'lembur')
        @php($isLeave = $tab === 'cuti')
        <div class="mb-4 grid gap-4 sm:grid-cols-3">
            <x-ui.stat label="Menunggu persetujuan" :value="$requestCounts['submitted']" icon="inbox" tone="sky" hint="Diputuskan Kepala Unit" />
            <x-ui.stat label="Disetujui" :value="$requestCounts['approved']" icon="check-circle" tone="success" />
            <x-ui.stat label="Ditolak" :value="$requestCounts['rejected']" icon="x-circle" tone="danger" />
        </div>

        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($requests->isEmpty())
                <x-ui.empty-state :title="$isLeave ? 'Belum ada pengajuan cuti' : 'Belum ada pengajuan lembur'" :description="$canRequestLeave ? 'Ajukan atas nama pegawai fiktif lewat tombol di atas.' : 'Coba saringan lain.'" />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Nomor</th>
                                <th class="px-4 py-2.5">Pegawai</th>
                                @if ($isLeave)
                                    <th class="px-4 py-2.5">Jenis</th>
                                    <th class="px-4 py-2.5">Tanggal</th>
                                    <th class="px-4 py-2.5 text-center">Hari</th>
                                @else
                                    <th class="px-4 py-2.5">Tanggal &amp; jam</th>
                                    <th class="px-4 py-2.5 text-center">Jam</th>
                                    <th class="px-4 py-2.5 text-right">Biaya</th>
                                @endif
                                <th class="px-4 py-2.5">Alasan</th>
                                <th class="px-4 py-2.5">Status</th>
                                @if ($isLeave ? $canDecideLeave : $canDecideOvertime)<th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($requests as $request)
                                <tr wire:key="request-{{ $request->id }}" class="align-top hover:bg-surface/60">
                                    <td class="whitespace-nowrap px-5 py-3 font-mono text-xs font-semibold text-ink">{{ $isLeave ? $request->leave_number : $request->overtime_number }}</td>
                                    <td class="min-w-44 px-4 py-3"><div class="text-ink">{{ $request->employee->name }}</div><div class="text-xs text-muted"><span class="font-mono">{{ $request->employee->employee_number }}</span> · {{ $request->employee->serviceUnit?->name }}</div></td>
                                    @if ($isLeave)
                                        <td class="min-w-28 px-4 py-3 text-ink-2">{{ $request->leave_type->label() }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $request->start_date->translatedFormat('d M Y') }}@if (! $request->start_date->isSameDay($request->end_date)) – {{ $request->end_date->translatedFormat('d M Y') }}@endif</td>
                                        <td class="px-4 py-3 text-center tabular-nums">{{ $request->days }}</td>
                                    @else
                                        <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $request->work_date->translatedFormat('d M Y') }}<div class="text-xs text-muted">{{ $request->timeRange() }}</div></td>
                                        <td class="px-4 py-3 text-center tabular-nums">{{ angka($request->hours) }}</td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">
                                            {{ $request->status === \App\Enums\HrRequestStatus::Approved ? rupiah($request->amount) : '–' }}
                                            @if ($request->recap)<div class="font-mono text-[11px] text-muted">{{ $request->recap->recap_number }}</div>@endif
                                        </td>
                                    @endif
                                    <td class="min-w-40 max-w-64 px-4 py-3 text-ink-2">{{ $request->reason }}</td>
                                    <td class="px-4 py-3">
                                        <x-ui.chip :tone="$request->status->color()">{{ $request->status->label() }}</x-ui.chip>
                                        @if ($request->decided_at)
                                            <div class="mt-1 text-xs text-muted">{{ $request->decided_at->translatedFormat('d M Y H.i') }}{{ $request->decider ? ' · '.$request->decider->name : '' }}</div>
                                        @endif
                                        @if ($request->decision_note)<div class="mt-1 max-w-56 text-xs text-muted">{{ $request->decision_note }}</div>@endif
                                    </td>
                                    @if ($isLeave ? $canDecideLeave : $canDecideOvertime)
                                        <td class="whitespace-nowrap px-5 py-3 text-right">
                                            @if ($request->status === \App\Enums\HrRequestStatus::Submitted)
                                                <div class="flex flex-col items-stretch gap-1.5">
                                                    <flux:button size="sm" icon="check" wire:click="{{ $isLeave ? 'openApproveLeave' : 'openApproveOvertime' }}({{ $request->id }})">Setujui</flux:button>
                                                    <flux:button size="sm" variant="ghost" icon="no-symbol" wire:click="{{ $isLeave ? 'openRejectLeave' : 'openRejectOvertime' }}({{ $request->id }})">Tolak</flux:button>
                                                </div>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($requests->hasPages())
                    <div class="border-t border-line px-5 py-3">{{ $requests->links() }}</div>
                @endif
            @endif
        </x-ui.card>
        <p class="mt-3 text-xs text-muted">
            @if ($isLeave)
                Jatah cuti tahunan {{ $settings->annualLeaveDays }} hari per tahun (angka latihan). Jumlah hari = hari kalender. Cuti yang disetujui membuat penugasan pegawai pada tanggal itu berstatus "perlu pengganti" di menu Jadwal &amp; Shift.
            @else
                Lembur di luar jam dinas sendiri, kelipatan 30 menit, paling lama 12 jam. Biaya = jam × tarif lembur per jam pegawai (angka fiktif, dibekukan saat disetujui); bukan rumus upah lembur resmi.
            @endif
        </p>
    @else
        <div class="grid gap-6">
            @foreach ($report->sections as $section)
                <x-finance.report-section :section="$section" />
            @endforeach

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
                    <div>
                        <h2 class="text-base font-extrabold text-primary-900">Rekap lembur disetujui untuk keuangan · {{ $monthStart->translatedFormat('F Y') }}</h2>
                        <p class="text-xs text-muted">Lembur disetujui pada bulan ini yang belum direkap, dirinci per pusat biaya dan pegawai. Setelah diteruskan, rekap dibekukan dengan nomor RLB- dan bisa ditarik Bagian Keuangan di lembar biaya (U-05B).</p>
                    </div>
                    @if ($canCorrect && $pending->isNotEmpty() && $canForwardMonth)
                        <flux:button variant="primary" icon="paper-airplane" wire:click="openForward">Teruskan ke keuangan</flux:button>
                    @endif
                </div>
                @if ($pending->isEmpty())
                    <p class="px-5 py-6 text-center text-sm text-muted">Tidak ada lembur disetujui yang belum direkap pada bulan ini.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Pusat biaya</th><th class="px-4 py-2.5">Pegawai</th><th class="px-4 py-2.5">Nomor lembur</th><th class="px-4 py-2.5 text-right">Jam</th><th class="px-5 py-2.5 text-right">Biaya</th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($pendingBreakdown as $center)
                                    @foreach ($center['employees'] as $person)
                                        <tr wire:key="pending-{{ $center['cost_center_id'] ?? 'none' }}-{{ $person['employee_id'] }}">
                                            <td class="px-5 py-2.5 text-ink">@if ($loop->first){{ $center['cost_center_code'] ?? '–' }} {{ $center['cost_center_name'] ?? 'Tanpa pusat biaya' }}@endif</td>
                                            <td class="px-4 py-2.5 text-ink-2"><span class="font-mono text-xs">{{ $person['employee_number'] }}</span> {{ $person['name'] }}</td>
                                            <td class="px-4 py-2.5 font-mono text-xs text-muted">{{ implode(', ', $person['numbers']) }}</td>
                                            <td class="px-4 py-2.5 text-right tabular-nums">{{ angka($person['hours']) }}</td>
                                            <td class="px-5 py-2.5 text-right tabular-nums">{{ rupiah($person['amount']) }}</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-line bg-surface font-semibold">
                                <tr><td class="px-5 py-2.5" colspan="3">Jumlah</td><td class="px-4 py-2.5 text-right tabular-nums">{{ angka(collect($pendingBreakdown)->sum('hours')) }}</td><td class="px-5 py-2.5 text-right tabular-nums">{{ rupiah(collect($pendingBreakdown)->sum('amount')) }}</td></tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </x-ui.card>

            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="border-b border-line px-5 py-3">
                    <h2 class="text-base font-extrabold text-primary-900">Rekap lembur yang sudah diteruskan</h2>
                </div>
                @if ($forwarded->isEmpty())
                    <p class="px-5 py-6 text-center text-sm text-muted">Belum ada rekap lembur yang diteruskan ke keuangan.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                                <tr><th class="px-5 py-2.5">Nomor</th><th class="px-4 py-2.5">Bulan</th><th class="px-4 py-2.5">Pusat biaya</th><th class="px-4 py-2.5 text-right">Jam</th><th class="px-4 py-2.5 text-right">Biaya</th><th class="px-4 py-2.5">Diteruskan</th><th class="px-5 py-2.5"><span class="sr-only">Cetak</span></th></tr>
                            </thead>
                            <tbody class="divide-y divide-line">
                                @foreach ($forwarded as $recap)
                                    <tr wire:key="recap-{{ $recap->id }}">
                                        <td class="px-5 py-2.5 font-mono text-xs font-semibold text-ink">{{ $recap->recap_number }}</td>
                                        <td class="px-4 py-2.5 text-ink-2">{{ $recap->period->translatedFormat('F Y') }}</td>
                                        <td class="px-4 py-2.5 text-ink-2">{{ collect($recap->breakdown)->pluck('cost_center_code')->filter()->implode(', ') }}</td>
                                        <td class="px-4 py-2.5 text-right tabular-nums">{{ angka($recap->total_hours) }}</td>
                                        <td class="px-4 py-2.5 text-right tabular-nums">{{ rupiah($recap->total_amount) }}</td>
                                        <td class="px-4 py-2.5 text-xs text-muted">{{ $recap->forwarded_at->translatedFormat('d M Y H.i') }}{{ $recap->forwarder ? ' · '.$recap->forwarder->name : '' }}</td>
                                        <td class="px-5 py-2.5 text-right"><flux:button size="sm" variant="ghost" icon="printer" :href="route('sim.hr.overtime-recap.print', [$workspace, $recap->id])" target="_blank">Cetak</flux:button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-ui.card>
        </div>
    @endif

    @if ($canCorrect)
        <flux:modal name="attendance-form" class="w-full max-w-lg">
            <form wire:submit="saveAttendance" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">{{ $correcting ? 'Koreksi presensi' : 'Catat kehadiran manual' }}</h2>
                    @if ($correcting)
                        <p class="text-sm text-muted">{{ $correcting->employee?->name }} · {{ $correcting->work_date->translatedFormat('d M Y') }}{{ $correcting->shift ? ' · shift '.$correcting->shift->shiftType?->name.' '.$correcting->shift->shiftType?->timeRange() : '' }}. Nilai sebelum koreksi tetap tersimpan.</p>
                        @if ($correcting->original)
                            <p class="mt-1 text-xs text-muted">Nilai mesin asli: masuk {{ $correcting->original['clock_in'] ?? '–' }}, pulang {{ $correcting->original['clock_out'] ?? '–' }}.</p>
                        @endif
                    @elseif ($manualShift)
                        <p class="text-sm text-muted">{{ $manualShift->employee?->name }} · {{ $manualShift->serviceUnit?->name }} · shift {{ $manualShift->shiftType?->name }} {{ $manualShift->shift_date->translatedFormat('d M Y') }}. Untuk presensi yang tidak terekam mesin.</p>
                    @endif
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input type="datetime-local" wire:model="clockIn" label="Jam masuk" />
                    <flux:input type="datetime-local" wire:model="clockOut" label="Jam pulang" description="Kosongkan bila belum pulang." />
                </div>
                <flux:textarea wire:model="correctionReason" label="Alasan" rows="2" placeholder="mis. Lupa presensi pulang, dikonfirmasi kepala ruang" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Simpan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="forward-recap" class="w-full max-w-md">
            <form wire:submit="forward" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Teruskan rekap lembur ke keuangan</h2>
                    @if ($tab === 'rekap')
                        <p class="text-sm text-muted">{{ $pending->count() }} lembur disetujui bulan {{ $monthStart->translatedFormat('F Y') }}, {{ angka(collect($pendingBreakdown)->sum('hours')) }} jam, {{ rupiah(collect($pendingBreakdown)->sum('amount')) }}. Rekap dibekukan dengan nomor RLB- dan lemburnya tidak bisa diubah lagi.</p>
                    @endif
                </div>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Teruskan</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif

    @include('livewire.simulation.hr.partials.leave-forms')
    @include('livewire.simulation.hr.partials.overtime-forms')
</div>
