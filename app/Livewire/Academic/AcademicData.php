<?php

namespace App\Livewire\Academic;

use App\Actions\Academic\ActivateAcademicTerm;
use App\Actions\Academic\DeleteAcademicTerm;
use App\Actions\Academic\DeleteCourse;
use App\Actions\Academic\DeleteCpmk;
use App\Actions\Academic\DeleteRoom;
use App\Actions\Academic\SaveAcademicTerm;
use App\Actions\Academic\SaveCourse;
use App\Actions\Academic\SaveCpmk;
use App\Actions\Academic\SaveRoom;
use App\Actions\Academic\SaveUnit;
use App\Enums\AppRole;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\Cpmk;
use App\Models\Room;
use App\Models\Unit;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Data induk akademik & lab: unit praktik, mata kuliah + CPMK, semester, dan ruang.
 * Kepala Lab mengelola (/admin/data-induk), dosen dan laboran melihat (AGENT.md §4.1).
 *
 * @property-read Course|null $cpmkCourse
 */
class AcademicData extends Component
{
    public const TABS = ['unit' => 'Unit praktik', 'mata-kuliah' => 'Mata kuliah & CPMK', 'semester' => 'Semester', 'ruang' => 'Ruang'];

    #[Locked]
    public string $tab = 'unit';

    /** Nama route halaman ini untuk peran yang sedang dibuka (admin/lecturer/lab). */
    #[Locked]
    public string $routeName = 'admin.academic';

    #[Url(as: 'cari')]
    public string $search = '';

    // Unit
    #[Locked]
    public ?int $unitId = null;

    public string $unitName = '';

    public string $unitFocus = '';

    public string $unitDescription = '';

    public string $unitColor = '';

    // Mata kuliah
    #[Locked]
    public ?int $courseId = null;

    public string $courseCode = '';

    public string $courseName = '';

    public string $courseCredits = '2';

    /** @var list<string> */
    public array $courseUnitIds = [];

    // CPMK
    #[Locked]
    public ?int $cpmkCourseId = null;

    #[Locked]
    public ?int $cpmkId = null;

    public string $cpmkCode = '';

    public string $cpmkDescription = '';

    // Semester
    #[Locked]
    public ?int $termId = null;

    public string $termName = '';

    public string $termStartsOn = '';

    public string $termEndsOn = '';

    // Ruang
    #[Locked]
    public ?int $roomId = null;

    public string $roomName = '';

    public string $roomZone = '';

    public string $roomCapacity = '';

    public string $roomArea = '';

    public string $roomNotes = '';

    public function mount(string $tab = 'unit'): void
    {
        Gate::authorize('view-academic-data');

        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'unit';
        $current = (string) request()->route()?->getName();
        $this->routeName = in_array($current, ['admin.academic', 'lecturer.academic', 'lab.academic'], true) ? $current : match (true) {
            Gate::allows('manage-academic-data') => 'admin.academic',
            $this->actor()->hasRole(AppRole::Dosen->value) => 'lecturer.academic',
            default => 'lab.academic',
        };
    }

    // ---- Unit -------------------------------------------------------------

    public function editUnit(int $id): void
    {
        $this->authorizeManage();
        $unit = Unit::query()->findOrFail($id);
        $this->resetValidation();
        $this->unitId = $unit->id;
        $this->unitName = $unit->name;
        $this->unitFocus = (string) $unit->focus;
        $this->unitDescription = (string) $unit->description;
        $this->unitColor = (string) $unit->color;
        Flux::modal('unit-form')->show();
    }

    public function saveUnit(SaveUnit $save): void
    {
        $unit = Unit::query()->findOrFail($this->unitId);
        $input = ['name' => $this->unitName, 'focus' => $this->unitFocus, 'description' => $this->unitDescription, 'color' => $this->unitColor];

        if ($this->run(fn () => $save->handle($unit, $input, $this->actor()), ['name' => 'unitName', 'focus' => 'unitFocus', 'description' => 'unitDescription', 'color' => 'unitColor'])) {
            Flux::modal('unit-form')->close();
            Flux::toast("Unit {$unit->code} diperbarui.", variant: 'success');
        }
    }

    // ---- Mata kuliah ------------------------------------------------------

    public function openCourse(?int $id = null): void
    {
        $this->authorizeManage();
        $this->resetValidation();
        $course = $id ? Course::query()->with('units')->findOrFail($id) : null;
        $this->courseId = $course?->id;
        $this->courseCode = $course->code ?? '';
        $this->courseName = $course->name ?? '';
        $this->courseCredits = (string) ($course->credits ?? 2);
        $this->courseUnitIds = $course ? array_values($course->units->map(fn (Unit $unit) => (string) $unit->id)->all()) : [];
        Flux::modal('course-form')->show();
    }

