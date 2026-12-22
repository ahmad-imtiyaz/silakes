<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\RecordAccessAction;
use App\Enums\ReleaseRequestStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimReleaseRequest;
use App\Simulation\SimContext;

/**
 * Salinan diserahkan kepada pemohon. Dicatat sebagai akses "cetak" di log akses RME.
 */
class ReleaseRecordCopy
{
    public function __construct(private SimContext $sim, private AccessClinicalContent $access) {}

    public function handle(SimReleaseRequest $request): SimReleaseRequest
    {
        $this->sim->authorize(SimAbility::ApproveRelease);
        $this->sim->assertInWorkspace($request);

        if ($request->status !== ReleaseRequestStatus::Approved) {
            throw new BusinessRuleException('Salinan baru boleh diserahkan setelah permintaan disetujui.');
        }

        $request->update(['status' => ReleaseRequestStatus::Released, 'released_at' => now()]);

        $this->access->log($request->medicalRecord, RecordAccessAction::Print, true);
        $this->sim->activity->log('record_released', "Salinan RME diserahkan kepada {$request->requester_name}", $request->medicalRecord, [
            'release_request_id' => $request->id,
        ]);

        return $request;
    }
}
