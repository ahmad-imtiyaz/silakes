<?php

namespace App\Livewire\Lecturer\Grading;

use App\Actions\Grading\GradeSubmission;
use App\Actions\Grading\ReopenSubmission;
use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Grading\AnswerKey;
use App\Grading\AutoFeedback;
use App\Grading\GradeRecap;
use App\Grading\RubricCalculator;
use App\Grading\WorkSummary;
use App\Models\RubricCriterion;
use App\Models\SessionObservation;
use App\Models\SimWorkspace;
use App\Models\Submission;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

/**
 * Lembar penilaian satu hasil kerja: bukti kerja di kiri, rubrik + nilai otomatis di kanan
 * (mockup deck hal. 14).
 *
 * @property-read SimWorkspace $workspace
 * @property-read Collection<int, RubricCriterion> $criteria
 * @property-read WorkSummary $summary
 * @property-read AnswerKey $answerKey
 * @property-read \Illuminate\Support\Collection<int, Activity> $activities
 * @property-read Collection<int, SessionObservation> $observations
 * @property-read array{prev: ?int, next: ?int, position: int, total: int} $neighbors
 * @property-read ?float $liveScore
 */
class GradingShow extends Component
{
    public Submission $submission;

    /** @var array<int|string, int|string|null> id kriteria => skor */
    public array $scores = [];

    public string $feedback = '';

    public bool $adjust = false;

    /** @var array<int|string, array{score: string, reason: string}> id anggota => penyesuaian */
    public array $adjustments = [];

    public string $reopenReason = '';

    /** Tampilkan juga pemeriksaan paket di luar unit & peran skenario (rancangan 17 bagian A). */
    public bool $showAllChecks = false;

    public function mount(Submission $submission): void
    {
        Gate::authorize('grade', $submission);

        $this->submission = $submission->load(['scores', 'memberAdjustments', 'gradedBy:id,name']);
        $this->fillForm();
    }

    private function fillForm(): void
    {
        $graded = $this->submission->status === SubmissionStatus::Graded;
        $this->scores = $this->submission->scores->pluck('score', 'rubric_criterion_id')->all();
        $this->feedback = $graded ? (string) $this->submission->feedback : '';
        $this->adjustments = [];

        foreach ($this->workspace->members() as $member) {
            $adjustment = $this->submission->adjustmentFor($member);
            $this->adjustments[$member->id] = [
                'score' => $adjustment !== null ? GradeRecap::number((float) $adjustment->adjusted_score) : '',
                'reason' => (string) $adjustment?->reason,
            ];
        }

        $this->adjust = $this->submission->memberAdjustments->isNotEmpty();
    }

    #[Computed]
    public function workspace(): SimWorkspace
    {
        return $this->submission->workspace->load(['owner', 'memberUsers', 'session.scenario.rubric', 'session.scenario.dataset', 'session.practicumClass.course', 'roleAssignments']);
    }

    /** @return Collection<int, RubricCriterion> */
    #[Computed]
    public function criteria(): Collection
    {
        return $this->workspace->session->scenario->rubric?->criteria()->with('levels')->orderBy('position')->get() ?? new Collection;
    }

    #[Computed]
    public function summary(): WorkSummary
    {
        return new WorkSummary($this->workspace);
    }

    /** Kunci jawaban paket data disandingkan dengan data kelompok, disaring per unit & peran skenario. */
    #[Computed]
    public function answerKey(): AnswerKey
    {
        return new AnswerKey($this->workspace);
    }

    /** @return \Illuminate\Support\Collection<int, Activity> */
    #[Computed]
    public function activities(): \Illuminate\Support\Collection
    {
        return $this->summary->currentAttempt()->with('causer')->latest('id')->limit(12)->get();
    }

