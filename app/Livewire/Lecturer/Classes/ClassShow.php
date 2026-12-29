<?php

namespace App\Livewire\Lecturer\Classes;

use App\Actions\Classes\AddClassStudents;
use App\Actions\Classes\AssignStudentGroup;
use App\Actions\Classes\DeleteGroup;
use App\Actions\Classes\DeletePracticumClass;
use App\Actions\Classes\GenerateGroups;
use App\Actions\Classes\RemoveClassStudent;
use App\Actions\Classes\SaveGroup;
use App\Actions\Classes\SavePracticumClass;
use App\Enums\AppRole;
use App\Exceptions\BusinessRuleException;
use App\Grading\ClassGradeRecap;
use App\Models\AcademicTerm;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\PracticumClass;
use App\Models\PracticumGroup;
use App\Models\PracticumSession;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Detail kelas: daftar mahasiswa, kelompok, sesi, dan rekap nilai & CPMK (rancangan 17 bagian C).
 * Dosen pengampu bisa mengubah; Kepala Lab hanya melihat.
 *
 * @property-read Collection<int, User> $roster
 * @property-read Collection<int, User> $students
 * @property-read Collection<int, PracticumGroup> $groups
 * @property-read Collection<int, PracticumSession> $sessions
 * @property-read Collection<int, User> $candidates
 * @property-read array<int, int> $attendanceCounts
 * @property-read ClassGradeRecap $gradeRecap
 */
class ClassShow extends Component
{
    public const TABS = ['mahasiswa' => 'Mahasiswa', 'kelompok' => 'Kelompok', 'sesi' => 'Sesi praktikum', 'nilai' => 'Nilai & CPMK'];

    #[Locked]
    public PracticumClass $practicumClass;

    #[Url(as: 'tab')]
    public string $tab = 'mahasiswa';

    /** Awalan nama rute (lecturer / admin) untuk tautan cetak & unduh rekap nilai. */
    #[Locked]
    public string $area = 'lecturer';

    #[Url(as: 'cari')]
    public string $filter = '';

    public string $search = '';

    public string $bulk = '';

    /** @var array{added: list<string>, already: list<string>, skipped: list<array{value: string, reason: string}>}|null */
    #[Locked]
    public ?array $bulkResult = null;

    #[Locked]
    public ?int $editingGroupId = null;

    public string $groupName = '';

    public string $size = '5';

    public string $order = 'name';

    public string $courseId = '';

    public string $termId = '';

    public string $name = '';

    public function mount(PracticumClass $practicumClass): void
    {
        Gate::authorize('view', $practicumClass);

        $this->practicumClass = $practicumClass;
        $this->area = request()->routeIs('admin.*') ? 'admin' : 'lecturer';

        if (! array_key_exists($this->tab, self::TABS)) {
            $this->tab = 'mahasiswa';
        }
    }

    /** Rekap nilai kelas & CPMK; dihitung hanya saat tab Nilai & CPMK dibuka. */
    #[Computed]
    public function gradeRecap(): ClassGradeRecap
    {
        return ClassGradeRecap::for($this->practicumClass);
    }

