<div>
    <x-ui.page-header :title="$employee->name" :back="route('sim.hr.employees', $workspace)" back-label="Kembali ke Data Pegawai & Organisasi"
        :description="$employee->employee_number.' · '.$employee->profession.($employee->position ? ' · '.$employee->position : '')">
        <x-slot:actions>
            @if ($canManageDocuments)
                <flux:button icon="document-plus" wire:click="openDocumentForm({{ $employee->id }})">Catat dokumen</flux:button>
            @endif
            @if ($canManageEmployees)
                <flux:button variant="primary" icon="pencil-square" wire:click="openEmployeeForm({{ $employee->id }})">Ubah data pegawai</flux:button>
            @endif
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        <x-ui.card class="lg:col-span-2">
            <div class="flex items-start gap-4">
                <div class="grid size-14 shrink-0 place-items-center rounded-full bg-primary-50 font-display text-lg font-extrabold text-primary-700" aria-hidden="true">{{ collect(preg_split('/\s+/', trim(preg_replace('/\(.*?\)|,.*$/', '', $employee->name))))->reject(fn ($word) => str_ends_with($word, '.'))->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->join('') }}</div>
                <dl class="grid flex-1 gap-4 text-sm sm:grid-cols-3">
                    <div><dt class="text-xs text-muted">Nomor pegawai</dt><dd class="font-mono font-semibold text-ink">{{ $employee->employee_number }}</dd></div>
                    <div><dt class="text-xs text-muted">Profesi</dt><dd class="font-semibold text-ink">{{ $employee->profession }}</dd></div>
                    <div><dt class="text-xs text-muted">Jabatan</dt><dd class="font-semibold text-ink">{{ $employee->position ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Unit penempatan</dt><dd class="font-semibold text-ink">{{ $employee->serviceUnit?->name ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Pusat biaya (U-05B)</dt><dd class="font-semibold text-ink">{{ $employee->costCenter?->label() ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Status</dt><dd><x-ui.chip :tone="$employee->is_active ? 'success' : 'gray'" dot>{{ $employee->is_active ? 'Aktif' : 'Tidak aktif' }}</x-ui.chip>@if ($employee->ended_on)<div class="mt-1 text-xs text-muted">Hari kerja terakhir {{ $employee->ended_on->translatedFormat('d M Y') }}{{ $employee->end_reason ? ' · '.$employee->end_reason : '' }}</div>@elseif ($statusLockedBy)<div class="mt-1 text-xs text-muted">Terkunci: akhir masa kerja {{ $statusLockedBy->ending_number }}</div>@endif</dd></div>
                    <div><dt class="text-xs text-muted">Jenis hubungan kerja</dt><dd class="font-semibold text-ink">{{ $employee->employment_type->label() }}</dd></div>
                    <div><dt class="text-xs text-muted">Mulai kerja</dt><dd class="font-semibold text-ink">{{ $employee->started_on?->translatedFormat('d M Y') ?? '–' }}</dd></div>
                    <div><dt class="text-xs text-muted">Tarif lembur per jam (fiktif)</dt><dd class="font-semibold text-ink">{{ $employee->overtime_rate !== null ? rupiah($employee->overtime_rate) : '–' }}</dd></div>
                    @if ($canSeeSalary)
                        <div><dt class="text-xs text-muted">Kelompok penggajian</dt><dd class="font-semibold text-ink">{{ $employee->payroll_group?->label() ?? 'Belum diisi' }}</dd></div>
                        <div><dt class="text-xs text-muted">{{ $employee->payroll_group === \App\Enums\PayrollGroup::Honorarium ? 'Honor tetap' : 'Gaji pokok' }} (fiktif)</dt><dd class="font-semibold text-ink">{{ $employee->base_salary !== null ? rupiah($employee->base_salary) : '–' }}</dd></div>
                        <div><dt class="text-xs text-muted">Tunjangan tetap (fiktif)</dt><dd class="font-semibold text-ink">{{ $employee->allowance !== null ? rupiah($employee->allowance) : '–' }}</dd></div>
                    @endif
                </dl>
            </div>
        </x-ui.card>
        <x-ui.card>
            <h2 class="text-base font-extrabold text-primary-900">Uraian jabatan</h2>
            @if ($currentJob)
                <p class="mt-2 text-sm text-ink-2">Berlaku: <a href="{{ route('sim.hr.job', [$workspace, $currentJob->id]) }}" wire:navigate class="font-semibold text-primary hover:text-primary-700">{{ $currentJob->job_number }} {{ $currentJob->position }}</a> (versi {{ $currentJob->version }}, sejak {{ $currentJob->effective_from->translatedFormat('d M Y') }}).</p>
            @else
                <p class="mt-2 text-sm text-muted">Belum ada uraian jabatan yang berlaku untuk jabatan {{ $employee->position ?? 'ini' }} di {{ $employee->serviceUnit?->name ?? 'unit ini' }}.</p>
            @endif
            @if ($openJob)
                <p class="mt-2 text-xs text-muted">Sedang disusun: <a href="{{ route('sim.hr.job', [$workspace, $openJob->id]) }}" wire:navigate class="font-semibold text-primary">{{ $openJob->job_number }}</a> ({{ $openJob->status->label() }}).</p>
            @endif
        </x-ui.card>
    </div>

    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                <h2 class="text-base font-extrabold text-primary-900">Jadwal dinas 14 hari ke depan</h2>
                @if ($canOpenSchedule && $employee->sim_service_unit_id)
                    <a href="{{ route('sim.hr.schedule', [$workspace, 'unit' => $employee->sim_service_unit_id]) }}" wire:navigate class="text-sm font-semibold text-primary hover:text-primary-700">Buka jadwal</a>
                @endif
            </div>
            @if ($upcomingShifts->isEmpty())
                <p class="px-5 py-6 text-center text-sm text-muted">Tidak ada penugasan dalam 14 hari ke depan.</p>
            @else
                <ul class="divide-y divide-line text-sm">
                    @foreach ($upcomingShifts as $shift)
                        <li wire:key="upcoming-{{ $shift->id }}" class="flex items-center justify-between gap-3 px-5 py-2.5">
                            <div>
                                <div @class(['font-semibold text-ink', 'line-through text-muted' => $shift->status === \App\Enums\ShiftStatus::Replaced])>{{ $shift->shift_date->translatedFormat('D, d M Y') }} · {{ $shift->shiftType->name }} {{ $shift->shiftType->timeRange() }}</div>
                                <div class="text-xs text-muted">{{ $shift->serviceUnit?->name }}{{ $shift->leaveRequest ? ' · cuti '.$shift->leaveRequest->leave_number : '' }}</div>
                            </div>
                            <x-ui.chip :tone="$shift->status->color()">{{ $shift->status->label() }}</x-ui.chip>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-3">
                <div>
                    <h2 class="text-base font-extrabold text-primary-900">Cuti &amp; lembur</h2>
                    <p class="text-xs text-muted">Sisa cuti tahunan {{ now()->year }}: {{ $leaveRemaining }} dari {{ $annualLeaveDays }} hari.</p>
                </div>
                @if ($canOpenAttendance)
                    <a href="{{ route('sim.hr.attendance', [$workspace, 'tab' => 'cuti', 'cari' => $employee->employee_number]) }}" wire:navigate class="text-sm font-semibold text-primary hover:text-primary-700">Buka cuti &amp; lembur</a>
                @endif
            </div>
            @if ($leaves->isEmpty() && $overtimes->isEmpty())
                <p class="px-5 py-6 text-center text-sm text-muted">Belum ada pengajuan cuti atau lembur.</p>
            @else
                <ul class="divide-y divide-line text-sm">
                    @foreach ($leaves as $leave)
                        <li wire:key="leave-{{ $leave->id }}" class="flex items-center justify-between gap-3 px-5 py-2.5">
                            <div>
                                <div class="font-semibold text-ink"><span class="font-mono text-xs">{{ $leave->leave_number }}</span> {{ $leave->leave_type->label() }}</div>
                                <div class="text-xs text-muted">{{ $leave->start_date->translatedFormat('d M Y') }}@if (! $leave->start_date->isSameDay($leave->end_date)) – {{ $leave->end_date->translatedFormat('d M Y') }}@endif · {{ $leave->days }} hari</div>
                            </div>
                            <x-ui.chip :tone="$leave->status->color()">{{ $leave->status->label() }}</x-ui.chip>
                        </li>
                    @endforeach
                    @foreach ($overtimes as $overtime)
                        <li wire:key="overtime-{{ $overtime->id }}" class="flex items-center justify-between gap-3 px-5 py-2.5">
                            <div>
                                <div class="font-semibold text-ink"><span class="font-mono text-xs">{{ $overtime->overtime_number }}</span> Lembur {{ angka($overtime->hours) }} jam</div>
                                <div class="text-xs text-muted">{{ $overtime->work_date->translatedFormat('d M Y') }} {{ $overtime->timeRange() }}{{ $overtime->recap ? ' · '.$overtime->recap->recap_number : '' }}</div>
                            </div>
                            <x-ui.chip :tone="$overtime->status->color()">{{ $overtime->status->label() }}</x-ui.chip>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    </div>

    @include('livewire.simulation.hr.partials.employee-lifecycle')

    <x-ui.card padding="p-0" class="overflow-hidden">
        <div wire:loading.delay class="h-1 w-full animate-pulse bg-primary-200"></div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-3">
            <div>
                <h2 class="text-base font-extrabold text-primary-900">Dokumen &amp; kompetensi</h2>
                <p class="text-xs text-muted">Dokumen wajib untuk {{ mb_strtolower($employee->profession) }} ({{ mb_strtolower($employee->employment_type->label()) }}): {{ collect($required)->map(fn ($type) => $type->label())->join(', ') ?: 'tidak ada' }}. Pengingat {{ $reminderDays }} hari sebelum tanggal akhir.</p>
            </div>
            @if ($missing !== [])
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-danger-text">Wajib belum ada:</span>
                    @foreach ($missing as $type)
                        @if ($canManageDocuments)
                            <button type="button" wire:click="openDocumentForm({{ $employee->id }}, '{{ $type->value }}')" class="rounded-full"><x-ui.chip tone="danger">{{ $type->label() }} · catat</x-ui.chip></button>
                        @else
                            <x-ui.chip tone="danger">{{ $type->label() }}</x-ui.chip>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
        @if ($documents->isEmpty())
            <x-ui.empty-state title="Belum ada dokumen" description="Dokumen yang dicatat Bagian SDM akan tampil di sini." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">Dokumen</th><th class="px-4 py-2.5">Nomor</th><th class="px-4 py-2.5">Terbit</th><th class="px-4 py-2.5">Tanggal akhir</th><th class="px-4 py-2.5">Verifikasi</th><th class="px-4 py-2.5">Keadaan</th>@if ($canManageDocuments)<th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>@endif</tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($documents as $document)
                            @php($state = $states[$document->id])
                            <tr wire:key="doc-{{ $document->id }}" @class(['opacity-60' => $state === \App\Simulation\Hr\DocumentState::Superseded])>
                                <td class="px-5 py-3"><div class="font-medium text-ink">{{ $document->name }}</div><div class="text-xs text-muted">{{ $document->type->label() }}</div></td>
                                <td class="px-4 py-3 font-mono text-xs text-ink-2">{{ $document->number }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $document->issued_on->translatedFormat('d M Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-ink-2">{{ $document->expires_on?->translatedFormat('d M Y') ?? '–' }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.chip :tone="$document->verification_status->color()">{{ $document->verification_status->label() }}</x-ui.chip>
                                    @if ($document->verification_note)<div class="mt-1 max-w-48 text-xs text-muted">{{ $document->verification_note }}</div>@endif
                                </td>
                                <td class="px-4 py-3"><x-ui.chip :tone="$state->color()" dot>{{ $state->label() }}</x-ui.chip></td>
                                @if ($canManageDocuments)
                                    <td class="whitespace-nowrap px-5 py-3 text-right">
                                        @if ($document->verification_status === \App\Enums\VerificationStatus::Pending)
                                            <flux:button size="sm" variant="ghost" icon="no-symbol" wire:click="openRejectDocument({{ $document->id }})">Tolak</flux:button>
                                            <flux:button size="sm" icon="check-badge" wire:click="openVerifyDocument({{ $document->id }})">Verifikasi</flux:button>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>

    @include('livewire.simulation.hr.partials.employee-form')
    @include('livewire.simulation.hr.partials.document-forms')
</div>
