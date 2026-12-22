<?php

namespace App\Livewire\Lecturer\Scenarios;

use App\Actions\Scenarios\DuplicateScenario;
use App\Models\Scenario;
use App\Models\User;
use App\Scenarios\ScenarioReadiness;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

/**
 * Pratinjau skenario: isi lengkap dalam satu halaman, juga untuk skenario terbit milik dosen lain.
 */
class ScenarioShow extends Component
{
    public Scenario $scenario;

    public function mount(Scenario $scenario): void
    {
        Gate::authorize('view', $scenario);

        $this->scenario = $scenario;
    }

    public function duplicate(DuplicateScenario $duplicate): void
    {
        $copy = $duplicate->handle($this->scenario, $this->actor());

        Flux::toast('Salinan dibuat sebagai draf milik Anda.', variant: 'success');
        $this->redirectRoute('lecturer.scenarios.edit', ['scenario' => $copy->id], navigate: true);
    }

    public function render(): View
    {
        $scenario = $this->scenario->load([
            'course', 'owner:id,name', 'dataset', 'attachments', 'units', 'cpmks',
            'steps', 'roleTemplates', 'rubric.criteria.levels',
            'sessions' => fn ($q) => $q->with(['practicumClass.course', 'room'])->orderBy('starts_at'),
        ])->loadCount('sessions');

        $user = $this->actor();

        return view('livewire.lecturer.scenarios.scenario-show', [
            'readiness' => ScenarioReadiness::for($scenario, fresh: false),
            'mine' => $scenario->owner_id === $user->id,
            'canDuplicate' => $user->can('duplicate', $scenario),
            'locked' => $scenario->isLocked(),
        ])->title($scenario->title);
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
