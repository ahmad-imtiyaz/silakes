<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\EmployeeDocumentType;
use App\Enums\SimAbility;
use App\Enums\TrainingResult;
use App\Enums\TrainingStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimTraining;
use App\Models\Simulation\SimTrainingParticipant;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Bagian SDM mencatat hasil pelatihan yang disetujui, setelah tanggal selesainya tiba (rancangan 19 C):
 * setiap peserta lulus / tidak lulus / tidak hadir. Peserta lulus mendapat jam pelatihan dan, bila kegiatan
 * menghasilkan sertifikat, sertifikat otomatis tercatat terverifikasi di register dokumen (nomor
 * {PLT}/{urut}, terbit = tanggal selesai, berlaku sampai = terbit + masa berlaku). Pelatihan menjadi selesai.
 */
class RecordTrainingResults
{
    public function __construct(private SimContext $sim) {}

    /**
     * @param  array<int|string, mixed>  $results  id peserta => passed|failed|absent (atau {result, note})
     */
    public function handle(SimTraining $training, array $results): SimTraining
    {
        $this->sim->authorize(SimAbility::ManageTraining);
        $this->sim->assertInWorkspace($training);

        return DB::transaction(function () use ($training, $results): SimTraining {
            $training = SimTraining::query()->lockForUpdate()->findOrFail($training->id);

            if ($training->status !== TrainingStatus::Approved) {
                throw new BusinessRuleException("Hasil hanya dicatat untuk pelatihan yang sudah disetujui ({$training->training_number}: {$training->status->label()}).");
            }

            if ($training->ends_on->gt(CarbonImmutable::today())) {
                throw new BusinessRuleException('Hasil pelatihan dicatat setelah pelatihan selesai ('.$training->ends_on->translatedFormat('d M Y').').');
            }

            $participants = SimTrainingParticipant::query()->where('sim_training_id', $training->id)->with('employee')->orderBy('id')->lockForUpdate()->get();
            $counts = ['passed' => 0, 'failed' => 0, 'absent' => 0];

            foreach ($participants->values() as $index => $participant) {
                $raw = $results[$participant->id] ?? null;
                $result = TrainingResult::tryFrom((string) (is_array($raw) ? ($raw['result'] ?? '') : $raw));

                if ($result === null || $result === TrainingResult::Pending) {
                    throw new BusinessRuleException("Pilih hasil pelatihan untuk {$participant->employee->name}.");
                }

                $document = null;
                if ($result === TrainingResult::Passed && $training->producesCertificate()) {
                    $issued = CarbonImmutable::instance($training->ends_on);
                    $document = SimEmployeeDocument::query()->create([
                        'sim_employee_id' => $participant->sim_employee_id,
                        'type' => EmployeeDocumentType::Certificate,
                        'name' => $training->certificate_name,
                        'number' => $training->training_number.'/'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                        'issued_on' => $issued->toDateString(),
                        'expires_on' => $training->certificate_valid_years !== null ? $issued->addYears($training->certificate_valid_years)->toDateString() : null,
                        'verification_status' => VerificationStatus::Verified,
                        'notes' => "Sertifikat hasil pelatihan {$training->training_number} {$training->title} (simulasi).",
                        'recorded_by' => auth()->id(),
                        'verified_by' => auth()->id(),
                        'verified_at' => now(),
                        'verification_note' => "Terverifikasi dari hasil pelatihan {$training->training_number}.",
                    ]);
                }

                $participant->update([
                    'result' => $result,
                    'result_note' => HrRules::text(is_array($raw) ? ($raw['note'] ?? null) : null),
                    'sim_employee_document_id' => $document?->id,
                ]);
                $counts[$result->value]++;

                if ($result === TrainingResult::Passed) {
                    $this->sim->activity->log('training_participant_passed', "Peserta {$participant->employee->employee_number} {$participant->employee->name} lulus {$training->training_number}"
                        .($document !== null ? ", sertifikat {$document->number} tercatat terverifikasi" : ''), $participant, [
                            'training' => $training->training_number,
                            'certificate' => $document?->number,
                        ]);
                }
            }

            $training->update([
                'status' => TrainingStatus::Completed,
                'completed_by' => auth()->id(),
                'completer_sim_role' => $this->sim->current->role()?->value,
                'completed_at' => now(),
            ]);

            $this->sim->activity->log('training_completed', "Mencatat hasil pelatihan {$training->training_number} {$training->title}: {$counts['passed']} lulus, {$counts['failed']} tidak lulus, {$counts['absent']} tidak hadir",
                $training, $counts);

            return $training;
        });
    }
}
