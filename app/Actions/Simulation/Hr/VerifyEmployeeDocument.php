<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\SimAbility;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployeeDocument;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM memverifikasi dokumen pegawai (dokumen Bu Arum U-05A: "Catat verifikasi kontrak, ijazah,
 * sertifikat, STR, SIP, dan izin lainnya sesuai profesi"). Hanya dokumen yang menunggu yang bisa diputuskan.
 */
class VerifyEmployeeDocument
{
    public function __construct(private SimContext $sim) {}

    public function verify(SimEmployeeDocument $document, ?string $note = null): SimEmployeeDocument
    {
        return $this->decide($document, VerificationStatus::Verified, HrRules::text($note));
    }

    public function reject(SimEmployeeDocument $document, ?string $reason): SimEmployeeDocument
    {
        return $this->decide($document, VerificationStatus::Rejected, HrRules::reason($reason, 'penolakan dokumen'));
    }

    private function decide(SimEmployeeDocument $document, VerificationStatus $status, ?string $note): SimEmployeeDocument
    {
        $this->sim->authorize(SimAbility::ManageEmployees);
        $this->sim->assertInWorkspace($document);

        return DB::transaction(function () use ($document, $status, $note): SimEmployeeDocument {
            $document = SimEmployeeDocument::query()->with('employee')->lockForUpdate()->findOrFail($document->id);

            if ($document->verification_status !== VerificationStatus::Pending) {
                throw new BusinessRuleException("{$document->name} {$document->number} sudah {$document->verification_status->label()}.");
            }

            $document->update(['verification_status' => $status, 'verified_by' => auth()->id(), 'verified_at' => now(), 'verification_note' => $note]);

            $verified = $status === VerificationStatus::Verified;
            $this->sim->activity->log($verified ? 'employee_document_verified' : 'employee_document_rejected',
                ($verified ? 'Memverifikasi' : 'Menolak')." {$document->name} {$document->number} milik {$document->employee->employee_number} {$document->employee->name}",
                $document, ['type' => $document->type->value], $note);

            return $document;
        });
    }
}
