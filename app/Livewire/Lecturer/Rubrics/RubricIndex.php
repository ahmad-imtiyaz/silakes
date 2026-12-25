<?php

namespace App\Livewire\Lecturer\Rubrics;

use App\Actions\Rubrics\DeleteRubricTemplate;
use App\Actions\Rubrics\DuplicateRubricTemplate;
use App\Exceptions\BusinessRuleException;
use App\Models\Rubric;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Templat rubrik: milik sendiri dan dari dosen lain. Templat dipakai di langkah Rubrik wizard skenario.
 */
#[Title('Templat Rubrik')]
class RubricIndex extends Component
{
    public const TABS = ['saya' => 'Templat saya', 'lain' => 'Dari dosen lain'];

    #[Url(as: 'tab')]
    public string $tab = 'saya';

    #[Url(as: 'cari')]
    public string $search = '';

    #[Locked]
    public ?int $previewId = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', Rubric::class);

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'saya';
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'saya';
    }

    public function preview(int $id): void
    {
        $this->previewId = Rubric::query()->where('is_template', true)->findOrFail($id)->id;
        Flux::modal('rubric-preview')->show();
    }

    public function duplicate(int $id, DuplicateRubricTemplate $duplicate): void
    {
        $copy = $duplicate->handle(Rubric::query()->where('is_template', true)->findOrFail($id), $this->actor());

        Flux::toast('Salinan templat dibuat. Sesuaikan isinya.', variant: 'success');
        $this->redirectRoute('lecturer.rubrics.edit', ['rubric' => $copy->id], navigate: true);
    }

    public function delete(int $id, DeleteRubricTemplate $delete): void
    {
        $template = Rubric::query()->where('is_template', true)->findOrFail($id);

        try {
            $delete->handle($template, $this->actor());
            Flux::toast("Templat \"{$template->name}\" dihapus.");
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');
        }
    }

    public function render(): View
    {
        $user = $this->actor();
        $base = fn () => Rubric::query()->where('is_template', true);

        $templates = $base()
            ->with(['owner:id,name', 'criteria' => fn ($q) => $q->orderBy('position')])
            ->when($this->tab === 'saya', fn (Builder $q) => $q->where('owner_id', $user->id))
            ->when($this->tab === 'lain', fn (Builder $q) => $q->where('owner_id', '!=', $user->id))
            ->when(trim($this->search) !== '', fn (Builder $q) => $q->where('name', 'like', '%'.trim($this->search).'%'))
            ->orderBy('name')
            ->get();

        return view('livewire.lecturer.rubrics.rubric-index', [
            'templates' => $templates,
            'counts' => [
                'saya' => $base()->where('owner_id', $user->id)->count(),
                'lain' => $base()->where('owner_id', '!=', $user->id)->count(),
            ],
            'previewing' => $this->previewId ? Rubric::query()->with(['owner:id,name', 'criteria.levels'])->find($this->previewId) : null,
        ]);
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
