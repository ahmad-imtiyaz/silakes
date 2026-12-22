<?php

namespace App\Livewire\Lecturer\Grading;

use App\Enums\SubmissionStatus;
use App\Models\PracticumGroup;
use App\Models\PracticumSession;
use App\Models\Submission;
use App\Support\PracticumSessions;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar hasil kerja dari semua sesi milik dosen: yang perlu dinilai tampil paling atas.
 *
 * @property-read Collection<int, PracticumSession> $sessions
 */
#[Title('Penilaian')]
class GradingIndex extends Component
{
    use WithPagination;

    /** @var array<string, string> */
    public const TABS = [
        'perlu' => 'Perlu dinilai',
        'dinilai' => 'Sudah dinilai',
        'dikerjakan' => 'Masih dikerjakan',
        'semua' => 'Semua',
    ];

    #[Url(as: 'status')]
    public string $tab = 'perlu';

    #[Url(as: 'sesi')]
    public string $sessionId = '';

    public function updated(string $property): void
    {
        if (in_array($property, ['tab', 'sessionId'], true)) {
            $this->resetPage();
        }
    }

    /** @return Collection<int, PracticumSession> */
    #[Computed]
    public function sessions(): Collection
    {
        return PracticumSessions::forLecturer(auth()->user())->has('workspaces')->orderByDesc('starts_at')->get();
    }

    /** @return Builder<Submission> */
    private function query(): Builder
    {
        $sessionIds = $this->sessions->modelKeys();
        $selected = ctype_digit($this->sessionId) && in_array((int) $this->sessionId, $sessionIds, true) ? [(int) $this->sessionId] : $sessionIds;

        return Submission::query()->whereHas('workspace', fn (Builder $q) => $q->whereIn('practicum_session_id', $selected));
    }

    public function render(): View
    {
        $counts = [
            'perlu' => $this->query()->where('status', SubmissionStatus::Submitted->value)->count(),
            'dinilai' => $this->query()->where('status', SubmissionStatus::Graded->value)->count(),
            'dikerjakan' => $this->query()->where('status', SubmissionStatus::InProgress->value)->count(),
        ];
        $counts['semua'] = array_sum($counts);

        $status = match ($this->tab) {
            'perlu' => SubmissionStatus::Submitted,
            'dinilai' => SubmissionStatus::Graded,
            'dikerjakan' => SubmissionStatus::InProgress,
            default => null,
        };

        /** @var LengthAwarePaginator<int, Submission> $submissions */
        $submissions = $this->query()
            ->when($status, fn (Builder $q, SubmissionStatus $s) => $q->where('status', $s->value))
            ->with([
                'workspace.owner' => fn (MorphTo $owner) => $owner->morphWith([PracticumGroup::class => ['members']]),
                'workspace.session.scenario',
                'workspace.session.practicumClass.course',
            ])
            ->orderByRaw("CASE status WHEN 'submitted' THEN 0 WHEN 'in_progress' THEN 1 ELSE 2 END")
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->paginate(15);

        $average = $this->query()->where('status', SubmissionStatus::Graded->value)->avg('final_score');

        return view('livewire.lecturer.grading.grading-index', [
            'submissions' => $submissions,
            'counts' => $counts,
            'average' => $average === null ? null : round((float) $average, 2),
        ]);
    }
}
