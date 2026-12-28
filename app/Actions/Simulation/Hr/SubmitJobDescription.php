<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\JobDescriptionStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimJobDescription;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM mengajukan draf uraian jabatan kepada Pimpinan untuk disetujui.
 */
class SubmitJobDescription
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimJobDescription $description): SimJobDescription
    {
        $this->sim->authorize(SimAbility::ManageJobDescriptions);
        $this->sim->assertInWorkspace($description);

        return DB::transaction(function () use ($description): SimJobDescription {
            $description = SimJobDescription::query()->lockForUpdate()->findOrFail($description->id);

            if ($description->status !== JobDescriptionStatus::Draft) {
                throw new BusinessRuleException("Uraian jabatan {$description->job_number} berstatus {$description->status->label()}; hanya draf yang bisa diajukan.");
            }

            $description->update(['status' => JobDescriptionStatus::Submitted, 'submitted_at' => now()]);
            $this->sim->activity->log('job_description_submitted', "Mengajukan uraian jabatan {$description->job_number} {$description->position} untuk disetujui", $description);

            return $description;
        });
    }
}
