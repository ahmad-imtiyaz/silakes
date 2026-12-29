<?php

namespace App\Livewire\Simulation\Hr;

use App\Actions\Simulation\Hr\DecidePerformanceReview;
use App\Actions\Simulation\Hr\SavePerformanceReview;
use App\Enums\EmployeeResponse;
use App\Enums\PerformanceReviewStatus;
use App\Enums\SimAbility;
use App\Livewire\Concerns\InteractsWithSimulation;
use App\Models\Simulation\SimEmployee;
use App\Models\Simulation\SimPerformanceReview;
use App\Models\SimWorkspace;
use App\Simulation\Hr\HrAccess;
use App\Simulation\Hr\HrDevelopmentSettings;
use App\Simulation\Hr\HrSettings;
use App\Simulation\Hr\PerformanceCalculator;
use App\Simulation\Hr\PerformanceReviews;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

/**
 * Satu penilaian kinerja (PKP-), rancangan 19 E: Kepala Unit mengisi periode, sasaran kerja (bawaan dari hasil
 * kerja uraian jabatan berlaku) beserta target & realisasi, dan rencana pengembangan; nilai komponen S/H/L/D
 * dihitung langsung sebagai pratinjau lalu dibekukan saat diajukan ke pegawai. Pegawai menanggapi (setuju atau
 * keberatan), Bagian SDM menetapkan atau mengembalikan ke Kepala Unit.
 */
class PerformanceShow extends Component
{
    use InteractsWithSimulation;

    #[Locked]
    public ?int $reviewId = null;

    #[Url(as: 'pegawai')]
    public string $employeeId = '';

    public string $periodStart = '';

    public string $periodEnd = '';

    /** @var list<array{description: string, output_unit: string, target: string, actual: string, from_job_description: bool}> */
    public array $goals = [];

    public string $developmentPlan = '';

    public string $response = '';

    public string $decisionNote = '';

    public function mount(SimWorkspace $workspace, ?int $review = null): void
    {
        $this->workspace = $workspace;
        $this->enterWorkspace();
        abort_unless(HrAccess::canOpenLifecycle(), 403, 'Halaman ini untuk Bagian SDM, Kepala Unit, Pimpinan, dan Pegawai (U-05A).');

        if ($review !== null) {
            $this->reviewId = SimPerformanceReview::query()->findOrFail($review)->id;
            $this->fillFromReview();

            return;
        }

        abort_unless(HrAccess::allows(SimAbility::AssessPerformance), 403, 'Penilaian kinerja disusun oleh Kepala Unit.');

        if (ctype_digit($this->employeeId)) {
            $this->fillDefaults();
        } else {
            $this->employeeId = '';
        }
    }

    private function review(): SimPerformanceReview
    {
        return SimPerformanceReview::query()->with([
            'employee.serviceUnit', 'employee.documents', 'jobDescription', 'goals',
            'preparer:id,name', 'responder:id,name', 'finalizer:id,name',
        ])->findOrFail($this->reviewId);
    }

    private function fillFromReview(): void
    {
        $review = $this->review();
        $this->employeeId = (string) $review->sim_employee_id;
        $this->periodStart = $review->period_start->toDateString();
        $this->periodEnd = $review->period_end->toDateString();
        $this->goals = $review->goals->map(fn ($goal) => [
            'description' => $goal->description,
            'output_unit' => (string) $goal->output_unit,
            'target' => self::number($goal->target),
            'actual' => $goal->actual !== null ? self::number($goal->actual) : '',
            'from_job_description' => (bool) $goal->from_job_description,
        ])->values()->all();
        $this->developmentPlan = implode("\n", $review->developmentTopics());
    }

    private static function number(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    }

