<?php

namespace App\Actions\Lab\Quality;

use App\Exceptions\BusinessRuleException;
use App\Lab\Quality\LabIndicatorCalculator;
use App\Models\AcademicTerm;
use App\Models\LabIndicator;
use App\Models\LabIndicatorSnapshot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menetapkan (membekukan) capaian tujuh indikator untuk satu semester, atau membuka penetapan dengan alasan.
 * Laporan semester memakai angka beku bila sudah ditetapkan.
 */
class SetLabIndicatorSnapshots
{
    public function handle(AcademicTerm $term, User $by): int
    {
        Gate::forUser($by)->authorize('manage-lab-quality');

        if (LabIndicatorSnapshot::query()->where('academic_term_id', $term->id)->exists()) {
            throw new BusinessRuleException('Capaian semester ini sudah ditetapkan. Buka penetapan dulu bila perlu dihitung ulang.');
        }

        $indicators = LabIndicator::query()->orderBy('position')->get();
        $calculator = new LabIndicatorCalculator($term);

        return DB::transaction(function () use ($indicators, $calculator, $term, $by) {
            foreach ($indicators as $indicator) {
                $result = $calculator->calculate($indicator);
                LabIndicatorSnapshot::query()->create([
                    'lab_indicator_id' => $indicator->id, 'academic_term_id' => $term->id,
                    'numerator' => $result->numerator, 'denominator' => $result->denominator, 'result' => $result->result,
                    'target_value' => $result->target, 'outcome' => $result->outcome, 'details' => $result->details(),
                    'set_by' => $by->id, 'set_at' => now(),
                ]);
            }
            activity('app')->event('lab_indicators_set')->causedBy($by)->performedOn($term)
                ->withProperties(['until' => $calculator->until()->toDateString()])
                ->log("Capaian indikator mutu lab {$term->name} ditetapkan");

            return $indicators->count();
        });
    }

    public function reopen(AcademicTerm $term, ?string $reason, User $by): void
    {
        Gate::forUser($by)->authorize('manage-lab-quality');

        $reason = trim((string) $reason);
        if (mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tulis alasan membuka penetapan (minimal 5 karakter).');
        }
        LabIndicatorSnapshot::query()->where('academic_term_id', $term->id)->delete();
        activity('app')->event('lab_indicators_reopened')->causedBy($by)->performedOn($term)
            ->withProperties(['reason' => $reason])->log("Penetapan indikator mutu lab {$term->name} dibuka");
    }
}
