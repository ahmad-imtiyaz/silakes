<?php

namespace App\Livewire\Student;

use App\Actions\Grading\SaveReflection;
use App\Actions\Grading\SubmitWork;
use App\Actions\Grading\ToggleStep;
use App\Actions\Practicum\CheckInAttendance;
use App\Enums\SessionStatus;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Grading\AutoFeedback;
use App\Models\Attendance;
use App\Models\PracticumSession;
use App\Models\RubricCriterion;
use App\Models\ScenarioStep;
use App\Models\SimWorkspace;
use App\Models\StepProgress;
use App\Models\Submission;
use Closure;
use Flux\Flux;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * @property-read ?SimWorkspace $workspace
 * @property-read ?Attendance $attendance
 * @property-read ?Submission $submission
 * @property-read \Illuminate\Support\Collection<int, StepProgress> $progress
 * @property-read Collection<int, RubricCriterion> $criteria
 * @property-read ?array{taken_at: Carbon, rows: list<array<string, string>>, tally: array<string, int>} $autoFeedback
 */
class PracticumShow extends Component
{
    public PracticumSession $session;

    public string $code = '';

    public string $reflection = '';

    public function mount(PracticumSession $session): void
    {
        Gate::authorize('view', $session);

        $this->session = $session->load(['scenario.steps', 'scenario.course', 'scenario.attachments', 'practicumClass.lecturer', 'room']);
        $this->reflection = (string) $this->submission?->reflection;
    }

    #[Computed]
    public function workspace(): ?SimWorkspace
    {
        return $this->session->workspaces()
            ->whereHas('memberUsers', fn ($q) => $q->whereKey(auth()->id()))
            ->with(['owner', 'memberUsers', 'roleAssignments', 'submission'])
            ->get()
            ->first(fn (SimWorkspace $workspace) => $workspace->hasMember(auth()->user()));
    }

    #[Computed]
    public function attendance(): ?Attendance
    {
        return $this->session->attendances()->where('user_id', auth()->id())->first();
    }

    #[Computed]
    public function submission(): ?Submission
    {
        return $this->workspace?->submission?->load('memberAdjustments');
    }

    /** @return \Illuminate\Support\Collection<int, StepProgress> */
    #[Computed]
    public function progress(): \Illuminate\Support\Collection
    {
        return $this->workspace?->stepProgress()->with('doneBy:id,name')->get()->keyBy('scenario_step_id') ?? collect();
    }

    /**
     * Umpan balik otomatis (rancangan 17 bagian B): tampil setelah sesi ditutup, bila dosen tidak mematikannya.
     *
     * @return ?array{taken_at: Carbon, rows: list<array<string, string>>, tally: array<string, int>}
     */
    #[Computed]
    public function autoFeedback(): ?array
    {
        $submission = $this->submission;

        if ($submission === null) {
            return null;
        }

        $submission->setRelation('workspace', $this->workspace->setRelation('session', $this->session));

        return app(AutoFeedback::class)->for($submission);
    }

    /**
     * Rubrik diumumkan sebelum praktik (Panduan Bab 6.4).
     *
     * @return Collection<int, RubricCriterion>
     */
    #[Computed]
    public function criteria(): Collection
    {
        return $this->session->scenario->rubric?->criteria()->with('levels')->orderBy('position')->get() ?? new Collection;
    }

    public function checkIn(CheckInAttendance $checkIn): void
    {
        $this->validate(['code' => ['required', 'string', 'max:12']], attributes: ['code' => 'kode presensi']);

        try {
            $checkIn->handle($this->session->refresh(), auth()->user(), $this->code);
        } catch (BusinessRuleException $e) {
            $this->addError('code', $e->getMessage());

            return;
        }

        $this->reset('code');
        unset($this->attendance);
        Flux::toast('Presensi tercatat. Selamat praktik!', variant: 'success');
    }

    public function toggleStep(int $stepId, ToggleStep $toggle): void
    {
        $workspace = $this->workspace;
        $step = ScenarioStep::query()->where('scenario_id', $this->session->scenario_id)->find($stepId);

        if ($workspace === null || $step === null) {
            return;
        }

        $this->attempt(fn () => $toggle->handle($workspace, $step, auth()->user(), ! $this->progress->has($step->id)));
        unset($this->progress);
    }

    public function saveReflection(SaveReflection $save): void
    {
        $this->validate(['reflection' => ['nullable', 'string', 'max:'.SaveReflection::MAX_LENGTH]], attributes: ['reflection' => 'refleksi']);

        if ($this->submission !== null && $this->attempt(fn () => $save->handle($this->submission, $this->reflection, auth()->user()))) {
            Flux::toast('Draf refleksi tersimpan.', variant: 'success');
        }
    }

    public function confirmSubmit(): void
    {
        $this->validate(
            ['reflection' => ['required', 'string', 'min:'.SubmitWork::MIN_REFLECTION, 'max:'.SaveReflection::MAX_LENGTH]],
            attributes: ['reflection' => 'refleksi'],
        );

        Flux::modal('submit-work')->show();
    }

    public function submit(SubmitWork $submit): void
    {
        $submission = $this->submission;
        Flux::modal('submit-work')->close();

        if ($submission !== null && $this->attempt(fn () => $submit->handle($submission, $this->reflection, auth()->user()))) {
            unset($this->workspace, $this->submission);
            Flux::toast('Hasil kerja terkumpul. Ruang simulasi sekarang mode baca sampai dinilai dosen.', variant: 'success');
        }
    }

    /** Menjalankan action dan menampilkan pesan bila ditolak. */
    private function attempt(Closure $action): bool
    {
        try {
            $action();

            return true;
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');
        } catch (AuthorizationException) {
            Flux::toast('Hasil kerja sudah dikumpulkan atau sesi belum berjalan, jadi tidak bisa diubah.', variant: 'danger');
        }

        unset($this->workspace, $this->submission, $this->progress);

        return false;
    }

    public function render(): View
    {
        $this->session->refresh();
        $workspace = $this->workspace;
        $user = auth()->user();
        $status = $this->submission?->status;

        return view('livewire.student.practicum-show', [
            'canEnter' => $workspace !== null && Gate::allows('work', $workspace),
            'canView' => $workspace !== null
                && in_array($this->session->status, [SessionStatus::Running, SessionStatus::Closed, SessionStatus::Evaluated], true)
                && Gate::allows('view', $workspace),
            'canWork' => $this->submission !== null && Gate::allows('work', $this->submission),
            'myScore' => $this->submission?->scoreFor($user),
            'locked' => in_array($status, [SubmissionStatus::Submitted, SubmissionStatus::Graded], true),
            // Sudah dikumpulkan tetapi sesi belum ditutup: beri tahu kapan umpan balik otomatis muncul.
            'feedbackLater' => in_array($status, [SubmissionStatus::Submitted, SubmissionStatus::Graded], true)
                && $this->session->scenario->show_auto_feedback
                && ! in_array($this->session->status, [SessionStatus::Closed, SessionStatus::Evaluated], true),
        ])->title($this->session->scenario->title);
    }
}
