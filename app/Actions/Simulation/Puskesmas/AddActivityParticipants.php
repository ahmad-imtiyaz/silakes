<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimActivityParticipant;
use App\Models\Simulation\SimProgramActivity;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Menambah banyak peserta sekaligus dari register sasaran (mis. balita Posyandu yang hadir), semuanya
 * ditandai dilayani. Catatan hasil, rujukan, dan tindak lanjut per peserta bisa dilengkapi sesudahnya.
 */
class AddActivityParticipants
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  list<int>  $targetIds
     */
    public function handle(SimProgramActivity $activity, array $targetIds): int
    {
        $this->sim->authorize(SimAbility::RecordProgramActivities);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($activity);

        $targetIds = array_values(array_unique(array_filter(array_map('intval', $targetIds))));
        if ($targetIds === []) {
            throw new BusinessRuleException('Centang minimal satu sasaran yang hadir.');
        }

        $targets = array_map(fn (int $id) => SaveActivityParticipant::target($id, $activity->program), $targetIds);

        return DB::transaction(function () use ($activity, $targets): int {
            $existing = SimActivityParticipant::query()->where('sim_program_activity_id', $activity->id)
                ->whereNotNull('sim_program_target_id')->lockForUpdate()->pluck('sim_program_target_id')->map(fn ($id) => (int) $id)->all();

            foreach ($targets as $target) {
                if (in_array($target->id, $existing, true)) {
                    throw new BusinessRuleException("Sasaran {$target->target_number} sudah tercatat di kegiatan {$activity->activity_number}.");
                }
            }

            foreach ($targets as $target) {
                SimActivityParticipant::query()->create([
                    'sim_program_activity_id' => $activity->id,
                    'sim_program_target_id' => $target->id,
                    'served' => true,
                    'referred' => false,
                ]);
            }

            $this->sim->activity->log('activity_participant_added', 'Menambah '.count($targets)." peserta ke {$activity->activity_number}", $activity, [
                'targets' => array_map(fn ($target) => $target->target_number, $targets),
            ]);

            return count($targets);
        });
    }
}