    public function setTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'mahasiswa';
    }

    // ---- Identitas kelas -------------------------------------------------

    public function openEdit(): void
    {
        $this->authorizeManage();
        $this->courseId = (string) $this->practicumClass->course_id;
        $this->termId = (string) $this->practicumClass->academic_term_id;
        $this->name = $this->practicumClass->name;
        $this->resetValidation();
        Flux::modal('class-form')->show();
    }

    public function saveClass(SavePracticumClass $save): void
    {
        $this->resetErrorBag();

        try {
            $this->practicumClass = $save->handle(['courseId' => $this->courseId, 'termId' => $this->termId, 'name' => $this->name], $this->practicumClass, $this->actor());
        } catch (BusinessRuleException $e) {
            $this->addError('name', $e->getMessage());

            return;
        }

        Flux::modal('class-form')->close();
        Flux::toast('Data kelas diperbarui.', variant: 'success');
    }

    public function deleteClass(DeletePracticumClass $delete): void
    {
        if ($this->attempt(fn () => $delete->handle($this->practicumClass, $this->actor()))) {
            Flux::toast('Kelas dihapus.');
            $this->redirectRoute('lecturer.classes.index', navigate: true);
        }
    }

    // ---- Mahasiswa -------------------------------------------------------

    public function addStudent(int $userId, AddClassStudents $add): void
    {
        $student = User::query()->findOrFail($userId);

        $this->attempt(function () use ($add, $student) {
            $result = $add->handle($this->practicumClass, [$student->nim ?? $student->email], $this->actor());
            $this->toastResult($result);
        });
    }

    public function openBulk(): void
    {
        $this->authorizeManage();
        $this->reset('bulk', 'bulkResult');
        Flux::modal('bulk-add')->show();
    }

    public function addBulk(AddClassStudents $add): void
    {
        $this->attempt(function () use ($add) {
            $this->bulkResult = $add->handle($this->practicumClass, $this->bulk, $this->actor());
            $this->bulk = '';
        });
    }

    public function removeStudent(int $userId, RemoveClassStudent $remove): void
    {
        $student = User::query()->findOrFail($userId);

        if ($this->attempt(fn () => $remove->handle($this->practicumClass, $student, $this->actor()))) {
            Flux::toast("{$student->name} dikeluarkan dari kelas.");
        }
    }

    // ---- Kelompok --------------------------------------------------------

    public function moveStudent(int $userId, string $groupId, AssignStudentGroup $assign): void
    {
        $student = User::query()->findOrFail($userId);
        $group = $groupId === '' ? null : $this->practicumClass->groups()->findOrFail((int) $groupId);

        if ($this->attempt(fn () => $assign->handle($this->practicumClass, $student, $group, $this->actor()))) {
            Flux::toast($group ? "{$student->name} masuk {$group->name}." : "{$student->name} dikeluarkan dari kelompok.", variant: 'success');
        }
    }

    public function ungroup(int $userId, AssignStudentGroup $assign): void
    {
        $this->moveStudent($userId, '', $assign);
    }

    public function openGroupForm(?int $groupId = null): void
    {
        $this->authorizeManage();
        $group = $groupId ? $this->practicumClass->groups()->findOrFail($groupId) : null;
        $this->editingGroupId = $group?->id;
        $this->groupName = $group->name ?? 'Kelompok '.($this->practicumClass->groups()->count() + 1);
        $this->resetValidation();
        Flux::modal('group-form')->show();
    }

    public function saveGroup(SaveGroup $save): void
    {
        $this->resetErrorBag();
        $group = $this->editingGroupId ? $this->practicumClass->groups()->findOrFail($this->editingGroupId) : null;

        try {
            $saved = $save->handle($this->practicumClass, $this->groupName, $group, $this->actor());
        } catch (BusinessRuleException $e) {
            $this->addError('groupName', $e->getMessage());

            return;
        }

        Flux::modal('group-form')->close();
        Flux::toast($group ? 'Nama kelompok diperbarui.' : "{$saved->name} dibuat. Pindahkan mahasiswa ke kelompok ini.", variant: 'success');
        $this->reset('editingGroupId', 'groupName');
    }

    public function deleteGroup(int $groupId, DeleteGroup $delete): void
    {
        $group = $this->practicumClass->groups()->findOrFail($groupId);

        if ($this->attempt(fn () => $delete->handle($group, $this->actor()))) {
            Flux::toast("{$group->name} dihapus. Anggotanya kini belum berkelompok.");
        }
    }

    public function openGenerate(): void
    {
        $this->authorizeManage();
        $this->resetValidation();
        Flux::modal('generate-groups')->show();
    }

    public function generate(GenerateGroups $generate): void
    {
        $order = $this->order === 'random' ? 'random' : 'name';

        if ($this->attempt(fn () => $generate->handle($this->practicumClass, (int) $this->size, $order, $this->actor()))) {
            Flux::modal('generate-groups')->close();
            Flux::toast('Kelompok berhasil dibagi.', variant: 'success');
            $this->tab = 'kelompok';
        }
    }

    // ---- Data ------------------------------------------------------------

    /**
     * Seluruh mahasiswa kelas beserta kelompoknya di kelas ini.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function roster(): Collection
    {
        $groupIds = $this->practicumClass->groups()->pluck('id');

        return $this->practicumClass->students()
            ->with(['practicumGroups' => fn ($q) => $q->whereIn('practicum_groups.id', $groupIds)])
            ->orderBy('name')
            ->get();
    }

    /**
     * Daftar mahasiswa setelah disaring kata pencarian.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function students(): Collection
    {
        $term = mb_strtolower(trim($this->filter));

        return $term === '' ? $this->roster : $this->roster->filter(
            fn (User $student) => str_contains(mb_strtolower($student->name), $term) || str_contains((string) $student->nim, $term),
        )->values();
    }

    /**
     * @return Collection<int, PracticumGroup>
     */
    #[Computed]
    public function groups(): Collection
    {
        return $this->practicumClass->groups()
            ->with(['members' => fn ($q) => $q->orderBy('name')])
            ->withCount('workspaces')
            ->orderByRaw('LENGTH(name)')->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, PracticumSession>
     */
    #[Computed]
    public function sessions(): Collection
    {
        return $this->practicumClass->sessions()->with(['scenario', 'room'])->withCount(['attendances', 'workspaces'])->orderBy('starts_at')->get();
    }

    /**
     * Akun mahasiswa aktif yang cocok dengan pencarian dan belum ada di kelas.
     *
     * @return Collection<int, User>
     */
    #[Computed]
    public function candidates(): Collection
    {
        if (mb_strlen(trim($this->search)) < 2) {
            return new Collection;
        }

        $term = '%'.trim($this->search).'%';

        return User::query()
            ->role(AppRole::Mahasiswa->value)
            ->where('is_active', true)
            ->whereDoesntHave('enrolledClasses', fn (Builder $q) => $q->whereKey($this->practicumClass->id))
            ->where(fn (Builder $w) => $w->where('name', 'like', $term)->orWhere('nim', 'like', $term)->orWhere('email', 'like', $term))
            ->orderBy('name')
            ->limit(8)
            ->get();
    }

    /**
     * Jumlah kehadiran tiap mahasiswa di sesi kelas ini.
     *
     * @return array<int, int>
     */
    #[Computed]
    public function attendanceCounts(): array
    {
        return Attendance::query()
            ->whereIn('practicum_session_id', $this->practicumClass->sessions()->select('id'))
            ->selectRaw('user_id, count(*) as total')->groupBy('user_id')
            ->pluck('total', 'user_id')->map(fn ($total) => (int) $total)->all();
    }

    public function render(): View
    {
        $this->practicumClass->loadMissing(['course.units', 'academicTerm', 'lecturer']);
        $canManage = Gate::allows('manage', $this->practicumClass);

        return view('livewire.lecturer.classes.class-show', [
            'canManage' => $canManage,
            'unassigned' => $this->roster->filter(fn (User $student) => $student->practicumGroups->isEmpty())->values(),
            'backRoute' => request()->routeIs('admin.*') || ! $canManage ? route('admin.classes.index') : route('lecturer.classes.index'),
            'courses' => $canManage ? Course::query()->orderBy('code')->get() : collect(),
            'terms' => $canManage ? AcademicTerm::query()->orderByDesc('starts_on')->get() : collect(),
        ])->title("{$this->practicumClass->course->code} · Kelas {$this->practicumClass->name}");
    }

    /**
     * @param  array{added: list<string>, already: list<string>, skipped: list<array{value: string, reason: string}>}  $result
     */
    private function toastResult(array $result): void
    {
        if ($result['added'] !== []) {
            Flux::toast(implode(', ', $result['added']).' ditambahkan ke kelas.', variant: 'success');
            $this->search = '';
        } elseif ($result['already'] !== []) {
            Flux::toast(implode(', ', $result['already']).' sudah ada di kelas ini.', variant: 'warning');
        } else {
            Flux::toast('Akun tidak bisa ditambahkan: '.($result['skipped'][0]['reason'] ?? 'tidak ditemukan').'.', variant: 'danger');
        }
    }

    /**
     * Menjalankan aksi; pesan aturan bisnis tampil sebagai notifikasi.
     */
    private function attempt(callable $callback): bool
    {
        try {
            $callback();
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');

            return false;
        }

        unset($this->roster, $this->students, $this->groups, $this->sessions, $this->candidates);

        return true;
    }

    private function authorizeManage(): void
    {
        Gate::authorize('manage', $this->practicumClass);
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