    public function saveCourse(SaveCourse $save): void
    {
        $course = $this->courseId ? Course::query()->findOrFail($this->courseId) : null;
        $input = ['code' => $this->courseCode, 'name' => $this->courseName, 'credits' => $this->courseCredits, 'unitIds' => $this->courseUnitIds];

        if ($this->run(fn () => $save->handle($input, $course, $this->actor()), ['code' => 'courseCode', 'name' => 'courseName', 'credits' => 'courseCredits', 'unitIds' => 'courseUnitIds'])) {
            Flux::modal('course-form')->close();
            Flux::toast($course ? 'Mata kuliah diperbarui.' : 'Mata kuliah ditambahkan. Lengkapi CPMK-nya.', variant: 'success');
        }
    }

    public function deleteCourse(int $id, DeleteCourse $delete): void
    {
        $course = Course::query()->findOrFail($id);

        if ($this->run(fn () => $delete->handle($course, $this->actor()))) {
            Flux::toast("Mata kuliah {$course->code} dihapus.");
        }
    }

    // ---- CPMK -------------------------------------------------------------

    public function openCpmks(int $courseId): void
    {
        $this->cpmkCourseId = Course::query()->findOrFail($courseId)->id;
        $this->resetCpmkForm();
        Flux::modal('cpmk-list')->show();
    }

    public function editCpmk(int $id): void
    {
        $this->authorizeManage();
        $cpmk = Cpmk::query()->where('course_id', $this->cpmkCourseId)->findOrFail($id);
        $this->resetValidation();
        $this->cpmkId = $cpmk->id;
        $this->cpmkCode = $cpmk->code;
        $this->cpmkDescription = $cpmk->description;
    }

    public function saveCpmk(SaveCpmk $save): void
    {
        $course = Course::query()->findOrFail($this->cpmkCourseId);
        $cpmk = $this->cpmkId ? $course->cpmks()->findOrFail($this->cpmkId) : null;

        if ($this->run(fn () => $save->handle($course, ['code' => $this->cpmkCode, 'description' => $this->cpmkDescription], $cpmk, $this->actor()), ['code' => 'cpmkCode', 'description' => 'cpmkDescription'])) {
            Flux::toast($cpmk ? 'CPMK diperbarui.' : 'CPMK ditambahkan.', variant: 'success');
            $this->resetCpmkForm();
        }
    }

    public function cancelCpmk(): void
    {
        $this->resetCpmkForm();
    }

    public function deleteCpmk(int $id, DeleteCpmk $delete): void
    {
        $cpmk = Cpmk::query()->where('course_id', $this->cpmkCourseId)->findOrFail($id);

        if ($this->run(fn () => $delete->handle($cpmk, $this->actor()))) {
            Flux::toast("{$cpmk->code} dihapus.");
            $this->resetCpmkForm();
        }
    }

    #[Computed]
    public function cpmkCourse(): ?Course
    {
        return $this->cpmkCourseId
            ? Course::query()->with(['cpmks' => fn ($q) => $q->withCount('scenarios')->orderBy('code')])->find($this->cpmkCourseId)
            : null;
    }

    // ---- Semester ---------------------------------------------------------

    public function openTerm(?int $id = null): void
    {
        $this->authorizeManage();
        $this->resetValidation();
        $term = $id ? AcademicTerm::query()->findOrFail($id) : null;
        $this->termId = $term?->id;
        $this->termName = $term->name ?? '';
        $this->termStartsOn = $term?->starts_on->format('Y-m-d') ?? '';
        $this->termEndsOn = $term?->ends_on->format('Y-m-d') ?? '';
        Flux::modal('term-form')->show();
    }

    public function saveTerm(SaveAcademicTerm $save): void
    {
        $term = $this->termId ? AcademicTerm::query()->findOrFail($this->termId) : null;
        $input = ['name' => $this->termName, 'startsOn' => $this->termStartsOn, 'endsOn' => $this->termEndsOn];

        if ($this->run(fn () => $save->handle($input, $term, $this->actor()), ['name' => 'termName', 'startsOn' => 'termStartsOn', 'endsOn' => 'termEndsOn'], 'termName')) {
            Flux::modal('term-form')->close();
            Flux::toast($term ? 'Semester diperbarui.' : 'Semester ditambahkan.', variant: 'success');
        }
    }

    public function activateTerm(int $id, ActivateAcademicTerm $activate): void
    {
        $term = AcademicTerm::query()->findOrFail($id);

        if ($this->run(fn () => $activate->handle($term, $this->actor()))) {
            Flux::toast("{$term->name} kini menjadi semester aktif.", variant: 'success');
        }
    }

