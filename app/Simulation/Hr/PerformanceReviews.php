<?php

namespace App\Simulation\Hr;

use App\Enums\PerformanceReviewStatus;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimJobDescription;
use App\Models\Simulation\SimPerformanceReview;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Bantuan penilaian kinerja (rancangan 19 E): uraian jabatan berlaku sebagai sumber sasaran, isian sasaran
 * bawaan dari hasil kerja uraian jabatan, periode bawaan, dan penilaian yang masih berjalan.
 */
class PerformanceReviews
{
    public function __construct(private JobDescriptionVersions $versions) {}

    /** Uraian jabatan yang berlaku untuk jabatan + unit pegawai (disetujui Pimpinan dan sudah berlaku). */
    public function currentJobDescription(SimEmployee $employee, ?CarbonInterface $today = null): ?SimJobDescription
    {
        if ($employee->position === null || $employee->position === '') {
            return null;
        }

        $versions = $this->versions->versionsOf($employee->position, $employee->sim_service_unit_id);
        $states = $this->versions->states($versions, $today);

        return $versions->first(fn (SimJobDescription $description) => ($states[$description->id] ?? null) === JobDescriptionState::Current);
    }

    /**
     * Sasaran bawaan: satu baris per hasil kerja uraian jabatan berlaku (paling banyak sesuai paket); target
     * dan realisasi diisi Kepala Unit.
     *
     * @return list<array{description: string, output_unit: ?string, target: null, actual: null, from_job_description: bool}>
     */
    public function defaultGoals(SimEmployee $employee, HrDevelopmentSettings $settings, ?CarbonInterface $today = null): array
    {
        $description = $this->currentJobDescription($employee, $today);

        return array_map(fn (string $output) => [
            'description' => $output,
            'output_unit' => null,
            'target' => null,
            'actual' => null,
            'from_job_description' => true,
        ], array_slice(array_values((array) ($description?->outputs ?? [])), 0, $settings->maxGoals));
    }

    /**
     * Periode bawaan: beberapa bulan terakhir sampai hari ini (paket: 3 bulan), tidak sebelum mulai kerja.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    public function defaultPeriod(SimEmployee $employee, HrDevelopmentSettings $settings, ?CarbonInterface $today = null): array
    {
        $end = CarbonImmutable::instance($today ?? now())->startOfDay();
        $start = $end->subMonthsNoOverflow($settings->performancePeriodMonths)->addDay();

        if ($employee->started_on !== null) {
            $start = $start->max(CarbonImmutable::instance($employee->started_on)->startOfDay());
        }

        return [$start, $end];
    }

    /** Penilaian pegawai yang belum ditetapkan (satu pegawai hanya satu). */
    public function inProgress(SimEmployee $employee, ?int $ignoreId = null): ?SimPerformanceReview
    {
        return SimPerformanceReview::query()
            ->where('sim_employee_id', $employee->id)
            ->where('status', '!=', PerformanceReviewStatus::Finalized->value)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->first();
    }
}
