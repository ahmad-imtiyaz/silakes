<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Actions\Simulation\Hr\HrRules;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimProgramTarget;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Pengelola Data merapikan register sasaran: menonaktifkan sasaran (pindah, ganda, salah data) dengan
 * alasan. Bila ditandai GANDA dari sasaran lain, riwayat pelayanannya dipindahkan ke sasaran asli,
 * sehingga orang yang sama tidak hilang dari pembilang dan tidak dihitung dua kali di penyebut
 * (jebakan duplicate_target). Data tidak dihapus; jejaknya tercatat.
 */
class DeactivateProgramTarget
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimProgramTarget $target, mixed $reason, ?SimProgramTarget $original = null): SimProgramTarget
    {
        $this->sim->authorize(SimAbility::ManagePuskesmasProfile);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace(...array_filter([$target, $original]));
        $reason = HrRules::reason($reason, 'menonaktifkan sasaran');

        if ($original !== null) {
            if ($original->is($target)) {
                throw new BusinessRuleException('Sasaran asli harus berbeda dari sasaran yang dinonaktifkan.');
            }

            if (! $original->is_active || $original->target_group !== $target->target_group) {
                throw new BusinessRuleException("Sasaran asli {$original->target_number} harus aktif dan berada di kelompok sasaran yang sama.");
            }
        }

        return DB::transaction(function () use ($target, $reason, $original): SimProgramTarget {
            $target = SimProgramTarget::query()->lockForUpdate()->findOrFail($target->id);
            if (! $target->is_active) {
                throw new BusinessRuleException("Sasaran {$target->target_number} sudah nonaktif.");
            }

            $moved = 0;
            if ($original !== null) {
                foreach (SimActivityParticipant::query()->where('sim_program_target_id', $target->id)->get() as $participant) {
                    $taken = SimActivityParticipant::query()
                        ->where('sim_program_activity_id', $participant->sim_program_activity_id)
                        ->where('sim_program_target_id', $original->id)
                        ->exists();

                    // Orang yang sama tercatat dua kali di satu kegiatan: cukup satu catatan (milik sasaran asli).
                    $taken ? $participant->delete() : $participant->update(['sim_program_target_id' => $original->id]);
                    $moved++;
                }
            }

            $target->update([
                'is_active' => false,
                'duplicate_of_id' => $original?->id,
                'inactive_reason' => $reason,
            ]);

            $this->sim->activity->log('program_target_deactivated', $original !== null
                ? "Menonaktifkan sasaran {$target->target_number} sebagai data ganda dari {$original->target_number}"
                : "Menonaktifkan sasaran {$target->target_number} {$target->name}", $target, [
                    'duplicate_of' => $original?->target_number,
                    'moved_participations' => $moved,
                ], $reason);

            return $target;
        });
    }
}
