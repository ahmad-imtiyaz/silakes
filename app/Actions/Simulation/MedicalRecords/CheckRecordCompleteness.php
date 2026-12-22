<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\MedicalRecordStatus;
use App\Enums\SimAbility;
use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimCompletenessCheck;
use App\Models\Simulation\SimMedicalRecord;
use App\Simulation\MedicalRecordForm;
use App\Simulation\SimContext;

/**
 * Assembling / analisis kuantitatif: petugas rekam medis menandai butir yang ada.
 * Penilaiannya di tangan mahasiswa (tidak dihitung otomatis), karena itulah yang dilatih.
 * Berkas yang tidak lengkap dikembalikan ke Petugas Pelayanan beserta catatannya.
 */
class CheckRecordCompleteness
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<string, mixed>  $marks  kunci butir => ada/tidak
     */
    public function handle(SimMedicalRecord $record, array $marks, ?string $notes = null): SimCompletenessCheck
    {
        $this->sim->authorize(SimAbility::VerifyRecord);
        $this->sim->assertInWorkspace($record);

        if ($record->status !== MedicalRecordStatus::Draft) {
            throw new BusinessRuleException('Cek kelengkapan dilakukan sebelum RME diverifikasi.');
        }

        $checklist = [];
        foreach (array_keys(MedicalRecordForm::checklist($record->visit)) as $key) {
            $checklist[$key] = (bool) ($marks[$key] ?? false);
        }

        $complete = ! in_array(false, $checklist, true);
        $notes = trim((string) $notes);

        if (! $complete && $notes === '') {
            throw new BusinessRuleException('Tuliskan catatan kekurangan agar Petugas Pelayanan tahu apa yang harus dilengkapi.');
        }

        $check = SimCompletenessCheck::query()->create([
            'sim_medical_record_id' => $record->id,
            'checklist' => $checklist,
            'is_complete' => $complete,
            'returned_to_sim_role' => $complete ? null : SimRole::CareProvider->value,
            'notes' => $notes === '' ? null : $notes,
            'checked_by' => auth()->id(),
            'checked_at' => now(),
        ]);

        $visitNumber = $record->visit->visit_number;
        $this->sim->activity->log(
            'record_completeness_checked',
            $complete ? "RME {$visitNumber} dinyatakan lengkap" : "RME {$visitNumber} dikembalikan ke Petugas Pelayanan",
            $record,
            ['checklist' => $checklist, 'is_complete' => $complete],
            $complete ? null : $notes,
        );

        return $check;
    }
}
