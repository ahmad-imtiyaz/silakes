<?php

namespace App\Actions\Simulation\Puskesmas;

use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimProgramActivity;
use App\Simulation\SimContext;

/**
 * Menghapus kegiatan yang salah catat selama belum ada pesertanya.
 */
class DeleteProgramActivity
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimProgramActivity $activity): void
    {
        $this->sim->authorize(SimAbility::RecordProgramActivities);
        PuskesmasRules::facility();
        $this->sim->assertInWorkspace($activity);

        if ($activity->participants()->exists()) {
            throw new BusinessRuleException("{$activity->activity_number} sudah punya peserta. Hapus pesertanya dulu bila kegiatan memang salah catat.");
        }

        $number = $activity->activity_number;
        $activity->delete();
        $this->sim->activity->log('program_activity_deleted', "Menghapus kegiatan {$number}", null, ['activity_number' => $number]);
    }
}
