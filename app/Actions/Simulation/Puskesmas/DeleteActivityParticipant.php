<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Enums\SimAbility;
use App\Models\Simulation\SimActivityParticipant;
use App\Simulation\SimContext;

/**
 * Menghapus peserta yang salah catat dari kegiatan.
 */
class DeleteActivityParticipant
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimActivityParticipant $participant): void
    {
        $this->sim->authorize(SimAbility::RecordProgramActivities);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($participant);

        $activity = $participant->activity;
        $name = $participant->displayName();
        $participant->delete();

        $this->sim->activity->log('activity_participant_removed', "Menghapus peserta {$name} dari {$activity->activity_number}", $activity);
    }
}
