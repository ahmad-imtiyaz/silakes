<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\SimAbility;
use App\Enums\VerificationStatus;
use App\Models\Simulation\SimRecordCode;
use App\Simulation\SimContext;

/**
 * Petugas rekam medis memeriksa kode pilihan petugas pengodean: diterima atau ditolak.
 */
class VerifyRecordCode
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimRecordCode $code, bool $approve): SimRecordCode
    {
        $this->sim->authorize(SimAbility::VerifyRecord);
        $this->sim->assertInWorkspace($code);

        $record = $code->medicalRecord;
        AssignRecordCode::ensureNotFinal($record);

        $code->update([
            'verification_status' => $approve ? VerificationStatus::Verified : VerificationStatus::Rejected,
            'verified_by' => auth()->id(),
        ]);

        $this->sim->activity->log(
            $approve ? 'record_code_verified' : 'record_code_rejected',
            "Kode {$code->referenceCode->code} pada RME {$record->visit->visit_number} ".($approve ? 'diterima' : 'ditolak'),
            $record,
            ['code' => $code->referenceCode->code],
        );

        return $code;
    }
}
