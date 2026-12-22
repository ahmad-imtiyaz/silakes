<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\MedicalRecordStatus;
use App\Enums\RecordAccessAction;
use App\Enums\SimAbility;
use App\Enums\VisitStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimVisit;
use App\Simulation\MedicalRecordForm;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Petugas pelayanan mengisi formulir RME latihan. RME dibuat otomatis dari kunjungan
 * (satu RME per kunjungan) dan hanya bisa diubah langsung selama masih draf.
 */
class SaveRecordDraft
{
    public function __construct(private SimContext $sim, private AccessClinicalContent $access) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function handle(SimVisit $visit, array $input): SimMedicalRecord
    {
        $this->sim->authorize(SimAbility::EditRecordDraft);
        $this->sim->assertInWorkspace($visit);

        if ($visit->status === VisitStatus::Cancelled) {
            throw new BusinessRuleException('Kunjungan yang dibatalkan tidak memiliki RME.');
        }

        if (in_array($visit->status, [VisitStatus::Registered, VisitStatus::Waiting], true)) {
            throw new BusinessRuleException('RME diisi setelah pasien mulai dilayani.');
        }

        $record = $visit->medicalRecord()->first();

        if ($record !== null && $record->status !== MedicalRecordStatus::Draft) {
            throw new BusinessRuleException('RME sudah '.mb_strtolower($record->status->label()).' sehingga tidak bisa diubah langsung. Koreksi dilakukan lewat adendum setelah final.');
        }

        $form = MedicalRecordForm::normalize($input, $visit);

        return DB::transaction(function () use ($visit, $record, $form) {
            $record ??= SimMedicalRecord::query()->create([
                'sim_visit_id' => $visit->id,
                'status' => MedicalRecordStatus::Draft,
            ]);

            $record->form = $form;
            $record->updated_at = now(); // tanda RME berubah: cek kelengkapan sebelumnya perlu diulang
            $record->save();

            $this->access->log($record, RecordAccessAction::Edit, true);
            $this->sim->activity->log('record_draft_saved', "Draf RME kunjungan {$visit->visit_number} disimpan", $record);

            return $record;
        });
    }
}
