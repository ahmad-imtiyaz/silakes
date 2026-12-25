<?php

namespace App\Livewire\Admin\Classes;

use App\Models\AcademicTerm;
use App\Models\PracticumClass;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Semua kelas praktikum (Kepala Lab, hanya lihat). Kelas dibuat dan dikelola oleh dosen pengampu.
 */
#[Title('Kelas Praktikum')]
class ClassOverview extends Component
{
    use WithPagination;

    #[Url(as: 'semester')]
    public string $term = '';

    #[Url(as: 'cari')]
    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', PracticumClass::class);

        if ($this->term === '') {
            $this->term = (string) (AcademicTerm::query()->active()->value('id') ?? 'semua');
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedTerm(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $classes = PracticumClass::query()
            ->select('practicum_classes.*')
            ->with(['course', 'academicTerm', 'lecturer:id,name'])
            ->withCount(['students', 'groups', 'sessions'])
            ->when($this->term !== 'semua', fn (Builder $q) => $q->where('practicum_classes.academic_term_id', (int) $this->term))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $term = '%'.trim($this->search).'%';
                $q->where(fn (Builder $w) => $w->where('practicum_classes.name', 'like', $term)
                    ->orWhereHas('course', fn (Builder $c) => $c->where('code', 'like', $term)->orWhere('name', 'like', $term))
                    ->orWhereHas('lecturer', fn (Builder $l) => $l->where('name', 'like', $term)));
            })
            ->join('courses', 'courses.id', '=', 'practicum_classes.course_id')
            ->orderBy('courses.code')->orderBy('practicum_classes.name')
            ->paginate(20);

        return view('livewire.admin.classes.class-overview', [
            'classes' => $classes,
            'terms' => AcademicTerm::query()->orderByDesc('starts_on')->get(),
        ]);
    }
}
