<?php

namespace App\Livewire\Lab\Quality;

use App\Actions\Lab\Quality\SaveLabSurvey;
use App\Livewire\Lab\Quality\Concerns\RunsLabQualityActions;
use App\Models\AcademicTerm;
use App\Models\LabSurvey;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Survei Kepuasan Layanan Lab (Bab 9.1 indikator 6): daftar survei per semester + susun survei baru (anonim, skala 1–5).
 */
#[Title('Survei Kepuasan')]
class SurveyIndex extends Component
{
    use RunsLabQualityActions;

    public string $sTitle = '';

    public string $sTermId = '';

    public string $sAudience = 'both';

    public string $sOpensOn = '';

    public string $sClosesOn = '';

    public string $sQuestions = '';

    public function mount(): void
    {
        Gate::authorize('manage-lab-quality');
    }

    public function openForm(): void
    {
        $this->resetErrorBag();
        $term = AcademicTerm::query()->active()->first();
        $this->sTitle = 'Survei Kepuasan Layanan Laboratorium'.($term ? ' '.$term->name : '');
        $this->sTermId = (string) $term?->id;
        $this->sAudience = 'both';
        $this->sOpensOn = today()->toDateString();
        $this->sClosesOn = today()->addDays(14)->toDateString();
        $this->sQuestions = SaveLabSurvey::defaultQuestionText();
        Flux::modal('lab-survey-form')->show();
    }

    public function saveSurvey(SaveLabSurvey $save): void
    {
        $survey = $this->attempt(fn () => $save->handle(null, [
            'title' => $this->sTitle, 'academic_term_id' => $this->sTermId === '' ? null : (int) $this->sTermId, 'audience' => $this->sAudience,
            'opens_on' => $this->sOpensOn ?: null, 'closes_on' => $this->sClosesOn ?: null, 'questions' => $this->sQuestions,
        ], $this->actor()), null, 's');
        if ($survey !== null) {
            $this->redirectRoute('admin.quality.survey', $survey, navigate: true);
        }
    }

    public function render(): View
    {
        return view('livewire.lab.quality.survey-index', [
            'surveys' => LabSurvey::query()->with('term:id,name')->withCount('responses')->latest('id')->get(),
            'terms' => AcademicTerm::query()->orderByDesc('starts_on')->get(['id', 'name']),
        ]);
    }
}
