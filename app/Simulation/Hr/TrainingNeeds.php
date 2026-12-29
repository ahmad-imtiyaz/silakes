<?php

namespace App\Simulation\Hr;

use App\Enums\EmployeeDocumentType;
use App\Enums\PerformanceReviewStatus;
use App\Enums\TrainingNeedSource;
use App\Enums\TrainingResult;
use App\Enums\TrainingStatus;
use App\Enums\VerificationStatus;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimEmployeeDocument;
use App\Models\Simulation\SimPerformanceReview;
use App\Models\Simulation\SimShiftRequirement;
use App\Models\Simulation\SimTrainingParticipant;
use App\Models\SimWorkspace;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Daftar kebutuhan pelatihan (rancangan 19, C. Pelatihan), dihitung dari data dan tidak disimpan.
 *
 * P-1 Kompetensi wajib jadwal: pegawai aktif di unit yang kebutuhan shiftnya mewajibkan kompetensi untuk
 * profesinya (mis. perawat IGD → BTCLS), tetapi tidak punya sertifikat terverifikasi yang masih berlaku lebih
 * dari batas pengingat dokumen (90 hari). P-2 Rencana pengembangan: judul pelatihan di rencana pengembangan
 * penilaian kinerja yang sudah ditetapkan, sampai pegawai lulus pelatihan yang cocok sesudah tanggal penetapan.
 * Kebutuhan yang sudah masuk kegiatan pelatihan yang belum selesai tetap tampil dengan tanda "sudah direncanakan".
 */
class TrainingNeeds
{
    public function __construct(private EmployeeDocuments $documents) {}

    /**
     * @return Collection<int, TrainingNeed>
     */
    public function all(SimWorkspace $workspace, ?CarbonInterface $today = null): Collection
    {
        $today = CarbonImmutable::instance($today ?? now())->startOfDay();
        $reminderDays = HrSettings::for($workspace)->reminderDays;

        $planned = SimTrainingParticipant::query()
            ->whereHas('training', fn ($q) => $q->whereIn('status', [TrainingStatus::Draft->value, TrainingStatus::Submitted->value, TrainingStatus::Approved->value]))
            ->with('training')
            ->get()
            ->groupBy('sim_employee_id');

        return $this->competencyNeeds($today, $reminderDays, $planned)
            ->concat($this->developmentNeeds($planned))
            ->sortBy([
                fn (TrainingNeed $a, TrainingNeed $b) => $a->source->value <=> $b->source->value,
                fn (TrainingNeed $a, TrainingNeed $b) => ($a->dueOn?->timestamp ?? 0) <=> ($b->dueOn?->timestamp ?? 0),
                fn (TrainingNeed $a, TrainingNeed $b) => $a->employee->employee_number <=> $b->employee->employee_number,
            ])->values();
    }

    /**
     * P-1 kompetensi wajib jadwal.
     *
     * @param  Collection<int, Collection<int, SimTrainingParticipant>>  $planned
     * @return Collection<int, TrainingNeed>
     */
    private function competencyNeeds(CarbonImmutable $today, int $reminderDays, Collection $planned): Collection
    {
        $requirements = SimShiftRequirement::query()
            ->whereNotNull('competency')
            ->get(['sim_service_unit_id', 'profession', 'competency'])
            ->unique(fn (SimShiftRequirement $row) => $row->sim_service_unit_id.'|'.mb_strtolower($row->profession).'|'.mb_strtolower((string) $row->competency))
            ->values();

        if ($requirements->isEmpty()) {
            return collect();
        }

        $employees = SimEmployee::query()
            ->where('is_active', true)
            ->whereIn('sim_service_unit_id', $requirements->pluck('sim_service_unit_id')->unique())
            ->with(['documents', 'serviceUnit'])
            ->orderBy('employee_number')
            ->get();

        $needs = collect();

        foreach ($requirements as $requirement) {
            $competency = (string) $requirement->competency;

            foreach ($employees as $employee) {
                if ($employee->sim_service_unit_id !== $requirement->sim_service_unit_id || mb_strtolower($employee->profession) !== mb_strtolower($requirement->profession)) {
                    continue;
                }

                if ($this->documents->hasValid($employee, EmployeeDocumentType::Certificate, $today->addDays($reminderDays), $competency)) {
                    continue;
                }

                [$reason, $due] = $this->competencyReason($employee, $competency, $today, $reminderDays);
                $need = new TrainingNeed($employee, TrainingNeedSource::Competency, $competency, $reason, $due);
                $plan = collect($planned[$employee->id] ?? [])->first(fn (SimTrainingParticipant $p) => $need->matches($p->training->title, $p->training->certificate_name));

                $needs->push($plan === null ? $need : new TrainingNeed($employee, $need->source, $need->topic, $need->reason, $need->dueOn, $plan->training));
            }
        }

        return $needs;
    }

