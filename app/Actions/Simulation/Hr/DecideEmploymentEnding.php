<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\EmploymentEndingStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmploymentEnding;
use App\Simulation\Hr\EmploymentChanges;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pimpinan menetapkan atau menolak akhir masa kerja (rancangan 19 G, ✅ Keputusan 4). Saat ditetapkan: penugasan
 * sesudah hari kerja terakhir menjadi "perlu pengganti", cuti yang dimulai sesudah hari itu dibatalkan; pegawai
 * dinonaktifkan sesudah hari kerja terakhir (perubahan jatuh tempo).
 */
class DecideEmploymentEnding
{
    public function __construct(private SimContext $sim, private EmploymentChanges $changes) {}

    public function establish(SimEmploymentEnding $ending, ?string $note = null): SimEmploymentEnding
    {
        $this->sim->authorize(SimAbility::ApproveHrDecisions);
        $this->sim->assertInWorkspace($ending);

        return DB::transaction(function () use ($ending, $note): SimEmploymentEnding {
            $ending = SimEmploymentEnding::query()->with('employee')->lockForUpdate()->findOrFail($ending->id);
            $this->assertSubmitted($ending);

            $released = $this->changes->releaseShifts($ending->sim_employee_id, $ending->last_working_day->copy()->addDay(), null, ['sim_employment_ending_id' => $ending->id]);
            $cancelled = $this->changes->cancelLeavesAfter($ending);

            $ending->update([
                'status' => EmploymentEndingStatus::Established,
                'released_shifts' => $released,
                'cancelled_leaves' => $cancelled,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => HrRules::text($note),
            ]);

            $this->sim->activity->log('employment_ending_established', "Menetapkan {$ending->kind->label()} {$ending->ending_number} {$ending->employee->employee_number} {$ending->employee->name}", $ending, [
                'released_shifts' => $released,
                'cancelled_leaves' => $cancelled,
            ], HrRules::text($note));

            if ($ending->last_working_day->lt(now()->startOfDay())) {
                $this->changes->applyEnding($ending);
            }

            return $ending->refresh();
        });
    }

    public function reject(SimEmploymentEnding $ending, ?string $reason): SimEmploymentEnding
    {
        $this->sim->authorize(SimAbility::ApproveHrDecisions);
        $this->sim->assertInWorkspace($ending);
        $reason = HrRules::reason($reason, 'penolakan');

        return DB::transaction(function () use ($ending, $reason): SimEmploymentEnding {
            $ending = SimEmploymentEnding::query()->with('employee')->lockForUpdate()->findOrFail($ending->id);
            $this->assertSubmitted($ending);

            $ending->update([
                'status' => EmploymentEndingStatus::Rejected,
                'decided_by' => auth()->id(),
                'decider_sim_role' => $this->sim->current->role()?->value,
                'decided_at' => now(),
                'decision_note' => $reason,
            ]);
            $this->sim->activity->log('employment_ending_rejected', "Menolak {$ending->kind->label()} {$ending->ending_number} {$ending->employee->employee_number} {$ending->employee->name}", $ending, [], $reason);

            return $ending;
        });
    }

    private function assertSubmitted(SimEmploymentEnding $ending): void
    {
        if ($ending->status !== EmploymentEndingStatus::Submitted) {
            throw new BusinessRuleException("Akhir masa kerja {$ending->ending_number} tidak sedang menunggu penetapan ({$ending->status->label()}).");
        }
    }
}
