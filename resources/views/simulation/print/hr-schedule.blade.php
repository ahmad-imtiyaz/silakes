{{-- Jadwal dinas per unit per minggu dan daftar kekosongan (keluaran U-05A "Jadwal dinas dan daftar kekosongan"). --}}
<x-sim.print :title="$vacancyList ? 'Daftar Kekosongan Shift' : 'Jadwal Dinas '.$unit?->name" :facility="$facility" wide footer="Jadwal latihan dengan pegawai fiktif.">
    <div class="mb-6">
        <h1 class="font-display text-2xl font-extrabold text-primary-900">{{ $vacancyList ? 'Daftar Kekosongan Shift' : 'Jadwal Dinas' }}</h1>
        <div class="mt-1 text-sm text-muted">{{ $unit?->name ?? 'Semua unit' }} · {{ $start->translatedFormat('d M') }} – {{ $end->translatedFormat('d M Y') }} · per {{ now()->translatedFormat('d M Y H.i') }}</div>
    </div>

    @if ($vacancyList)
        <table class="w-full border-collapse text-left text-xs">
            <thead>
                <tr class="border-b-2 border-line text-muted">
                    <th class="py-1.5 pr-3">No.</th><th class="py-1.5 pr-3">Tanggal</th><th class="py-1.5 pr-3">Unit</th><th class="py-1.5 pr-3">Shift</th><th class="py-1.5 pr-3">Profesi</th>
                    <th class="py-1.5 pr-3 text-center">Butuh</th><th class="py-1.5 pr-3 text-center">Sah</th><th class="py-1.5 pr-3 text-center">Kurang</th><th class="py-1.5">Penugasan yang harus diganti</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($vacancies as $vacancy)
                    <tr class="border-b border-line align-top">
                        <td class="py-1.5 pr-3">{{ $loop->iteration }}</td>
                        <td class="whitespace-nowrap py-1.5 pr-3">{{ $vacancy->date->translatedFormat('D, d M Y') }}</td>
                        <td class="py-1.5 pr-3">{{ $vacancy->requirement->serviceUnit->name }}</td>
                        <td class="py-1.5 pr-3">{{ $vacancy->requirement->shiftType->name }} {{ $vacancy->requirement->shiftType->timeRange() }}</td>
                        <td class="py-1.5 pr-3">{{ $vacancy->requirement->profession }}{{ $vacancy->requirement->competency ? ' ('.$vacancy->requirement->competency.')' : '' }}</td>
                        <td class="py-1.5 pr-3 text-center">{{ $vacancy->requirement->required_count }}</td>
                        <td class="py-1.5 pr-3 text-center">{{ $vacancy->filled }}</td>
                        <td class="py-1.5 pr-3 text-center font-semibold">{{ $vacancy->missing() }}</td>
                        <td class="py-1.5">
                            @foreach ($vacancy->needsReplacement as $shift)
                                <div>{{ $shift->employee->name }} – perlu pengganti{{ $shift->leaveRequest ? ' ('.$shift->leaveRequest->leave_number.')' : '' }}</div>
                            @endforeach
                            @foreach ($vacancy->conflicted as $shift)
                                <div>{{ $shift->employee->name }} – {{ implode(', ', array_keys($board->conflictsOf($shift))) }}</div>
                            @endforeach
                            @if ($vacancy->needsReplacement->isEmpty() && $vacancy->conflicted->isEmpty())–@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-3 text-center text-muted">Semua shift terpenuhi pada minggu ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    @else
        <table class="w-full table-fixed border-collapse text-left text-[11px]">
            <thead>
                <tr class="border-b-2 border-line text-muted">
                    <th class="w-24 py-1.5 pr-2">Shift</th>
                    @foreach ($days as $day)
                        <th class="border-l border-line px-1.5 py-1.5">{{ $day->translatedFormat('D, d M') }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($board->types as $type)
                    @php($requirements = $board->requirementsFor($unit->id, $type->id))
                    <tr class="border-b border-line align-top">
                        <td class="py-1.5 pr-2">
                            <div class="font-semibold">{{ $type->name }}</div>
                            <div class="text-muted">{{ $type->timeRange() }}</div>
                            @foreach ($requirements as $requirement)
                                <div class="text-muted">{{ $requirement->required_count }} {{ $requirement->profession }}{{ $requirement->competency ? ' · '.$requirement->competency : '' }}</div>
                            @endforeach
                        </td>
                        @foreach ($days as $day)
                            <td class="border-l border-line px-1.5 py-1.5">
                                @foreach ($board->cell($unit->id, $type->id, $day) as $shift)
                                    @php($conflicts = $shift->status === \App\Enums\ShiftStatus::Assigned ? array_keys($board->conflictsOf($shift)) : [])
                                    <div @class(['line-through text-muted' => $shift->status === \App\Enums\ShiftStatus::Replaced])>
                                        {{ $shift->employee->name }}
                                        @if ($shift->status === \App\Enums\ShiftStatus::NeedsReplacement)<span class="font-semibold">(perlu pengganti)</span>@endif
                                        @if ($conflicts !== [])<span class="font-semibold">({{ implode(', ', $conflicts) }})</span>@endif
                                    </div>
                                @endforeach
                                @foreach ($requirements as $requirement)
                                    @php($valid = $board->validCount($unit->id, $type->id, $day, $requirement->profession))
                                    @if ($valid < $requirement->required_count)
                                        <div class="font-semibold">Kurang {{ $requirement->required_count - $valid }} {{ $requirement->profession }}</div>
                                    @endif
                                @endforeach
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        <p class="mt-3 text-[11px] text-muted">B-1 waktu bertumpuk · B-2 sedang cuti · B-3 pegawai tidak aktif · B-4 kompetensi/izin. Penugasan berbenturan atau perlu pengganti tidak dihitung sah.</p>

        <div class="mt-10 grid grid-cols-2 gap-8 text-center text-xs">
            <div>
                <div class="text-muted">Disusun</div>
                <div class="mt-14 font-semibold">(.................................)</div>
                <div class="text-muted">Kepala Unit (peran simulasi)</div>
            </div>
            <div>
                <div class="text-muted">Mengetahui</div>
                <div class="mt-14 font-semibold">(.................................)</div>
                <div class="text-muted">Bagian SDM (peran simulasi)</div>
            </div>
        </div>
    @endif
</x-sim.print>
