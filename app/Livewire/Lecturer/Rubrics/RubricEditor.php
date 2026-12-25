<?php

namespace App\Livewire\Lecturer\Rubrics;

use App\Actions\Rubrics\SaveRubricTemplate;
use App\Grading\RubricCopier;
use App\Grading\RubricValidator;
use App\Models\Rubric;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Menyusun templat rubrik: nama, kriteria + bobot (total 100%), dan deskriptor skor 1–4.
 */
class RubricEditor extends Component
{
    #[Locked]
    public ?int $rubricId = null;

    public string $name = '';

    /** @var array<int, array{name: string, weight: int|string, levels: array<int|string, string>}> */
    public array $criteria = [];

    public function mount(?Rubric $rubric = null): void
    {
        if ($rubric?->exists) {
            Gate::authorize('update', $rubric);
            $this->rubricId = $rubric->id;
            $this->name = $rubric->name;
            $this->criteria = RubricCopier::toForm($rubric);
        } else {
            Gate::authorize('create', Rubric::class);
            $this->criteria = [RubricCopier::blankCriterion()];
        }
    }

    public function addCriterion(): void
    {
        if (count($this->criteria) < RubricValidator::MAX_CRITERIA) {
            $this->criteria[] = RubricCopier::blankCriterion();
        }
    }

    public function removeCriterion(int $index): void
    {
        unset($this->criteria[$index]);
        $this->criteria = array_values($this->criteria);
    }

    public function save(SaveRubricTemplate $save): void
    {
        $this->resetErrorBag();
        $template = $this->rubricId ? Rubric::query()->findOrFail($this->rubricId) : null;

        $saved = $save->handle($this->name, $this->criteria, $template, $this->actor());

        Flux::toast($template ? 'Templat rubrik diperbarui.' : "Templat \"{$saved->name}\" dibuat. Templat ini bisa dipilih di langkah Rubrik wizard skenario.", variant: 'success');
        $this->redirectRoute('lecturer.rubrics.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.lecturer.rubrics.rubric-editor', [
            'weightTotal' => RubricValidator::totalWeight($this->criteria),
        ])->title($this->rubricId ? 'Ubah Templat Rubrik' : 'Templat Rubrik Baru');
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
