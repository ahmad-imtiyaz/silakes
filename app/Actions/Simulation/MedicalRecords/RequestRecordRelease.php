<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\MedicalRecordStatus;
use App\Enums\ReleaseRequestStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimReleaseRequest;
use App\Simulation\SimContext;

/**
 * Mencatat permintaan salinan RME (pelepasan informasi). Belum boleh diserahkan sebelum disetujui.
 */
class RequestRecordRelease
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimMedicalRecord $record, string $requesterName, string $purpose): SimReleaseRequest
    {
        $this->sim->authorize(SimAbility::ManageRecordFiles);
        $this->sim->assertInWorkspace($record);

        if ($record->status !== MedicalRecordStatus::Final) {
            throw new BusinessRuleException('Salinan hanya bisa diminta untuk RME yang sudah final.');
        }

        $requesterName = trim($requesterName);
        $purpose = trim($purpose);

        if ($requesterName === '' || $purpose === '') {
            throw new BusinessRuleException('Nama pemohon dan keperluan wajib diisi.');
        }

        $request = SimReleaseRequest::query()->create([
            'sim_medical_record_id' => $record->id,
            'requester_name' => $requesterName,
            'purpose' => $purpose,
            'status' => ReleaseRequestStatus::Pending,
        ]);

        $this->sim->activity->log('record_release_requested', "Permintaan salinan RME {$record->visit->visit_number} oleh {$requesterName}", $record, [
            'purpose' => $purpose,
        ]);

        return $request;
    }
}
