<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\ShiftStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimShift;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\ScheduleBoard;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Menunjuk pengganti untuk satu penugasan (mis. "perlu pengganti" karena cuti, atau berbenturan).
 * Calon = profesi sama, aktif, tidak cuti, tidak bertumpuk waktu, kompetensi & izin terpenuhi.
 * Penugasan baru menunjuk penugasan yang digantikan; yang lama tetap tercatat "digantikan".
 */
class ReplaceShift
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimShift $shift, mixed $employeeId, ?string $note = null): SimShift
    {
        $this->sim->authorize(SimAbility::ManageSchedule);
        $this->sim->assertInWorkspace($shift);

        $replacement = SimEmployee::query()->find((int) $employeeId) ?? throw new BusinessRuleException('Pilih pegawai pengganti.');
        $note = HrRules::text($note, 500);

        return DB::transaction(function () use ($shift, $replacement, $note): SimShift {
            $shift = SimShift::query()->with(['employee', 'serviceUnit', 'shiftType'])->lockForUpdate()->findOrFail($shift->id);

            if (! in_array($shift->status, [ShiftStatus::Assigned, ShiftStatus::NeedsReplacement], true)) {
                throw new BusinessRuleException('Penugasan ini sudah digantikan.');
            }

            SaveShift::assertEditableDate($shift->shift_date);

            if ($replacement->id === $shift->sim_employee_id) {
                throw new BusinessRuleException('Pengganti harus pegawai lain.');
            }

            if ($replacement->profession !== $shift->employee->profession) {
                throw new BusinessRuleException("Pengganti harus berprofesi sama ({$shift->employee->profession}).");
            }

            $replacement = SimEmployee::query()->lockForUpdate()->findOrFail($replacement->id);
            $problems = ScheduleBoard::load($shift->shift_date, $shift->shift_date, HrSettings::for($this->sim->workspace()))
                ->problems($replacement, $shift->sim_service_unit_id, $shift->shiftType, $shift->shift_date, $shift->id);

            if ($problems !== []) {
                throw new BusinessRuleException(str_replace('Penugasan ditolak', 'Pengganti ditolak', SaveShift::rejection($problems)));
            }

            $new = SimShift::query()->create([
                'sim_service_unit_id' => $shift->sim_service_unit_id,
                'sim_employee_id' => $replacement->id,
                'sim_shift_type_id' => $shift->sim_shift_type_id,
                'shift_date' => $shift->shift_date->toDateString(),
                'status' => ShiftStatus::Assigned,
                'replaces_shift_id' => $shift->id,
                'notes' => $note,
                'created_by' => auth()->id(),
                'creator_sim_role' => $this->sim->current->role()?->value,
            ]);

            $shift->update(['status' => ShiftStatus::Replaced]);

            $this->sim->activity->log('shift_replaced',
                "Menunjuk {$replacement->employee_number} {$replacement->name} menggantikan {$shift->employee->employee_number} {$shift->employee->name} "
                ."di {$shift->serviceUnit->name} shift {$shift->shiftType->name} ".$shift->shift_date->translatedFormat('d M Y'),
                $new, ['replaced_shift_id' => $shift->id, 'leave_request_id' => $shift->sim_leave_request_id], $note);

            return $new;
        });
    }
}