    /** Periode & sasaran bawaan untuk pegawai terpilih (formulir baru). */
    private function fillDefaults(): void
    {
        $employee = SimEmployee::query()->find((int) $this->employeeId);
        if ($employee === null) {
            $this->employeeId = '';

            return;
        }

        $settings = HrDevelopmentSettings::for($this->workspace);
        $reviews = app(PerformanceReviews::class);
        [$start, $end] = $reviews->defaultPeriod($employee, $settings);
        $this->periodStart = $start->toDateString();
        $this->periodEnd = $end->toDateString();
        $this->goals = array_map(fn (array $goal) => [
            'description' => $goal['description'],
            'output_unit' => '',
            'target' => '',
            'actual' => '',
            'from_job_description' => true,
        ], $reviews->defaultGoals($employee, $settings, $end));

        if ($this->goals === []) {
            $this->addGoal();
        }
    }

    public function updatedEmployeeId(): void
    {
        if ($this->reviewId === null) {
            $this->resetValidation();
            $this->fillDefaults();
        }
    }

    public function addGoal(): void
    {
        $this->goals[] = ['description' => '', 'output_unit' => '', 'target' => '', 'actual' => '', 'from_job_description' => false];
    }

    public function removeGoal(int $index): void
    {
        unset($this->goals[$index]);
        $this->goals = array_values($this->goals);
    }

    /** @return array<string, mixed> */
    private function formData(): array
    {
        return [
            'sim_employee_id' => $this->employeeId,
            'period_start' => $this->periodStart,
            'period_end' => $this->periodEnd,
            'goals' => $this->goals,
            'development_plan' => $this->developmentPlan,
        ];
    }

    public function save(SavePerformanceReview $save): ?SimPerformanceReview
    {
        $review = $this->attempt(fn () => $save->handle($this->formData(), $this->reviewId !== null ? $this->review() : null));

        if (! $review instanceof SimPerformanceReview) {
            return null;
        }

        if ($this->reviewId === null) {
            Flux::toast("Penilaian {$review->review_number} disimpan sebagai draf.", variant: 'success');
            $this->redirectRoute('sim.hr.performance', [$this->workspace, $review->id], navigate: true);

            return $review;
        }

        Flux::toast('Draf penilaian disimpan.', variant: 'success');

        return $review;
    }

    public function submit(SavePerformanceReview $save): void
    {
        if ($this->reviewId === null) {
            return;
        }

        $saved = $this->attempt(fn () => $save->handle($this->formData(), $this->review()));
        if (! $saved instanceof SimPerformanceReview) {
            return;
        }

        $review = $this->attempt(fn () => $save->submit($saved));
        if ($review instanceof SimPerformanceReview) {
            Flux::toast("Penilaian diajukan ke pegawai: nilai {$this->formatScore($review->score)} ({$review->rating?->label()}).", variant: 'success');
        }
    }

    private function formatScore(?float $score): string
    {
        return $score !== null ? angka($score, 2) : '–';
    }

    public function openDecision(string $modal): void
    {
        if (! in_array($modal, ['respond-review', 'finalize-review', 'return-review'], true)) {
            return;
        }

        $this->resetValidation();
        $this->decisionNote = '';
        $this->response = '';
        Flux::modal($modal)->show();
    }

    public function respond(DecidePerformanceReview $decide): void
    {
        $this->validate([
            'response' => ['required', 'in:agree,object'],
            'decisionNote' => [$this->response === EmployeeResponse::Object->value ? 'required' : 'nullable', 'string', 'max:1000'],
        ], [], ['response' => 'tanggapan', 'decisionNote' => 'catatan tanggapan']);

        if ($this->attempt(fn () => $decide->respond($this->review(), $this->response, $this->decisionNote)) instanceof SimPerformanceReview) {
            Flux::modal('respond-review')->close();
            Flux::toast('Tanggapan disimpan. Bagian SDM menetapkan penilaian.', variant: 'success');
        }
    }

    public function finalize(DecidePerformanceReview $decide): void
    {
        $this->validate(['decisionNote' => ['nullable', 'string', 'max:1000']]);

        if ($this->attempt(fn () => $decide->finalize($this->review(), $this->decisionNote)) instanceof SimPerformanceReview) {
            Flux::modal('finalize-review')->close();
            Flux::toast('Penilaian kinerja ditetapkan.', variant: 'success');
        }
    }