    public function deleteTerm(int $id, DeleteAcademicTerm $delete): void
    {
        $term = AcademicTerm::query()->findOrFail($id);

        if ($this->run(fn () => $delete->handle($term, $this->actor()))) {
            Flux::toast("{$term->name} dihapus.");
        }
    }

    // ---- Ruang ------------------------------------------------------------

    public function openRoom(?int $id = null): void
    {
        $this->authorizeManage();
        $this->resetValidation();
        $room = $id ? Room::query()->findOrFail($id) : null;
        $this->roomId = $room?->id;
        $this->roomName = $room->name ?? '';
        $this->roomZone = (string) ($room->zone ?? '');
        $this->roomCapacity = (string) ($room->capacity ?? '');
        $this->roomArea = $room?->area_m2 !== null ? rtrim(rtrim((string) $room->area_m2, '0'), '.') : '';
        $this->roomNotes = (string) ($room->notes ?? '');
        Flux::modal('room-form')->show();
    }

    public function saveRoom(SaveRoom $save): void
    {
        $room = $this->roomId ? Room::query()->findOrFail($this->roomId) : null;
        $input = ['name' => $this->roomName, 'zone' => $this->roomZone, 'capacity' => $this->roomCapacity, 'area' => $this->roomArea, 'notes' => $this->roomNotes];

        if ($this->run(fn () => $save->handle($input, $room, $this->actor()), ['name' => 'roomName', 'zone' => 'roomZone', 'capacity' => 'roomCapacity', 'area' => 'roomArea', 'notes' => 'roomNotes'])) {
            Flux::modal('room-form')->close();
            Flux::toast($room ? 'Ruang diperbarui.' : 'Ruang ditambahkan.', variant: 'success');
        }
    }

    public function deleteRoom(int $id, DeleteRoom $delete): void
    {
        $room = Room::query()->findOrFail($id);

        if ($this->run(fn () => $delete->handle($room, $this->actor()))) {
            Flux::toast("{$room->name} dihapus.");
        }
    }

    // ---- Tampilan ---------------------------------------------------------

    public function render(): View
    {
        $data = match ($this->tab) {
            'unit' => ['units' => Unit::query()->with('courses:id,code')->withCount(['courses', 'scenarios', 'inventoryItems'])->orderBy('code')->get()],
            'mata-kuliah' => [
                'courses' => Course::query()->with('units:id,code,color')->withCount(['cpmks', 'practicumClasses'])
                    ->when(trim($this->search) !== '', fn (Builder $q) => $q->where(fn (Builder $w) => $w
                        ->where('code', 'like', '%'.trim($this->search).'%')->orWhere('name', 'like', '%'.trim($this->search).'%')))
                    ->orderBy('code')->get(),
                'units' => Unit::query()->orderBy('code')->get(['id', 'code', 'name']),
            ],
            'semester' => ['terms' => AcademicTerm::query()->withCount('practicumClasses')->orderByDesc('starts_on')->get()],
            default => ['rooms' => Room::query()
                ->withCount(['practicumSessions as upcoming_sessions_count' => fn (Builder $q) => $q
                    ->whereIn('status', [SessionStatus::Planned->value, SessionStatus::Ready->value, SessionStatus::Running->value])])
                ->orderBy('name')->get()],
        };

        return view('livewire.academic.academic-data', [
            ...$data,
            'canManage' => Gate::allows('manage-academic-data'),
        ])->title('Data Induk · '.self::TABS[$this->tab]);
    }

    /**
     * Menjalankan aksi. Pesan validasi dipetakan ke nama kolom form; aturan bisnis tampil sebagai
     * notifikasi, atau di bawah kolom $businessField bila diberikan.
     *
     * @param  array<string, string>  $fields  kunci validasi aksi => properti form
     */
    private function run(callable $callback, array $fields = [], ?string $businessField = null): bool
    {
        $this->resetErrorBag();

        try {
            $callback();
        } catch (ValidationException $e) {
            foreach ($e->errors() as $key => $messages) {
                $base = explode('.', $key)[0];
                $this->addError($fields[$base] ?? $key, $messages[0]);
            }

            return false;
        } catch (BusinessRuleException $e) {
            $businessField !== null ? $this->addError($businessField, $e->getMessage()) : Flux::toast($e->getMessage(), variant: 'danger');

            return false;
        }

        unset($this->cpmkCourse);

        return true;
    }

    private function resetCpmkForm(): void
    {
        $this->reset('cpmkId', 'cpmkCode', 'cpmkDescription');
        $this->resetValidation();
    }

    private function authorizeManage(): void
    {
        Gate::authorize('manage-academic-data');
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
