<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimProgramTarget;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pengelola Data mengaktifkan kembali sasaran yang keliru dinonaktifkan (dengan alasan). Riwayat
 * pelayanan yang sudah dipindahkan ke sasaran asli tidak dikembalikan.
 */
class ReactivateProgramTarget
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimProgramTarget $target, mixed $reason): SimProgramTarget
    {
        $this->sim->authorize(SimAbility::ManagePuskesmasProfile);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($target);
        $reason = HrRules::reason($reason, 'mengaktifkan kembali sasaran');

        return DB::transaction(function () use ($target, $reason): SimProgramTarget {
            $target = SimProgramTarget::query()->lockForUpdate()->findOrFail($target->id);
            if ($target->is_active) {
                throw new BusinessRuleException("Sasaran {$target->target_number} masih aktif.");
            }

            $target->update(['is_active' => true, 'duplicate_of_id' => null, 'inactive_reason' => null]);
            $this->sim->activity->log('program_target_reactivated', "Mengaktifkan kembali sasaran {$target->target_number} {$target->name}", $target, [], $reason);

            return $target;
        });
    }
}
