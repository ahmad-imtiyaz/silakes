<?php

namespace App\Livewire\Lab\Quality;

use App\Actions\Lab\Quality\SubmitLabSurveyResponse;
use App\Enums\AppRole;
use App\Lab\Quality\LabQualityDefaults;
use App\Lab\Quality\OpenLabSurveys;
use App\Livewire\Lab\Quality\Concerns\RunsLabQualityActions;
use App\Models\LabSurvey;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Survei Layanan Lab untuk mahasiswa (/mahasiswa/survei) dan dosen (/dosen/survei): daftar survei dibuka + isian anonim.
 */
#[Title('Survei Layanan Lab')]
class SurveyRespond extends Component
{
    use RunsLabQualityActions;

    #[Locked]
    public string $role = '';

    #[Url(as: 'isi')]
    public ?int $surveyId = null;

    /** @var array<string, int|string> */
    public array $answers = [];

    public function mount(): void
    {
        Gate::authorize('fill-lab-survey');
        $this->role = str_starts_with((string) request()->route()?->getName(), 'lecturer.') ? AppRole::Dosen->value : AppRole::Mahasiswa->value;
    }

    public function startFilling(int $id): void
    {
        $this->resetErrorBag();
        $this->surveyId = $id;
        $this->answers = [];
    }

    public function back(): void
    {
        $this->surveyId = null;
        $this->answers = [];
    }

    public function submit(SubmitLabSurveyResponse $submit): void
    {
        $survey = LabSurvey::query()->findOrFail($this->surveyId);
        $saved = $this->attempt(fn () => $submit->handle($survey, $this->answers, $this->actor(), AppRole::from($this->role)), 'Terima kasih! Jawaban Anda tersimpan tanpa nama.');
        if ($saved !== null) {
            $this->back();
        }
    }

    public function render(): View
    {
        $surveys = OpenLabSurveys::for($this->actor(), AppRole::from($this->role));
        $current = $this->surveyId ? $surveys->firstWhere('id', $this->surveyId) : null;
        if ($this->surveyId && ($current === null || $current->answered)) {
            $this->surveyId = null;
            $current = null;
        }

        return view('livewire.lab.quality.survey-respond', [
            'surveys' => $surveys,
            'current' => $current,
            'scale' => LabQualityDefaults::SCALE,
        ]);
    }
}
