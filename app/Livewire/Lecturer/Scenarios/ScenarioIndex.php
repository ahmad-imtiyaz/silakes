<?php

namespace App\Livewire\Lecturer\Scenarios;

use App\Actions\Scenarios\DeleteScenario;
use App\Actions\Scenarios\DuplicateScenario;
use App\Enums\ScenarioStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Scenario;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Daftar skenario: milik sendiri, atau skenario terbit dosen lain untuk disalin.
 */
class ScenarioIndex extends Component
{
    use WithPagination;

    public const TABS = ['saya' => 'Skenario saya', 'lain' => 'Dari dosen lain'];

    #[Url(as: 'tab')]
    public string $tab = 'saya';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $deletingId = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', Scenario::class);

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'saya';
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function setTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'saya';
        $this->resetPage();
    }

    public function duplicate(int $id, DuplicateScenario $duplicate): void
    {
        $scenario = Scenario::query()->findOrFail($id);
        $copy = $duplicate->handle($scenario, $this->actor());

        Flux::toast('Salinan dibuat sebagai draf milik Anda.', variant: 'success');
        $this->redirectRoute('lecturer.scenarios.edit', ['scenario' => $copy->id], navigate: true);
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = Scenario::query()->where('owner_id', $this->actor()->id)->findOrFail($id)->id;
        Flux::modal('delete-scenario')->show();
    }

    public function delete(DeleteScenario $delete): void
    {
        $scenario = Scenario::query()->findOrFail($this->deletingId);

        try {
            $delete->handle($scenario, $this->actor());
            Flux::toast("Skenario \"{$scenario->title}\" dihapus.");
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');
        }

        Flux::modal('delete-scenario')->close();
        $this->deletingId = null;
    }

    public function render(): View
    {
        $user = $this->actor();

        $scenarios = Scenario::query()
            ->with(['course', 'owner:id,name', 'units', 'cpmks', 'steps', 'roleTemplates', 'rubric.criteria.levels'])
            ->withCount('sessions')
            ->when($this->tab === 'saya', fn (Builder $q) => $q->where('owner_id', $user->id))
            ->when($this->tab === 'lain', fn (Builder $q) => $q->where('owner_id', '!=', $user->id)->where('status', ScenarioStatus::Published->value))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn (Builder $w) => $w->where('title', 'like', $term)
                    ->orWhereHas('course', fn (Builder $c) => $c->where('code', 'like', $term)->orWhere('name', 'like', $term)));
            })
            ->latest('updated_at')
            ->paginate(12);

        return view('livewire.lecturer.scenarios.scenario-index', [
            'scenarios' => $scenarios,
            'counts' => [
                'saya' => Scenario::query()->where('owner_id', $user->id)->count(),
                'lain' => Scenario::query()->where('owner_id', '!=', $user->id)->where('status', ScenarioStatus::Published->value)->count(),
            ],
            'deleting' => $this->deletingId ? Scenario::query()->find($this->deletingId) : null,
        ])->title('Skenario');
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
