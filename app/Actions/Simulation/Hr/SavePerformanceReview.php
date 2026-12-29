<?php

namespace App\Actions\Simulation\Hr;

use App\Enums\PerformanceReviewStatus;
use App\Enums\SimAbility;
use App\Exceptions\BusinessRuleException;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimPerformanceReview;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\PerformanceCalculator;
use App\Simulation\Hr\PerformanceReviews;
use App\Simulation\SimContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Kepala Unit menyusun penilaian kinerja (PKP-) seorang pegawai: periode (paling lama 12 bulan, berakhir paling
 * lambat hari ini), sasaran kerja (target & realisasi; bawaan dari hasil kerja uraian jabatan berlaku), dan
 * rencana pengembangan (paling banyak 3 judul pelatihan). Saat diajukan ke pegawai, nilai komponen dihitung
 * dan dibekukan; realisasi semua sasaran wajib terisi.
 */
class SavePerformanceReview
{
    public function __construct(
        private SimContext $sim,
        private PerformanceReviews $reviews,
        private PerformanceCalculator $calculator,
    ) {}

    /**
     * @param  array<string, mixed>  $data  sim_employee_id (baru), period_start, period_end, goals[], development_plan
     */
    public function handle(array $data, ?SimPerformanceReview $review = null): SimPerformanceReview
    {
        $this->sim->authorize(SimAbility::AssessPerformance);
        if ($review !== null) {
            $this->sim->assertInWorkspace($review);
        }
        $workspace = $this->sim->workspace();
        $settings = HrDevelopmentSettings::for($workspace);

        return DB::transaction(function () use ($data, $review, $settings, $workspace): SimPerformanceReview {
            if ($review !== null) {
                $review = SimPerformanceReview::query()->with('employee')->lockForUpdate()->findOrFail($review->id);
                if (! $review->isEditable()) {
                    throw new BusinessRuleException("Penilaian {$review->review_number} sudah {$review->status->label()}; tidak bisa diubah.");
                }
                $employee = $review->employee;
            } else {
                $employee = SimEmployee::query()->lockForUpdate()->find((int) ($data['sim_employee_id'] ?? 0))
                    ?? throw new BusinessRuleException('Pilih pegawai yang dinilai.');
                $this->sim->assertInWorkspace($employee);

                if (! $employee->is_active || ($employee->started_on !== null && $employee->started_on->isFuture())) {
                    throw new BusinessRuleException("{$employee->name} tidak aktif atau belum mulai bekerja.");
                }

                $open = $this->reviews->inProgress($employee);
                if ($open !== null) {
                    throw new BusinessRuleException("{$employee->name} masih punya penilaian {$open->review_number} ({$open->status->label()}).");
                }
            }

            [$start, $end] = $this->period($data, $employee);
            $goals = $this->goals($data['goals'] ?? [], $settings, false);
            $plan = HrRules::isBlank($data['development_plan'] ?? null) ? [] : HrRules::items($data['development_plan'], 'Rencana pengembangan', 3);
            $plan = array_map(fn (string $topic) => mb_substr($topic, 0, 150), $plan);
            $description = $this->reviews->currentJobDescription($employee, $end)
                ?? throw new BusinessRuleException("Jabatan {$employee->position} ({$employee->serviceUnit?->name}) belum punya uraian jabatan disetujui yang berlaku pada "
                    .$end->translatedFormat('d M Y').'. Susun dan ajukan di menu Analisis Jabatan dulu (sumber sasaran kerja).');

            $attributes = [
                'sim_job_description_id' => $description->id,
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'development_plan' => $plan,
            ];

            if ($review === null) {
                $review = SimPerformanceReview::query()->create($attributes + [
                    'review_number' => $this->sim->numbers->hrNumber($workspace, 'PKP'),
                    'sim_employee_id' => $employee->id,
                    'status' => PerformanceReviewStatus::Draft,
                    'prepared_by' => auth()->id(),
                    'preparer_sim_role' => $this->sim->current->role()?->value,
                ]);
                $event = 'performance_review_created';
                $verb = 'Menyusun';
            } else {
                $review->update($attributes);
                $review->goals()->delete();
                $event = 'performance_review_updated';
                $verb = 'Mengubah';
            }

            foreach ($goals as $index => $goal) {
                $review->goals()->create($goal + ['position' => $index + 1]);
            }

            $this->sim->activity->log($event, "{$verb} penilaian kinerja {$review->review_number} {$employee->employee_number} {$employee->name}", $review, [
                'period' => $start->toDateString().' – '.$end->toDateString(),
                'goals' => count($goals),
            ]);

            return $review->refresh();
        });
    }