    /**
     * Catatan observasi dosen saat sesi untuk kelompok ini dan untuk seluruh kelas (Pantau Sesi).
     *
     * @return Collection<int, SessionObservation>
     */
    #[Computed]
    public function observations(): Collection
    {
        return SessionObservation::query()
            ->where('practicum_session_id', $this->workspace->practicum_session_id)
            ->where(fn ($q) => $q->where('sim_workspace_id', $this->workspace->id)->orWhereNull('sim_workspace_id'))
            ->orderBy('created_at')->orderBy('id')->get();
    }

    /** @return array{prev: ?int, next: ?int, position: int, total: int} */
    #[Computed]
    public function neighbors(): array
    {
        $ids = Submission::query()
            ->whereHas('workspace', fn ($q) => $q->where('practicum_session_id', $this->workspace->practicum_session_id))
            ->orderBy('sim_workspace_id')
            ->pluck('id')
            ->all();
        $index = (int) array_search($this->submission->id, $ids, true);

        return [
            'prev' => $ids[$index - 1] ?? null,
            'next' => $ids[$index + 1] ?? null,
            'position' => $index + 1,
            'total' => count($ids),
        ];
    }

    /** Nilai akhir dihitung langsung saat dosen memilih skor. */
    #[Computed]
    public function liveScore(): ?float
    {
        if ($this->criteria->isEmpty()) {
            return null;
        }

        $scores = [];
        foreach ($this->criteria as $criterion) {
            $value = $this->scores[$criterion->id] ?? null;

            if (! is_numeric($value)) {
                return null;
            }

            $scores[$criterion->id] = (int) $value;
        }

        return RubricCalculator::final($this->criteria, $scores);
    }

    public function toggleAllChecks(): void
    {
        $this->showAllChecks = ! $this->showAllChecks;
    }

    public function save(GradeSubmission $grade): void
    {
        $this->resetErrorBag();

        try {
            $this->submission = $grade->handle(
                $this->submission,
                $this->scores,
                $this->feedback,
                $this->adjust ? $this->adjustments : [],
                auth()->user(),
            )->load(['scores', 'memberAdjustments', 'gradedBy:id,name']);
        } catch (BusinessRuleException $e) {
            $this->addError('grade', $e->getMessage());

            return;
        }

        $this->fillForm();
        unset($this->neighbors);
        Flux::toast('Nilai '.GradeRecap::number((float) $this->submission->final_score).' tersimpan dan sudah bisa dilihat mahasiswa.', variant: 'success');
    }

    public function reopen(ReopenSubmission $reopen): void
    {
        $this->validate(['reopenReason' => ['required', 'string', 'min:5', 'max:1000']], attributes: ['reopenReason' => 'catatan perbaikan']);

        try {
            $this->submission = $reopen->handle($this->submission, $this->reopenReason, auth()->user());
        } catch (BusinessRuleException $e) {
            $this->addError('reopenReason', $e->getMessage());

            return;
        }

        $this->reset('reopenReason');
        Flux::modal('reopen')->close();
        Flux::toast('Hasil kerja dikembalikan. Kelompok bisa memperbaiki lalu mengumpulkan lagi.', variant: 'success');
    }

    public function render(): View
    {
        $session = $this->workspace->session;

        return view('livewire.lecturer.grading.grading-show', [
            'session' => $session,
            'canGrade' => in_array($this->submission->status, [SubmissionStatus::Submitted, SubmissionStatus::Graded], true) && $this->criteria->isNotEmpty(),
            'canReopen' => $this->submission->status === SubmissionStatus::Submitted && $session->status === SessionStatus::Running,
            'isGroup' => $this->workspace->owner_type === 'group',
            // Umpan balik otomatis ke mahasiswa: dimatikan di skenario, belum tampil (sesi berjalan), atau sudah tampil.
            'feedbackState' => match (true) {
                ! $session->scenario->show_auto_feedback => 'off',
                app(AutoFeedback::class)->released($this->submission->setRelation('workspace', $this->workspace)) => 'shown',
                default => 'later',
            },
        ])->title('Penilaian · '.GradeRecap::groupName($this->workspace));
    }
}
