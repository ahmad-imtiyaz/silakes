<?php

namespace App\Livewire\Lecturer\Classes;

use App\Actions\Classes\SavePracticumClass;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\PracticumClass;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Kelas praktikum yang diampu dosen: daftar per semester dan tombol membuat kelas baru.
 *
 * @property-read Collection<int, Course> $courses
 * @property-read Collection<int, AcademicTerm> $terms
 */
#[Title('Kelas Praktikum')]
class ClassIndex extends Component
{
    #[Url(as: 'semester')]
    public string $term = '';

    public string $courseId = '';

    public string $termId = '';

    public string $name = '';

    public function mount(): void
    {
        Gate::authorize('create', PracticumClass::class);

        if ($this->term === '') {
            $this->term = (string) (AcademicTerm::query()->active()->value('id') ?? 'semua');
        }
    }

    public function openCreate(): void
    {
        $this->reset('courseId', 'name');
        $this->termId = (string) (AcademicTerm::query()->active()->value('id') ?? '');
        $this->resetValidation();
        Flux::modal('class-form')->show();
    }

    public function save(SavePracticumClass $save): void
    {
        $this->resetErrorBag();

        try {
            $class = $save->handle(['courseId' => $this->courseId, 'termId' => $this->termId, 'name' => $this->name], null, $this->actor());
        } catch (BusinessRuleException $e) {
            $this->addError('name', $e->getMessage());

            return;
        }

        Flux::modal('class-form')->close();
        Flux::toast("Kelas {$class->course->code} {$class->name} dibuat. Sekarang tambahkan mahasiswanya.", variant: 'success');
        $this->redirectRoute('lecturer.classes.show', ['practicumClass' => $class->id], navigate: true);
    }

    /**
     * @return Collection<int, Course>
     */
    #[Computed]
    public function courses(): Collection
    {
        return Course::query()->orderBy('code')->get();
    }

    /**
     * @return Collection<int, AcademicTerm>
     */
    #[Computed]
    public function terms(): Collection
    {
        return AcademicTerm::query()->orderByDesc('starts_on')->get();
    }

    public function render(): View
    {
        $user = $this->actor();

        $classes = PracticumClass::query()
            ->where('lecturer_id', $user->id)
            ->when($this->term !== 'semua', fn ($q) => $q->where('academic_term_id', (int) $this->term))
            ->with(['course.units', 'academicTerm'])
            ->withCount([
                'students', 'groups', 'sessions',
                'sessions as finished_sessions_count' => fn ($q) => $q->whereIn('status', [SessionStatus::Closed->value, SessionStatus::Evaluated->value]),
            ])
            ->orderBy('name')
            ->get()
            ->sortBy(fn (PracticumClass $class) => $class->course->code.' '.$class->name)
            ->values();

        $termCounts = PracticumClass::query()->where('lecturer_id', $user->id)
            ->selectRaw('academic_term_id, count(*) as total')->groupBy('academic_term_id')->pluck('total', 'academic_term_id');

        return view('livewire.lecturer.classes.class-index', [
            'classes' => $classes,
            'termCounts' => $termCounts,
        ]);
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