    /** Ajukan ke pegawai: hitung dan bekukan nilai komponen. */
    public function submit(SimPerformanceReview $review): SimPerformanceReview
    {
        $this->sim->authorize(SimAbility::AssessPerformance);
        $this->sim->assertInWorkspace($review);
        $workspace = $this->sim->workspace();
        $hr = HrSettings::for($workspace);
        $settings = HrDevelopmentSettings::for($workspace);

        return DB::transaction(function () use ($review, $hr, $settings): SimPerformanceReview {
            $review = SimPerformanceReview::query()->with(['employee.documents', 'goals'])->lockForUpdate()->findOrFail($review->id);

            if (! $review->isEditable()) {
                throw new BusinessRuleException("Penilaian {$review->review_number} sudah {$review->status->label()}.");
            }

            $this->goals($review->goals->map(fn ($goal) => ['description' => $goal->description, 'target' => $goal->target, 'actual' => $goal->actual])->all(), $settings, true);

            $result = $this->calculator->calculate($review->employee, $review->period_start, $review->period_end, $review->goals->map(fn ($goal) => [
                'target' => $goal->target, 'actual' => $goal->actual,
            ]), $hr, $settings);

            $review->update([
                'components' => array_map(fn (array $component) => $component + ['calculated_at' => now()->toDateTimeString()], $result['components']),
                'score' => $result['score'],
                'rating' => $result['rating'],
                'status' => PerformanceReviewStatus::Submitted,
                'submitted_at' => now(),
                'employee_response' => null,
                'response_note' => null,
                'responded_by' => null,
                'responder_sim_role' => null,
                'responded_at' => null,
            ]);

            $this->sim->activity->log('performance_review_submitted', "Mengajukan penilaian kinerja {$review->review_number} {$review->employee->employee_number} {$review->employee->name} ke pegawai", $review, [
                'score' => $result['score'],
                'rating' => $result['rating']?->value,
            ]);

            return $review;
        });
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function period(array $data, SimEmployee $employee): array
    {
        $start = HrRules::date($data['period_start'] ?? null, 'Awal periode');
        $end = HrRules::date($data['period_end'] ?? null, 'Akhir periode');

        if ($end->gt(now()->startOfDay())) {
            throw new BusinessRuleException('Akhir periode paling lambat hari ini (kinerja dinilai dari data yang sudah terjadi).');
        }

        if ($start->gt($end)) {
            throw new BusinessRuleException('Awal periode harus sebelum akhir periode.');
        }

        if ($start->addMonthsNoOverflow(12)->lte($end)) {
            throw new BusinessRuleException('Periode penilaian paling lama 12 bulan.');
        }

        if ($employee->started_on !== null && $start->lt($employee->started_on->copy()->startOfDay())) {
            throw new BusinessRuleException("Awal periode tidak boleh sebelum {$employee->name} mulai bekerja (".$employee->started_on->translatedFormat('d M Y').').');
        }

        return [$start, $end];
    }

    /**
     * @return list<array{description: string, output_unit: ?string, target: float, actual: ?float, from_job_description: bool}>
     */
    private function goals(mixed $rows, HrDevelopmentSettings $settings, bool $requireActual): array
    {
        $goals = [];

        foreach ((array) $rows as $row) {
            $row = (array) $row;
            $description = HrRules::text($row['description'] ?? null, 500);

            if ($description === null) {
                if (HrRules::isBlank($row['target'] ?? null) && HrRules::isBlank($row['actual'] ?? null)) {
                    continue;
                }
                throw new BusinessRuleException('Tulis uraian setiap sasaran kerja.');
            }

            $target = HrRules::number($row['target'] ?? null, "Target sasaran \"{$description}\"", 0.01, 1_000_000);
            $actual = HrRules::isBlank($row['actual'] ?? null) ? null : HrRules::number($row['actual'], "Realisasi sasaran \"{$description}\"", 0, 1_000_000);

            if ($requireActual && $actual === null) {
                throw new BusinessRuleException("Isi realisasi sasaran \"{$description}\" sebelum diajukan ke pegawai.");
            }

            $goals[] = [
                'description' => $description,
                'output_unit' => HrRules::text($row['output_unit'] ?? null, 60),
                'target' => $target,
                'actual' => $actual,
                'from_job_description' => filter_var($row['from_job_description'] ?? false, FILTER_VALIDATE_BOOL),
            ];
        }

        if ($goals === []) {
            throw new BusinessRuleException('Isi paling sedikit satu sasaran kerja.');
        }

        if (count($goals) > $settings->maxGoals) {
            throw new BusinessRuleException("Sasaran kerja paling banyak {$settings->maxGoals} butir.");
        }

        return $goals;
    }
}
