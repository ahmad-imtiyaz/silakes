<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\SimAbility;
use App\Models\Simulation\SimRecordCode;
use App\Simulation\SimContext;

/**
 * Menghapus kode yang salah pilih atau ditolak saat pemeriksaan (sebelum RME final).
 */
class RemoveRecordCode
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimRecordCode $code): void
    {
        $this->sim->authorize(SimAbility::CodeRecord);
        $this->sim->assertInWorkspace($code);

        $record = $code->medicalRecord;
        AssignRecordCode::ensureNotFinal($record);

        $value = $code->referenceCode->code;
        $code->delete();

        $this->sim->activity->log('record_code_removed', "Kode {$value} dihapus dari RME {$record->visit->visit_number}", $record, ['code' => $value]);
    }
}
