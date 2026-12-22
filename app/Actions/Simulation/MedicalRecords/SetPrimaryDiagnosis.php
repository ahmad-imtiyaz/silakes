<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\CodeKind;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimRecordCode;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Menjadikan satu kode diagnosis sebagai diagnosis utama (hanya satu per RME).
 */
class SetPrimaryDiagnosis
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimRecordCode $code): SimRecordCode
    {
        $this->sim->authorize(SimAbility::CodeRecord);
        $this->sim->assertInWorkspace($code);

        $record = $code->medicalRecord;
        AssignRecordCode::ensureNotFinal($record);

        if ($code->kind !== CodeKind::Diagnosis) {
            throw new BusinessRuleException('Hanya kode diagnosis yang bisa menjadi diagnosis utama.');
        }

        DB::transaction(function () use ($record, $code): void {
            $record->codes()->whereKeyNot($code->id)->update(['is_primary' => false]);
            $code->update(['is_primary' => true]);

            $this->sim->activity->log('record_primary_diagnosis_set', "Diagnosis utama RME {$record->visit->visit_number} diganti ke {$code->referenceCode->code}", $record);
        });

        return $code;
    }
}
