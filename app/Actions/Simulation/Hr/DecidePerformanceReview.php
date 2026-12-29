<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\EmployeeResponse;
use App\Enums\PerformanceReviewStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimPerformanceReview;
use App\Simulation\SimContext;
use Illuminate\Support\Facades\DB;

/**
 * Tanggapan pegawai dan penetapan penilaian kinerja (rancangan 19 E): Pegawai menyatakan setuju atau keberatan
 * (keberatan wajib beralasan); Bagian SDM menetapkan (wajib catatan bila pegawai keberatan) atau mengembalikan
 * ke Kepala Unit dengan alasan. Nilai yang ditetapkan = nilai yang dibekukan saat diajukan.
 */
class DecidePerformanceReview
{
    public function __construct(private SimContext $sim) {}

    public function respond(SimPerformanceReview $review, string $response, ?string $note = null): SimPerformanceReview
    {
        $this->sim->authorize(SimAbility::RespondPerformance);
        $this->sim->assertInWorkspace($review);
        $response = EmployeeResponse::tryFrom($response) ?? throw new BusinessRuleException('Pilih tanggapan: setuju atau keberatan.');
        $note = $response === EmployeeResponse::Object ? HrRules::reason($note, 'keberatan') : HrRules::text($note);

        return DB::transaction(function () use ($review, $response, $note): SimPerformanceReview {
            $review = SimPerformanceReview::query()->with('employee')->lockForUpdate()->findOrFail($review->id);

            if ($review->status !== PerformanceReviewStatus::Submitted) {
                throw new BusinessRuleException("Penilaian {$review->review_number} tidak sedang menunggu tanggapan pegawai ({$review->status->label()}).");
            }

            $review->update([
                'employee_response' => $response,
                'response_note' => $note,
                'responded_by' => auth()->id(),
                'responder_sim_role' => $this->sim->current->role()?->value,
                'responded_at' => now(),
                'status' => PerformanceReviewStatus::Responded,
            ]);

            $this->sim->activity->log('performance_review_responded', "Pegawai {$review->employee->employee_number} {$review->employee->name} {$response->label()} atas penilaian {$review->review_number}", $review, [
                'response' => $response->value,
            ], $note);

            return $review;
        });
    }

    public function finalize(SimPerformanceReview $review, ?string $note = null): SimPerformanceReview
    {
        $this->sim->authorize(SimAbility::FinalizePerformance);
        $this->sim->assertInWorkspace($review);

        return DB::transaction(function () use ($review, $note): SimPerformanceReview {
            $review = SimPerformanceReview::query()->with('employee')->lockForUpdate()->findOrFail($review->id);
            $this->assertResponded($review);

            $note = $review->employee_response === EmployeeResponse::Object
                ? HrRules::reason($note, 'penetapan atas keberatan pegawai')
                : HrRules::text($note);

            $review->update([
                'status' => PerformanceReviewStatus::Finalized,
                'finalized_by' => auth()->id(),
                'finalizer_sim_role' => $this->sim->current->role()?->value,
                'finalized_at' => now(),
                'decision_note' => $note,
            ]);

            $this->sim->activity->log('performance_review_finalized', "Menetapkan penilaian kinerja {$review->review_number} {$review->employee->employee_number} {$review->employee->name}: "
                .angka((float) $review->score, 2).' ('.$review->rating?->label().')', $review, [
                    'score' => $review->score,
                    'rating' => $review->rating?->value,
                    'development_plan' => $review->developmentTopics(),
                ], $note);

            return $review;
        });
    }

    public function returnToUnit(SimPerformanceReview $review, ?string $reason): SimPerformanceReview
    {
        $this->sim->authorize(SimAbility::FinalizePerformance);
        $this->sim->assertInWorkspace($review);
        $reason = HrRules::reason($reason, 'pengembalian');

        return DB::transaction(function () use ($review, $reason): SimPerformanceReview {
            $review = SimPerformanceReview::query()->with('employee')->lockForUpdate()->findOrFail($review->id);
            $this->assertResponded($review);

            $review->update(['status' => PerformanceReviewStatus::Returned, 'decision_note' => $reason]);
            $this->sim->activity->log('performance_review_returned', "Mengembalikan penilaian kinerja {$review->review_number} {$review->employee->employee_number} {$review->employee->name} ke Kepala Unit", $review, [], $reason);

            return $review;
        });
    }

    private function assertResponded(SimPerformanceReview $review): void
    {
        if ($review->status !== PerformanceReviewStatus::Responded) {
            throw new BusinessRuleException("Penilaian {$review->review_number} belum ditanggapi pegawai ({$review->status->label()}).");
        }
    }
}
