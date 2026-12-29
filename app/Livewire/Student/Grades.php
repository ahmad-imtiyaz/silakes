<?php

namespace App\Livewire\Student;

use App\Enums\SubmissionStatus;
use App\Grading\AutoFeedback;
use App\Models\SimWorkspace;
use App\Support\PracticumSessions;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Nilai dan umpan balik mahasiswa: satu kartu per praktikum, dengan rincian skor per kriteria
 * dan umpan balik otomatis setelah sesi ditutup (rancangan 17 bagian B).
 *
 * @property-read Collection<int, SimWorkspace> $workspaces
 */
#[Title('Nilai')]
class Grades extends Component
{
    /** @return Collection<int, SimWorkspace> */
    #[Computed]
    public function workspaces(): Collection
    {
        return PracticumSessions::workspacesOf(auth()->user())
            ->whereHas('submission')
            ->with([
                'owner',
                'memberUsers',
                'submission.scores',
                'submission.memberAdjustments',
                'submission.gradedBy:id,name',
                'session.scenario.course',
                'session.scenario.dataset',
                'session.scenario.rubric.criteria' => fn ($q) => $q->orderBy('position')->with('levels'),
                'session.practicumClass',
            ])
            ->get()
            ->sortByDesc(fn (SimWorkspace $w) => $w->session->starts_at)
            ->values();
    }

    public function render(): View
    {
        $user = auth()->user();
        $graded = $this->workspaces->filter(fn (SimWorkspace $w) => $w->submission?->status === SubmissionStatus::Graded);
        $scores = $graded->map(fn (SimWorkspace $w) => $w->submission?->scoreFor($user))->filter(fn ($v) => $v !== null);

        $feedback = app(AutoFeedback::class);

        return view('livewire.student.grades', [
            'autoFeedback' => $this->workspaces->mapWithKeys(fn (SimWorkspace $w) => [
                $w->submission->id => $feedback->for($w->submission->setRelation('workspace', $w)),
            ])->all(),
            'stats' => [
                'total' => $this->workspaces->count(),
                'graded' => $graded->count(),
                'average' => $scores->isEmpty() ? null : round((float) $scores->avg(), 2),
            ],
        ]);
    }
}
