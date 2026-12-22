<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\CodeKind;
use App\Enums\MedicalRecordStatus;
use App\Enums\SimAbility;
use App\Enums\VerificationStatus;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimRecordCode;
use App\Simulation\SimContext;

/**
 * Finalisasi RME (uji penerimaan U-02). Setelah final, isinya tidak bisa diubah langsung:
 * koreksi hanya lewat adendum (AGENT.md §2.6).
 */
class FinalizeMedicalRecord
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimMedicalRecord $record): SimMedicalRecord
    {
        $this->sim->authorize(SimAbility::VerifyRecord);
        $this->sim->assertInWorkspace($record);

        if ($record->status === MedicalRecordStatus::Final) {
            throw new BusinessRuleException('RME ini sudah final.');
        }

        if ($record->status !== MedicalRecordStatus::Verified) {
            throw new BusinessRuleException('Verifikasi RME dulu sebelum finalisasi.');
        }

        if ($record->visit->status !== VisitStatus::Done) {
            throw new BusinessRuleException('Kunjungan belum selesai, RME belum bisa difinalisasi.');
        }

        $codes = $record->codes()->get();

        if (! $codes->contains(fn (SimRecordCode $code) => $code->kind === CodeKind::Diagnosis && $code->is_primary)) {
            throw new BusinessRuleException('Belum ada diagnosis utama yang dikode. Minta Petugas Pengodean mengode dulu.');
        }

        $pending = $codes->filter(fn (SimRecordCode $code) => $code->verification_status === VerificationStatus::Pending)->count();
        if ($pending > 0) {
            throw new BusinessRuleException("Masih ada {$pending} kode yang belum diperiksa.");
        }

        if ($codes->contains(fn (SimRecordCode $code) => $code->verification_status === VerificationStatus::Rejected)) {
            throw new BusinessRuleException('Ada kode yang ditolak. Petugas Pengodean harus menghapus atau menggantinya dulu.');
        }

        $record->update([
            'status' => MedicalRecordStatus::Final,
            'finalized_by' => auth()->id(),
            'finalized_at' => now(),
        ]);

        $record->visit->patient->recordFile()->update(['last_activity_at' => now()]);

        $this->sim->activity->log('record_finalized', "RME {$record->visit->visit_number} difinalisasi", $record);

        return $record;
    }
}
