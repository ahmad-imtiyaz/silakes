<div>
    <x-ui.page-header title="Jadwal & Shift" description="Jadwal dinas per unit per minggu, sesuai kebutuhan shift dan kompetensi wajib. Benturan (B-1 sampai B-5) dan shift yang kurang petugas ditandai; penugasan yang perlu pengganti diisi lewat tombol Ganti.">
        <x-slot:actions>
            @if ($unitModel)
                <flux:button icon="printer" :href="route('sim.hr.schedule.print', [$workspace, 'unit' => $unitModel->id, 'minggu' => $start->toDateString()])" target="_blank">Cetak jadwal dinas</flux:button>
            @endif
            <flux:button icon="printer" :href="route('sim.hr.schedule.print', [$workspace, 'unit' => $unitModel?->id, 'minggu' => $start->toDateString(), 'jenis' => 'kekosongan'])" target="_blank">Cetak daftar kekosongan</flux:button>
        </x-slot:actions>
    </x-ui.page-header>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Penugasan minggu ini" :value="$stats['shifts']" icon="calendar-days" :hint="$unitModel?->name ?? 'Semua unit'" />
        <x-ui.stat label="Kekurangan petugas" :value="$stats['missing']" icon="user-minus" tone="danger" hint="Jumlah petugas sah yang masih kurang" />
        <x-ui.stat label="Perlu pengganti" :value="$stats['needs_replacement']" icon="arrow-path" tone="warning" hint="Mis. karena cuti disetujui" />
        <x-ui.stat label="Penugasan berbenturan" :value="$stats['conflicts']" icon="exclamation-triangle" tone="sky" hint="B-1 sampai B-5, belum diganti" />
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex flex-wrap rounded-xl border border-line bg-white p-1" role="tablist" aria-label="Bagian jadwal">
            @foreach ($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')"
                    @class(['min-h-9 rounded-lg px-4 text-sm font-semibold transition', 'bg-primary text-white' => $tab === $key, 'text-ink-2 hover:bg-primary-50' => $tab !== $key])>
                    {{ $label }}
                    @if ($key === 'kekosongan' && $stats['missing'] > 0)
                        <span @class(['ml-1 rounded-full px-1.5 text-xs', 'bg-white/20' => $tab === $key, 'bg-danger-bg text-danger-text' => $tab !== $key])>{{ $stats['missing'] }}</span>
                    @endif
                </button>
            @endforeach
        </div>
    </div>

    @if ($tab !== 'kebutuhan')
        <div class="mb-4 flex flex-wrap items-center gap-3">
            <div class="w-60">
                <flux:select wire:model.live="unit" aria-label="Unit">
                    <flux:select.option value="">Semua unit</flux:select.option>
                    @foreach ($units as $option)
                        <flux:select.option value="{{ $option->id }}">{{ $option->name }}</flux:select.option>
                    @endforeach
                </flux:select>
            </div>
            <div class="flex items-center gap-1 rounded-xl border border-line bg-white p-1">
                <flux:button size="sm" variant="ghost" icon="chevron-left" wire:click="previousWeek" aria-label="Minggu sebelumnya" />
                <span class="min-w-44 px-2 text-center text-sm font-semibold text-ink">{{ $start->translatedFormat('d M') }} – {{ $end->translatedFormat('d M Y') }}</span>
                <flux:button size="sm" variant="ghost" icon="chevron-right" wire:click="nextWeek" aria-label="Minggu berikutnya" />
            </div>
            @unless ($today->betweenIncluded($start, $end))
                <flux:button size="sm" variant="ghost" icon="calendar" wire:click="thisWeek">Minggu ini</flux:button>
            @endunless
            <div wire:loading.delay class="text-xs text-muted">Memuat…</div>
        </div>
    @endif

    @if ($tab === 'jadwal')
        @if ($unitModel === null)
            <x-ui.card>
                <x-ui.empty-state title="Pilih satu unit" description="Jadwal dinas ditampilkan per unit. Pilih unit di atas, atau buka Daftar kekosongan untuk melihat semua unit sekaligus." />
            </x-ui.card>
        @else
            <x-ui.card padding="p-0" class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[1020px] table-fixed border-collapse text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold text-muted">
                            <tr>
                                <th class="w-28 px-4 py-2.5 uppercase tracking-wide">Shift</th>
                                @foreach ($days as $day)
                                    <th @class(['border-l border-line px-3 py-2.5', 'bg-primary-50 text-primary-700' => $day->isSameDay($today)])>
                                        <div class="uppercase tracking-wide">{{ $day->translatedFormat('D') }}</div>
                                        <div class="text-sm font-bold text-ink">{{ $day->translatedFormat('d M') }}</div>
                                        @if ($day->isSameDay($today))<div class="text-[11px] font-semibold text-primary">hari ini</div>@endif
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($board->types as $type)
                                @php($requirements = $board->requirementsFor($unitModel->id, $type->id))
                                <tr wire:key="row-{{ $type->id }}" class="align-top">
                                    <th class="px-4 py-3 font-normal">
                                        <div class="font-bold text-primary-900">{{ $type->name }}</div>
                                        <div class="text-xs text-muted">{{ $type->timeRange() }}</div>
                                        @forelse ($requirements as $requirement)
                                            <div class="mt-1 text-xs text-ink-2">{{ $requirement->required_count }} {{ $requirement->profession }}@if ($requirement->competency)<span class="text-muted"> · {{ $requirement->competency }}</span>@endif</div>
                                        @empty
                                            <div class="mt-1 text-xs text-muted">Tidak ada kebutuhan</div>
                                        @endforelse
                                    </th>
                                    @foreach ($days as $index => $day)
                                        @php($cell = $board->cell($unitModel->id, $type->id, $day))
                                        @php($short = $requirements->contains(fn ($r) => $board->validCount($unitModel->id, $type->id, $day, $r->profession) < $r->required_count))
                                        <td wire:key="cell-{{ $type->id }}-{{ $index }}" @class(['border-l border-line px-2 py-2', 'bg-danger-bg/40' => $short, 'bg-primary-50/40' => ! $short && $day->isSameDay($today)])>
                                            @if ($requirements->isNotEmpty())
                                                <div class="mb-1.5 flex flex-wrap gap-1">
                                                    @foreach ($requirements as $requirement)
                                                        @php($valid = $board->validCount($unitModel->id, $type->id, $day, $requirement->profession))
                                                        <x-ui.chip :tone="$valid >= $requirement->required_count ? 'success' : 'danger'" title="{{ $requirement->profession }}: {{ $valid }} sah dari {{ $requirement->required_count }} dibutuhkan">{{ \Illuminate\Support\Str::of($requirement->profession)->before(' ') }} {{ $valid }}/{{ $requirement->required_count }}</x-ui.chip>
                                                    @endforeach
                                                </div>
                                            @endif
                                            <ul class="space-y-1">
                                                @foreach ($cell as $shift)
                                                    @php($conflicts = $shift->status === \App\Enums\ShiftStatus::Assigned ? $board->conflictsOf($shift) : [])
                                                    @php($editable = $canManage && $shift->status !== \App\Enums\ShiftStatus::Replaced && $shift->shift_date->gte($today))
                                                    <li wire:key="shift-{{ $shift->id }}" @class([
                                                        'rounded-lg border px-2 py-1.5 text-xs',
                                                        'border-line bg-white' => $shift->status === \App\Enums\ShiftStatus::Assigned && $conflicts === [],
                                                        'border-danger/40 bg-white' => $conflicts !== [],
                                                        'border-warning/50 bg-warning-bg' => $shift->status === \App\Enums\ShiftStatus::NeedsReplacement,
                                                        'border-line bg-surface opacity-70' => $shift->status === \App\Enums\ShiftStatus::Replaced,
                                                    ])>
                                                        <div @class(['font-semibold text-ink', 'line-through' => $shift->status === \App\Enums\ShiftStatus::Replaced])>{{ $shift->employee->name }}</div>
                                                        <div class="text-[11px] text-muted"><span class="font-mono">{{ $shift->employee->employee_number }}</span> · {{ $shift->employee->profession }}</div>
                                                        @if ($shift->replaces)
                                                            <div class="text-[11px] text-ink-2">menggantikan {{ $shift->replaces->employee?->name }}</div>
                                                        @endif
                                                        @if ($shift->status !== \App\Enums\ShiftStatus::Assigned || $conflicts !== [])
                                                            <div class="mt-1 flex flex-wrap gap-1">
                                                                @if ($shift->status !== \App\Enums\ShiftStatus::Assigned)
                                                                    <x-ui.chip :tone="$shift->status->color()">{{ $shift->status->label() }}</x-ui.chip>
                                                                @endif
                                                                @foreach ($conflicts as $code => $message)
                                                                    <x-ui.chip tone="danger" title="{{ $message }}">{{ $code }}</x-ui.chip>
                                                                @endforeach
                                                            </div>
                                                            @foreach ($conflicts as $code => $message)
                                                                <p class="mt-0.5 text-[11px] leading-snug text-danger-text">{{ $code }}: {{ $message }}</p>
                                                            @endforeach
                                                            @if ($shift->status === \App\Enums\ShiftStatus::Replaced && $shift->replacement)
                                                                <div class="mt-0.5 text-[11px] text-ink-2">digantikan {{ $shift->replacement->employee?->name }}</div>
                                                            @endif
                                                            @if ($shift->status === \App\Enums\ShiftStatus::NeedsReplacement && $shift->leaveRequest)
                                                                <div class="mt-0.5 text-[11px] text-ink-2">cuti {{ $shift->leaveRequest->leave_number }}</div>
                                                            @endif
                                                        @endif
                                                        @if ($editable)
                                                            <div class="mt-1 flex gap-2">
                                                                <button type="button" wire:click="openReplace({{ $shift->id }})" class="min-h-7 font-semibold text-primary hover:text-primary-700">Ganti</button>
                                                                <button type="button" wire:click="openRemove({{ $shift->id }})" class="min-h-7 font-semibold text-muted hover:text-danger-text">Hapus</button>
                                                            </div>
                                                        @endif
                                                    </li>
                                                @endforeach
                                            </ul>
                                            @if ($canManage && $day->gte($today))
                                                <button type="button" wire:click="openAssign({{ $type->id }}, {{ $index }})" class="mt-1.5 inline-flex min-h-8 w-full items-center justify-center gap-1 rounded-lg border border-dashed border-primary-200 text-xs font-semibold text-primary hover:bg-primary-50">
                                                    <flux:icon.plus variant="micro" /> Tugaskan
                                                </button>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-ui.card>
            @include('livewire.simulation.hr.partials.conflict-rules')
        @endif
    @elseif ($tab === 'kekosongan')
        <x-ui.card padding="p-0" class="overflow-hidden">
            @if ($vacancies === [])
                <x-ui.empty-state title="Semua shift terpenuhi" description="Tidak ada shift yang kekurangan petugas sah pada minggu ini." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                            <tr>
                                <th class="px-5 py-2.5">Tanggal</th>
                                <th class="px-4 py-2.5">Unit &amp; shift</th>
                                <th class="px-4 py-2.5">Profesi</th>
                                <th class="px-4 py-2.5 text-center">Butuh</th>
                                <th class="px-4 py-2.5 text-center">Sah</th>
                                <th class="px-4 py-2.5 text-center">Kurang</th>
                                <th class="px-4 py-2.5">Penugasan yang harus diganti</th>
                                @if ($canManage)<th class="px-5 py-2.5"><span class="sr-only">Aksi</span></th>@endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line">
                            @foreach ($vacancies as $i => $vacancy)
                                <tr wire:key="vacancy-{{ $i }}" class="align-top">
                                    <td class="whitespace-nowrap px-5 py-3 font-semibold text-ink">{{ $vacancy->date->translatedFormat('D, d M Y') }}</td>
                                    <td class="min-w-48 px-4 py-3"><div class="text-ink">{{ $vacancy->requirement->serviceUnit->name }}</div><div class="whitespace-nowrap text-xs text-muted">{{ $vacancy->requirement->shiftType->name }} {{ $vacancy->requirement->shiftType->timeRange() }}</div></td>
                                    <td class="min-w-28 px-4 py-3"><div class="text-ink">{{ $vacancy->requirement->profession }}</div>@if ($vacancy->requirement->competency)<div class="text-xs text-muted">wajib {{ $vacancy->requirement->competency }}</div>@endif</td>
                                    <td class="px-4 py-3 text-center tabular-nums">{{ $vacancy->requirement->required_count }}</td>
                                    <td class="px-4 py-3 text-center tabular-nums">{{ $vacancy->filled }}</td>
                                    <td class="px-4 py-3 text-center"><x-ui.chip tone="danger">{{ $vacancy->missing() }}</x-ui.chip></td>
                                    <td class="px-4 py-3">
                                        @forelse ($vacancy->needsReplacement->concat($vacancy->conflicted) as $shift)
                                            <div class="mb-1 flex flex-wrap items-center gap-2">
                                                <span class="text-ink">{{ $shift->employee->name }}</span>
                                                @if ($shift->status === \App\Enums\ShiftStatus::NeedsReplacement)
                                                    <x-ui.chip tone="warning">Perlu pengganti{{ $shift->leaveRequest ? ' · '.$shift->leaveRequest->leave_number : '' }}</x-ui.chip>
                                                @else
                                                    @foreach ($board->conflictsOf($shift) as $code => $message)
                                                        <x-ui.chip tone="danger" title="{{ $message }}">{{ $code }}</x-ui.chip>
                                                    @endforeach
                                                @endif
                                                @if ($canManage && $shift->shift_date->gte($today))
                                                    <button type="button" wire:click="openReplace({{ $shift->id }})" class="min-h-7 text-xs font-semibold text-primary hover:text-primary-700">Ganti</button>
                                                @endif
                                            </div>
                                        @empty
                                            <span class="text-xs text-muted">Belum ada yang ditugaskan</span>
                                        @endforelse
                                    </td>
                                    @if ($canManage)
                                        <td class="whitespace-nowrap px-5 py-3 text-right">
                                            @if ($vacancy->date->gte($today))
                                                <flux:button size="sm" icon="user-plus" wire:click="openAssign({{ $vacancy->requirement->sim_shift_type_id }}, {{ (int) $start->diffInDays($vacancy->date) }}, {{ $vacancy->requirement->sim_service_unit_id }})">Tugaskan</flux:button>
                                            @else
                                                <span class="text-xs text-muted">sudah lewat</span>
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
        <p class="mt-3 text-xs text-muted">Penugasan sah = bertugas dan tidak berbenturan. Penugasan yang perlu pengganti atau berbenturan tidak dihitung sah sampai diganti.</p>
    @else
        <x-ui.card padding="p-0" class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-surface text-xs font-semibold uppercase tracking-wide text-muted">
                        <tr><th class="px-5 py-2.5">Unit</th><th class="px-4 py-2.5">Shift</th><th class="px-4 py-2.5">Profesi</th><th class="px-4 py-2.5 text-center">Jumlah orang</th><th class="px-5 py-2.5">Kompetensi wajib</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @forelse ($requirements as $requirement)
                            <tr wire:key="requirement-{{ $requirement->id }}">
                                <td class="px-5 py-3 text-ink">{{ $requirement->serviceUnit->name }}</td>
                                <td class="px-4 py-3 text-ink-2">{{ $requirement->shiftType->name }} <span class="text-xs text-muted">{{ $requirement->shiftType->timeRange() }}</span></td>
                                <td class="px-4 py-3 text-ink-2">{{ $requirement->profession }}</td>
                                <td class="px-4 py-3 text-center tabular-nums">{{ $requirement->required_count }}</td>
                                <td class="px-5 py-3">@if ($requirement->competency)<x-ui.chip tone="info">{{ $requirement->competency }}</x-ui.chip>@else<span class="text-muted">–</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-ui.empty-state title="Belum ada kebutuhan shift" description="Kebutuhan shift disiapkan di paket data praktik." /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ui.card>
        <p class="mt-3 text-xs text-muted">Kebutuhan shift berasal dari paket data praktik. Kompetensi wajib dibuktikan dengan sertifikat terverifikasi yang masih berlaku di menu Dokumen &amp; Kompetensi; profesi yang wajib SIP juga harus punya SIP berlaku.</p>
        @include('livewire.simulation.hr.partials.conflict-rules')
    @endif

    @if ($canManage)
        <flux:modal name="assign-shift" class="w-full max-w-xl">
            <form wire:submit="assign" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Tugaskan pegawai</h2>
                    @if ($assignType && $assignUnit && $assignDate)
                        <p class="text-sm text-muted">{{ $assignUnit->name }} · shift {{ $assignType->name }} {{ $assignType->timeRange() }} · {{ \Carbon\CarbonImmutable::parse($assignDate)->translatedFormat('l, d M Y') }}</p>
                    @endif
                </div>
                <flux:select wire:model="assignEmployee" label="Pegawai">
                    <flux:select.option value="">— pilih pegawai —</flux:select.option>
                    @foreach ($assignOptions as $option)
                        <flux:select.option value="{{ $option['employee']->id }}">{{ $option['employee']->employee_number }} · {{ $option['employee']->name }} ({{ $option['employee']->profession }}){{ $option['problems'] === [] ? '' : ' – berbenturan '.implode(', ', array_keys($option['problems'])) }}</flux:select.option>
                    @endforeach
                </flux:select>
                <p class="text-xs text-muted">Pegawai tanpa benturan ditampilkan lebih dulu. Penugasan yang berbenturan akan ditolak dengan penjelasannya.</p>
                <flux:input wire:model="assignNotes" label="Catatan (opsional)" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary">Tugaskan</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="replace-shift" class="w-full max-w-xl">
            <form wire:submit="replace" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Tunjuk pengganti</h2>
                    @if ($replacing)
                        <p class="text-sm text-muted">{{ $replacing->employee?->name }} · {{ $replacing->serviceUnit?->name }} · shift {{ $replacing->shiftType?->name }} {{ $replacing->shift_date->translatedFormat('l, d M Y') }}</p>
                        @if ($replacing->status === \App\Enums\ShiftStatus::NeedsReplacement)
                            <p class="mt-1 text-sm text-warning-text">Perlu pengganti{{ $replacing->leaveRequest ? ' karena cuti '.$replacing->leaveRequest->leave_number.' disetujui' : '' }}.</p>
                        @endif
                        @foreach ($replaceConflicts as $code => $message)
                            <p class="mt-1 text-sm text-danger-text">{{ $code }}: {{ $message }}</p>
                        @endforeach
                    @endif
                </div>
                @if ($replaceCandidates->isEmpty())
                    <p class="rounded-xl bg-surface px-4 py-3 text-sm text-ink-2">Tidak ada calon pengganti yang sah (profesi sama, aktif, tidak cuti, tidak berbenturan jam, kompetensi dan izin terpenuhi).</p>
                @else
                    <flux:radio.group wire:model="replaceEmployee" label="Calon pengganti">
                        @foreach ($replaceCandidates as $candidate)
                            <flux:radio value="{{ $candidate->id }}" label="{{ $candidate->employee_number }} · {{ $candidate->name }}" description="{{ $candidate->serviceUnit?->name }}{{ $replaceWorking($candidate->id) ? ' · sudah bertugas shift lain hari itu' : ' · tidak bertugas hari itu' }}" />
                        @endforeach
                    </flux:radio.group>
                @endif
                <flux:input wire:model="replaceNote" label="Catatan (opsional)" placeholder="mis. Tukar jadwal" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="primary" :disabled="$replaceCandidates->isEmpty()">Tunjuk pengganti</flux:button>
                </div>
            </form>
        </flux:modal>

        <flux:modal name="remove-shift" class="w-full max-w-md">
            <form wire:submit="remove" class="space-y-4">
                <div>
                    <h2 class="text-lg font-extrabold text-primary-900">Hapus penugasan</h2>
                    @if ($removing)
                        <p class="text-sm text-muted">{{ $removing->employee?->name }} · shift {{ $removing->shiftType?->name }} {{ $removing->shift_date->translatedFormat('d M Y') }}. Slot ini akan masuk daftar kekosongan bila petugas sahnya kurang.</p>
                    @endif
                </div>
                <flux:input wire:model="removeReason" label="Alasan (opsional)" />
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button variant="ghost">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Hapus</flux:button>
                </div>
            </form>
        </flux:modal>
    @endif
</div>
