<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\MedicalRecordStatus;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimMedicalRecord;
use App\Simulation\SimContext;

/**
 * Verifikasi RME oleh petugas rekam medis. Syaratnya: kunjungan sudah selesai dan
 * cek kelengkapan TERAKHIR (sesudah perubahan terakhir) menyatakan lengkap.
 */
class VerifyMedicalRecord
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimMedicalRecord $record): SimMedicalRecord
    {
        $this->sim->authorize(SimAbility::VerifyRecord);
        $this->sim->assertInWorkspace($record);

        if ($record->status !== MedicalRecordStatus::Draft) {
            throw new BusinessRuleException('Hanya RME berstatus draf yang bisa diverifikasi.');
        }

        if ($record->visit->status !== VisitStatus::Done) {
            throw new BusinessRuleException('RME diverifikasi setelah kunjungan selesai (pasien selesai dilayani atau pulang).');
        }

        $check = $record->completenessChecks()->latest('id')->first();

        if ($check === null || ! $check->is_complete) {
            throw new BusinessRuleException('Lakukan cek kelengkapan dulu sampai hasilnya lengkap.');
        }

        if ($record->updated_at !== null && $check->checked_at->lt($record->updated_at)) {
            throw new BusinessRuleException('RME diubah setelah cek kelengkapan terakhir. Cek ulang kelengkapannya dulu.');
        }

        $record->update([
            'status' => MedicalRecordStatus::Verified,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        $this->sim->activity->log('record_verified', "RME {$record->visit->visit_number} diverifikasi", $record);

        return $record;
    }
}