    public function returnToUnit(DecidePerformanceReview $decide): void
    {
        $this->validate(['decisionNote' => ['required', 'string', 'min:5', 'max:1000']], attributes: ['decisionNote' => 'alasan pengembalian']);

        if ($this->attempt(fn () => $decide->returnToUnit($this->review(), $this->decisionNote)) instanceof SimPerformanceReview) {
            Flux::modal('return-review')->close();
            $this->fillFromReview();
            Flux::toast('Penilaian dikembalikan ke Kepala Unit.', variant: 'success');
        }
    }

    public function render(PerformanceCalculator $calculator, PerformanceReviews $reviews): View
    {
        $review = $this->reviewId !== null ? $this->review() : null;
        $editable = $review === null || $review->isEditable();
        $canAssess = HrAccess::allows(SimAbility::AssessPerformance);
        $canEdit = $editable && $canAssess;
        $employee = $review?->employee ?? (ctype_digit($this->employeeId) ? SimEmployee::query()->with(['serviceUnit', 'documents'])->find((int) $this->employeeId) : null);
        $hr = HrSettings::for($this->workspace);
        $settings = HrDevelopmentSettings::for($this->workspace);

        $preview = null;
        $jobDescription = $review?->jobDescription;
        if ($editable && $employee !== null) {
            try {
                $start = CarbonImmutable::createFromFormat('!Y-m-d', $this->periodStart);
                $end = CarbonImmutable::createFromFormat('!Y-m-d', $this->periodEnd);
                if ($start !== false && $end !== false && $start->lte($end) && $end->lte(now()->startOfDay())) {
                    $preview = $calculator->calculate($employee, $start, $end, $this->goals, $hr, $settings);
                    $jobDescription = $reviews->currentJobDescription($employee, $end);
                }
            } catch (Throwable) {
                $preview = null;
            }
        }

        $result = $editable
            ? $preview
            : ['components' => (array) $review->components, 'score' => $review->score, 'rating' => $review->rating];

        return $this->simView('livewire.simulation.hr.performance-show', $review ? $review->review_number : 'Susun Penilaian Kinerja', [
            'review' => $review,
            'employee' => $employee,
            'jobDescription' => $jobDescription,
            'result' => $result,
            'frozen' => ! $editable,
            'weights' => $settings->performanceWeights,
            'thresholds' => $settings->ratingThresholds,
            'maxGoals' => $settings->maxGoals,
            'employees' => $review === null && $canAssess
                ? SimEmployee::query()->with('serviceUnit')->where('is_active', true)->whereDate('started_on', '<=', now())
                    ->whereDoesntHave('performanceReviews', fn ($q) => $q->where('status', '!=', PerformanceReviewStatus::Finalized->value))
                    ->orderBy('employee_number')->get()
                : collect(),
            'canEdit' => $canEdit,
            'canRespond' => $review?->status === PerformanceReviewStatus::Submitted && HrAccess::allows(SimAbility::RespondPerformance),
            'canFinalize' => $review?->status === PerformanceReviewStatus::Responded && HrAccess::allows(SimAbility::FinalizePerformance),
            'responses' => EmployeeResponse::cases(),
            'nextStep' => match ($review?->status) {
                null => 'Pilih pegawai. Periode dan sasaran bawaan diisi otomatis dari uraian jabatan yang berlaku.',
                PerformanceReviewStatus::Draft => 'Kepala Unit melengkapi target dan realisasi sasaran, lalu mengajukan ke pegawai. Nilai komponen dibekukan saat diajukan.',
                PerformanceReviewStatus::Returned => 'Dikembalikan Bagian SDM. Kepala Unit memperbaiki lalu mengajukan ulang ke pegawai.',
                PerformanceReviewStatus::Submitted => 'Pegawai membaca penilaian lalu menanggapi: setuju atau keberatan beralasan.',
                PerformanceReviewStatus::Responded => 'Bagian SDM menetapkan penilaian (keberatan pegawai wajib dijawab) atau mengembalikannya ke Kepala Unit.',
                PerformanceReviewStatus::Finalized => 'Penilaian ditetapkan. Rencana pengembangan masuk daftar kebutuhan pelatihan (P-2).',
            },
        ]);
    }
}
