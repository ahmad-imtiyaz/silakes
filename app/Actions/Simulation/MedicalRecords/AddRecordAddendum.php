<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\MedicalRecordStatus;
use App\Enums\RecordAccessAction;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimRecordAddendum;
use App\Simulation\MedicalRecordForm;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Koreksi RME final lewat adendum (uji penerimaan U-02): versi lama disimpan, alasan wajib,
 * nomor versi naik satu. Isi lama tidak pernah ditimpa tanpa jejak.
 */
class AddRecordAddendum
{
    public function __construct(private SimContext $sim, private AccessClinicalContent $access) {}

    /**
     * @param  array<string, mixed>  $input  isi formulir lengkap sesudah dikoreksi
     */
    public function handle(SimMedicalRecord $record, array $input, string $reason): SimRecordAddendum
    {
        $this->sim->authorize(SimAbility::AddAddendum);
        $this->sim->assertInWorkspace($record);

        if ($record->status !== MedicalRecordStatus::Final) {
            throw new BusinessRuleException('Adendum hanya untuk RME yang sudah final. RME yang belum final diubah langsung oleh Petugas Pelayanan.');
        }

        $reason = trim($reason);
        if ($reason === '') {
            throw new BusinessRuleException('Alasan koreksi (adendum) wajib diisi.');
        }

        $visit = $record->visit;
        $old = MedicalRecordForm::normalize($record->form ?? [], $visit);
        $new = MedicalRecordForm::normalize($input, $visit);

        $changes = [];
        foreach ($new as $key => $value) {
            if ($value !== $old[$key]) {
                $changes[$key] = ['from' => $old[$key], 'to' => $value];
            }
        }

        if ($changes === []) {
            throw new BusinessRuleException('Tidak ada isian yang berubah.');
        }

        return DB::transaction(function () use ($record, $old, $new, $changes, $reason, $visit) {
            $version = $record->version + 1;

            $addendum = SimRecordAddendum::query()->create([
                'sim_medical_record_id' => $record->id,
                'version_number' => $version,
                'previous_form' => $old,
                'changes' => $changes,
                'author_id' => auth()->id(),
                'author_sim_role' => $this->sim->current->role(),
                'reason' => $reason,
            ]);

            $record->update(['form' => $new, 'version' => $version]);

            $this->access->log($record, RecordAccessAction::Edit, true);
            $this->sim->activity->log('record_addendum_added', "Adendum versi {$version} untuk RME {$visit->visit_number}", $record, [
                'version' => $version,
                'fields' => array_keys($changes),
            ], $reason);

            return $addendum;
        });
    }
}