    /**
     * P-2 rencana pengembangan dari penilaian kinerja yang ditetapkan (satu kebutuhan per pegawai + judul,
     * dari penetapan terbaru).
     *
     * @param  Collection<int, Collection<int, SimTrainingParticipant>>  $planned
     * @return Collection<int, TrainingNeed>
     */
    private function developmentNeeds(Collection $planned): Collection
    {
        $reviews = SimPerformanceReview::query()
            ->where('status', PerformanceReviewStatus::Finalized->value)
            ->whereHas('employee', fn ($q) => $q->where('is_active', true))
            ->with('employee.serviceUnit')
            ->orderByDesc('finalized_at')
            ->get();

        if ($reviews->isEmpty()) {
            return collect();
        }

        $passed = SimTrainingParticipant::query()
            ->where('result', TrainingResult::Passed->value)
            ->whereHas('training', fn ($q) => $q->where('status', TrainingStatus::Completed->value))
            ->with('training')
            ->get()
            ->groupBy('sim_employee_id');

        $needs = collect();
        $seen = [];

        foreach ($reviews as $review) {
            $employee = $review->employee;

            foreach ($review->developmentTopics() as $topic) {
                $key = $employee->id.'|'.mb_strtolower($topic);
                if (isset($seen[$key])) {
                    continue;
                }
                $seen[$key] = true;

                $need = new TrainingNeed($employee, TrainingNeedSource::Development, $topic,
                    "Rencana pengembangan penilaian kinerja {$review->review_number} (ditetapkan ".$review->finalized_at->translatedFormat('d M Y').').');

                $done = collect($passed[$employee->id] ?? [])->first(fn (SimTrainingParticipant $p) => $need->matches($p->training->title, $p->training->certificate_name)
                    && $p->training->ends_on->gte($review->finalized_at->copy()->startOfDay()));
                if ($done !== null) {
                    continue;
                }

                $plan = collect($planned[$employee->id] ?? [])->first(fn (SimTrainingParticipant $p) => $need->matches($p->training->title, $p->training->certificate_name));
                $needs->push($plan === null ? $need : new TrainingNeed($employee, $need->source, $need->topic, $need->reason, null, $plan->training));
            }
        }

        return $needs;
    }

    /**
     * Kebutuhan seorang pegawai saja.
     *
     * @return Collection<int, TrainingNeed>
     */
    public function forEmployee(SimWorkspace $workspace, SimEmployee $employee, ?CarbonInterface $today = null): Collection
    {
        return $this->all($workspace, $today)->filter(fn (TrainingNeed $need) => $need->employee->id === $employee->id)->values();
    }

    /**
     * @return array{0: string, 1: ?CarbonImmutable}
     */
    private function competencyReason(SimEmployee $employee, string $competency, CarbonImmutable $today, int $reminderDays): array
    {
        $latest = $employee->documents
            ->filter(fn (SimEmployeeDocument $d) => $d->type === EmployeeDocumentType::Certificate
                && $d->verification_status !== VerificationStatus::Rejected
                && str_contains(mb_strtolower($d->name), mb_strtolower($competency)))
            ->sortBy([fn ($a, $b) => $b->issued_on <=> $a->issued_on, fn ($a, $b) => $b->id <=> $a->id])
            ->first();

        if ($latest === null) {
            return ["Belum punya sertifikat {$competency} (kompetensi wajib jadwal {$employee->serviceUnit?->name}).", null];
        }

        $due = $latest->expires_on !== null ? CarbonImmutable::instance($latest->expires_on) : null;

        return match (true) {
            ! $latest->isVerified() => ["Sertifikat {$competency} ({$latest->number}) belum diverifikasi.", $due],
            $due !== null && $due->lt($today) => ["Sertifikat {$competency} berakhir ".$due->translatedFormat('d M Y').'.', $due],
            default => ["Sertifikat {$competency} berakhir ".$due?->translatedFormat('d M Y').", kurang dari {$reminderDays} hari lagi.", $due],
        };
    }
}
