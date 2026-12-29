<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimOrientation;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Kepala Unit menunjuk pendamping orientasi: pegawai aktif lain dengan profesi sama di unit yang sama
 * (wajib sebelum kegiatan orientasi unit dicentang). Pendamping boleh diganti selama orientasi berjalan.
 */
class AssignOrientationMentor
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimOrientation $orientation, mixed $mentorId): SimOrientation
    {
        OrientationRules::requireRole($this->sim, SimRole::UnitHead, 'penunjukan pendamping orientasi');
        $this->sim->assertInWorkspace($orientation);

        return DB::transaction(function () use ($orientation, $mentorId): SimOrientation {
            $orientation = SimOrientation::query()->with('employee')->lockForUpdate()->findOrFail($orientation->id);
            OrientationRules::requireInProgress($orientation);

            $mentor = SimEmployee::query()->find((int) $mentorId) ?? throw new BusinessRuleException('Pilih pegawai pendamping.');
            $employee = $orientation->employee;

            if ($mentor->id === $employee->id) {
                throw new BusinessRuleException('Pendamping tidak boleh pegawai yang sedang diorientasi.');
            }

            if (! $mentor->is_active || $mentor->sim_service_unit_id !== $employee->sim_service_unit_id || $mentor->profession !== $employee->profession) {
                throw new BusinessRuleException("Pendamping harus pegawai aktif berprofesi {$employee->profession} di unit yang sama dengan {$employee->name}.");
            }

            $orientation->update(['mentor_employee_id' => $mentor->id]);
            $this->sim->activity->log('orientation_mentor_assigned', "Menunjuk {$mentor->employee_number} {$mentor->name} sebagai pendamping orientasi {$orientation->orientation_number} ({$employee->name})",
                $orientation, ['mentor' => $mentor->employee_number]);

            return $orientation;
        });
    }
}
