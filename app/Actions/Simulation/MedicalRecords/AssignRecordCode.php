<?php

namespace App\Actions\Simulation\MedicalRecords;

use App\Enums\CodeKind;
use App\Enums\MedicalRecordStatus;
use App\Enums\SimAbility;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\ReferenceCode;
use App\Models\Simulation\SimMedicalRecord;
use App\Models\Simulation\SimRecordCode;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Petugas pengodean memilih kode LATIHAN dari daftar kode paket praktik.
 * Aplikasi tidak menyarankan kode: mahasiswa memilih sendiri berdasarkan isi RME.
 */
class AssignRecordCode
{
    public function __construct(private SimContext $sim) {}

    public function handle(SimMedicalRecord $record, ReferenceCode $code, bool $primary = false): SimRecordCode
    {
        $this->sim->authorize(SimAbility::CodeRecord);
        $this->sim->assertInWorkspace($record);
        self::ensureNotFinal($record);

        if ($record->codes()->where('reference_code_id', $code->id)->exists()) {
            throw new BusinessRuleException("Kode {$code->code} sudah ada di RME ini.");
        }

        $kind = $code->system->codeKind();

        if ($kind === CodeKind::Procedure) {
            $primary = false;
        } elseif (! $record->codes()->where('kind', CodeKind::Diagnosis->value)->exists()) {
            $primary = true; // diagnosis pertama otomatis menjadi diagnosis utama
        }

        return DB::transaction(function () use ($record, $code, $kind, $primary) {
            if ($primary) {
                $record->codes()->update(['is_primary' => false]);
            }

            $recordCode = SimRecordCode::query()->create([
                'sim_medical_record_id' => $record->id,
                'reference_code_id' => $code->id,
                'kind' => $kind,
                'is_primary' => $primary,
                'coded_by' => auth()->id(),
                'verification_status' => VerificationStatus::Pending,
            ]);

            $this->sim->activity->log('record_coded', "Kode {$code->code} ditambahkan ke RME {$record->visit->visit_number}", $record, [
                'code' => $code->code,
                'kind' => $kind->value,
                'is_primary' => $primary,
            ]);

            return $recordCode;
        });
    }

    public static function ensureNotFinal(SimMedicalRecord $record): void
    {
        if ($record->status === MedicalRecordStatus::Final) {
            throw new BusinessRuleException('RME sudah final. Kodenya tidak bisa diubah lagi.');
        }
    }
}
