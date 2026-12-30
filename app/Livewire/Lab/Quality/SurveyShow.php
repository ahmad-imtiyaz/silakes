<?php

namespace App\Livewire\Lab\Quality;

use App\Actions\Lab\Quality\SaveLabSurvey;
use App\Actions\Lab\Quality\SetLabSurveyStatus;
use App\Enums\LabActionSource;
use App\Enums\LabSurveyStatus;
use App\Lab\Quality\LabSurveyResults;
use App\Livewire\Lab\Quality\Concerns\CreatesLabActionPlans;
use App\Livewire\Lab\Quality\Concerns\RunsLabQualityActions;
use App\Models\AcademicTerm;
use App\Models\LabActionPlan;
use App\Models\LabSurvey;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Detail survei: ubah draf, buka/tutup/hapus, rekap anonim (rata-rata, sebaran, saran), RTL untuk pertanyaan bernilai rendah.
 */
class SurveyShow extends Component
{
    use CreatesLabActionPlans;
    use RunsLabQualityActions;

    public LabSurvey $survey;

    public string $sTitle = '';

    public string $sTermId = '';

    public string $sAudience = 'both';

    public string $sOpensOn = '';

    public string $sClosesOn = '';

    public string $sQuestions = '';

    public function mount(LabSurvey $survey): void
    {
        Gate::authorize('manage-lab-quality');
        $this->survey = $survey;
    }

    public function openForm(): void
    {
        abort_unless($this->survey->status === LabSurveyStatus::Draft, 403);
        $this->resetErrorBag();
        $this->sTitle = $this->survey->title;
        $this->sTermId = (string) $this->survey->academic_term_id;
        $this->sAudience = $this->survey->audience->value;
        $this->sOpensOn = (string) $this->survey->opens_on?->toDateString();
        $this->sClosesOn = (string) $this->survey->closes_on?->toDateString();
        $this->sQuestions = collect($this->survey->scaleQuestions())->pluck('text')->implode("\n");
        Flux::modal('lab-survey-form')->show();
    }

    public function saveSurvey(SaveLabSurvey $save): void
    {
        if ($this->attempt(fn () => $save->handle($this->survey, [
            'title' => $this->sTitle, 'academic_term_id' => (int) $this->sTermId, 'audience' => $this->sAudience,
            'opens_on' => $this->sOpensOn ?: null, 'closes_on' => $this->sClosesOn ?: null, 'questions' => $this->sQuestions,
        ], $this->actor()), 'Survei disimpan.', 's') !== null) {
            Flux::modal('lab-survey-form')->close();
        }
    }

    public function openSurvey(SetLabSurveyStatus $set): void
    {
        $this->attempt(fn () => $set->open($this->survey, $this->actor()), 'Survei dibuka. Responden melihatnya di beranda.');
    }

    public function closeSurvey(SetLabSurveyStatus $set): void
    {
        $this->attempt(fn () => $set->close($this->survey, $this->actor()), 'Survei ditutup dan masuk hitungan indikator 6.');
    }

    public function deleteSurvey(SetLabSurveyStatus $set): void
    {
        if ($this->attempt(fn () => $set->delete($this->survey, $this->actor()) ?? true, 'Survei draf dihapus.') !== null) {
            $this->redirectRoute('admin.quality.surveys', navigate: true);
        }
    }

    public function actionForQuestion(int $index): void
    {
        $question = $this->survey->scaleQuestions()[$index] ?? abort(404);
        $average = collect(LabSurveyResults::for($this->survey)['questions'])->firstWhere('key', $question['key'])['average'] ?? null;
        $this->startActionPlan(LabActionSource::Survey->value, $this->survey->id,
            "Kepuasan rendah: \"{$question['text']}\" rata-rata ".($average === null ? '–' : angka($average, 2)).' dari 5 ('.$this->survey->title.')');
    }

    public function render(): View
    {
        $this->survey->refresh()->load('term:id,name');

        return view('livewire.lab.quality.survey-show', [
            'results' => LabSurveyResults::for($this->survey),
            'terms' => AcademicTerm::query()->orderByDesc('starts_on')->get(['id', 'name']),
            'actions' => LabActionPlan::query()->fromSource(LabActionSource::Survey, $this->survey->id)->get(),
            ...$this->actionFormData(),
        ])->title($this->survey->title);
    }
}
