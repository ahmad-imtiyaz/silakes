<?php

namespace App\Livewire\Lecturer\Scenarios;

use App\Actions\Practicum\CancelPracticumSession;
use App\Actions\Practicum\SchedulePracticumSession;
use App\Actions\Scenarios\AddScenarioAttachment;
use App\Actions\Scenarios\DuplicateScenario;
use App\Actions\Scenarios\PublishScenario;
use App\Actions\Scenarios\RemoveScenarioAttachment;
use App\Actions\Scenarios\SaveScenarioBriefing;
use App\Actions\Scenarios\SaveScenarioDataset;
use App\Actions\Scenarios\SaveScenarioFeedbackSetting;
use App\Actions\Scenarios\SaveScenarioIdentity;
use App\Actions\Scenarios\SaveScenarioRubric;
use App\Actions\Scenarios\SaveScenarioSteps;
use App\Actions\Scenarios\UnpublishScenario;
use App\Enums\ScenarioMode;
use App\Enums\ScenarioStatus;
use App\Enums\ScenarioType;
use App\Exceptions\BusinessRuleException;
use App\Grading\RubricCopier;
use App\Models\Course;
use App\Models\Cpmk;
use App\Models\PracticumClass;
use App\Models\PracticumSession;
use App\Models\Room;
use App\Models\Rubric;
use App\Models\Scenario;
use App\Models\ScenarioAttachment;
use App\Models\ScenarioStep;
use App\Models\SimDataset;
use App\Models\Unit;
use App\Models\User;
use App\Scenarios\ScenarioOptions;
use App\Scenarios\ScenarioReadiness;
use App\Support\Markdown;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Wizard 6 langkah menyusun skenario praktikum (mockup deck hal. 8).
 *
 * @property-read ?Scenario $scenario
 * @property-read ?ScenarioReadiness $readiness
 * @property-read bool $locked
 * @property-read Collection<int, Course> $courses
 * @property-read Collection<int, Unit> $units
 * @property-read Collection<int, Cpmk> $courseCpmks
 * @property-read Collection<int, SimDataset> $datasets
 * @property-read Collection<int, Rubric> $templates
 * @property-read Collection<int, PracticumClass> $classes
 * @property-read Collection<int, Room> $rooms
 * @property-read Collection<int, PracticumSession> $sessions
 */
class ScenarioWizard extends Component
{
    use WithFileUploads;

    #[Locked]
    public ?int $scenarioId = null;

    #[Url(as: 'langkah')]
    public string $step = 'identitas';

    /** Ada isian yang belum disimpan di langkah aktif. */
    public bool $dirty = false;

    // 1 · Identitas
    public string $title = '';

    public string $courseId = '';

    /** @var array<int, string> */
    public array $unitIds = [];

    /** @var array<int, string> */
    public array $cpmkIds = [];

    public string $mode = 'group';

    public string $type = 'practicum';

    public string $duration = '100';

    public string $objective = '';

    // 2 · Briefing
    public string $briefing = '';

    /** @var TemporaryUploadedFile|null */
    public $upload = null;

    // 3 · Data kasus
    public string $datasetId = '';

    // 4 · Langkah tugas
    /** @var array<int, array{id: int|null, instruction: string, role: string}> */
    public array $steps = [];

    /** @var list<string> */
    public array $roles = [];

    // 5 · Rubrik
    /** @var array<int, array{name: string, weight: int|string, levels: array<int|string, string>}> */
    public array $criteria = [];

    public bool $saveAsTemplate = false;

    public string $templateName = '';

    /** Umpan balik otomatis ke mahasiswa (rancangan 17 bagian B); disimpan langsung saat diubah. */
    public bool $showAutoFeedback = true;

    // 6 · Jadwal
    public string $classId = '';

    public string $roomId = '';

    public string $date = '';

    public string $startTime = '08:00';

    public string $endTime = '';

    #[Locked]
    public ?int $cancellingId = null;

    /** Properti yang bukan isian skenario (tidak membuat status "belum disimpan"). */
    private const NOT_DIRTY = ['step', 'upload', 'classId', 'roomId', 'date', 'startTime', 'endTime', 'saveAsTemplate', 'templateName', 'showAutoFeedback', 'dirty'];

    public function mount(?Scenario $scenario = null): void
    {
        if ($scenario === null) {
            Gate::authorize('create', Scenario::class);
            $this->step = 'identitas';
            $this->criteria = [];

            return;
        }

        Gate::authorize('update', $scenario);

        $this->scenarioId = $scenario->id;
        $this->step = array_key_exists($this->step, ScenarioReadiness::STEPS) ? $this->step : 'identitas';
        $this->fillFrom($scenario);
    }

    #[Computed]
    public function scenario(): ?Scenario
    {
        return $this->scenarioId === null ? null : Scenario::query()
            ->with(['course', 'dataset', 'attachments', 'units', 'cpmks', 'steps', 'roleTemplates', 'rubric.criteria.levels'])
            ->withCount('sessions')
            ->findOrFail($this->scenarioId);
    }

    #[Computed]
    public function readiness(): ?ScenarioReadiness
    {
        return $this->scenario ? ScenarioReadiness::for($this->scenario, fresh: false) : null;
    }

    #[Computed]
    public function locked(): bool
    {
        return $this->scenario?->isLocked() ?? false;
    }

    /**
     * @return Collection<int, Course>
     */
    #[Computed]
    public function courses(): Collection
    {
        return Course::query()->with('units:id,code')->orderBy('code')->get();
    }

    /**
     * @return Collection<int, Unit>
     */
    #[Computed]
    public function units(): Collection
    {
        return Unit::query()->whereIn('code', ScenarioOptions::UNIT_CODES)->orderBy('code')->get();
    }

    /**
     * @return Collection<int, Cpmk>
     */
    #[Computed]
    public function courseCpmks(): Collection
    {
        return $this->courseId === '' ? new Collection : Cpmk::query()->where('course_id', (int) $this->courseId)->orderBy('code')->get();
    }

    /**
     * @return Collection<int, SimDataset>
     */
    #[Computed]
    public function datasets(): Collection
    {
        return SimDataset::query()->orderBy('id')->get();
    }

    /**
     * @return Collection<int, Rubric>
     */
    #[Computed]
    public function templates(): Collection
    {
        return Rubric::query()->where('is_template', true)->with(['owner:id,name', 'criteria.levels'])->orderBy('name')->get();
    }

    /**
     * Kelas yang diampu dosen untuk mata kuliah skenario, beserta kelompoknya.
     *
     * @return Collection<int, PracticumClass>
     */
    #[Computed]
    public function classes(): Collection
    {
        if ($this->scenario === null) {
            return new Collection;
        }

        return PracticumClass::query()
            ->where('lecturer_id', auth()->id())
            ->where('course_id', $this->scenario->course_id)
            ->with(['academicTerm', 'groups' => fn ($q) => $q->withCount('members')->orderBy('name')])
            ->withCount('students')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Room>
     */
    #[Computed]
    public function rooms(): Collection
    {
        return Room::query()->orderBy('name')->get();
    }

    /**
     * @return Collection<int, PracticumSession>
     */
    #[Computed]
    public function sessions(): Collection
    {
        return $this->scenario?->sessions()->with(['practicumClass.course', 'room'])->orderBy('starts_at')->get() ?? new Collection;
    }

    public function updated(string $property): void
    {
        $root = explode('.', $property)[0];

        if (! in_array($root, self::NOT_DIRTY, true)) {
            $this->dirty = true;
        }
    }

    /**
     * Saat mata kuliah dipilih: unit dan CPMK mata kuliah itu langsung dicentang.
     */
    public function updatedCourseId(): void
    {
        $course = $this->courses->firstWhere('id', (int) $this->courseId);

        $this->unitIds = $course === null ? [] : $course->units
            ->whereIn('code', ScenarioOptions::UNIT_CODES)
            ->map(fn (Unit $unit) => (string) $unit->id)->values()->all();
        $this->cpmkIds = $this->courseCpmks->map(fn (Cpmk $cpmk) => (string) $cpmk->id)->values()->all();
    }

    /**
     * Pengaturan tampil, bukan isi skenario: langsung disimpan dan tetap boleh walau skenario sudah dipakai sesi.
     */
    public function updatedShowAutoFeedback(): void
    {
        $saved = $this->attempt(function () {
            app(SaveScenarioFeedbackSetting::class)->handle($this->requireScenario(), $this->showAutoFeedback, $this->actor());
            unset($this->scenario);
        });

        if ($saved) {
            Flux::toast($this->showAutoFeedback ? 'Umpan balik otomatis akan tampil ke mahasiswa setelah sesi ditutup.' : 'Umpan balik otomatis tidak ditampilkan ke mahasiswa.', variant: 'success');
        } else {
            $this->showAutoFeedback = (bool) $this->scenario?->show_auto_feedback;
        }
    }

    public function updatedStartTime(): void
    {
        $this->endTime = $this->defaultEnd();
    }

    public function updatedUpload(): void
    {
        if (! $this->upload instanceof TemporaryUploadedFile) {
            return;
        }

        $this->attempt(function () {
            $attachment = app(AddScenarioAttachment::class)->handle($this->requireScenario(), $this->upload, $this->actor());
            unset($this->scenario);
            Flux::toast("Lampiran \"{$attachment->original_name}\" ditambahkan.", variant: 'success');
        });

        $this->upload = null;
    }

    public function goTo(string $step): void
    {
        if (! array_key_exists($step, ScenarioReadiness::STEPS) || $this->scenarioId === null || $step === $this->step) {
            return;
        }

        if ($this->dirty && ! $this->locked && ! $this->saveCurrent()) {
            return;
        }

        $this->step = $step;
        $this->resetErrorBag();
    }

    /**
     * Tombol "Simpan draf" (tetap di langkah ini) dan "Simpan & lanjut".
     */
    public function save(bool $next = false): void
    {
        if (! $this->saveCurrent(toast: true)) {
            return;
        }

        if ($next && $this->scenarioId !== null) {
            $keys = array_keys(ScenarioReadiness::STEPS);
            $index = array_search($this->step, $keys, true);
            $this->step = $keys[min(((int) $index) + 1, count($keys) - 1)];
        }
    }

    public function back(): void
    {
        $keys = array_keys(ScenarioReadiness::STEPS);
        $index = (int) array_search($this->step, $keys, true);

        $this->goTo($keys[max($index - 1, 0)]);
    }

    public function addStep(): void
    {
        $this->steps[] = ['id' => null, 'instruction' => '', 'role' => ''];
        $this->dirty = true;
    }

    public function removeStep(int $index): void
    {
        unset($this->steps[$index]);
        $this->steps = array_values($this->steps);
        $this->dirty = true;
    }

    public function moveStep(int $index, int $direction): void
    {
        $target = $index + $direction;
        if (! isset($this->steps[$index], $this->steps[$target])) {
            return;
        }

        [$this->steps[$index], $this->steps[$target]] = [$this->steps[$target], $this->steps[$index]];
        $this->dirty = true;
    }

    public function useTemplate(int $rubricId): void
    {
        $template = $this->templates->firstWhere('id', $rubricId);
        if ($template === null) {
            return;
        }

        $this->criteria = $this->criteriaFrom($template);
        $this->dirty = true;
        Flux::toast("Templat \"{$template->name}\" dipakai. Sesuaikan bila perlu, lalu simpan.");
    }

    public function addCriterion(): void
    {
        $this->criteria[] = RubricCopier::blankCriterion();
        $this->dirty = true;
    }

    public function removeCriterion(int $index): void
    {
        unset($this->criteria[$index]);
        $this->criteria = array_values($this->criteria);
        $this->dirty = true;
    }

    public function removeAttachment(int $id, RemoveScenarioAttachment $remove): void
    {
        $attachment = ScenarioAttachment::query()->where('scenario_id', $this->scenarioId)->findOrFail($id);

        $this->attempt(function () use ($remove, $attachment) {
            $remove->handle($attachment, $this->actor());
            unset($this->scenario);
            Flux::toast("Lampiran \"{$attachment->original_name}\" dihapus.");
        });
    }

    public function confirmPublish(): void
    {
        if ($this->dirty && ! $this->saveCurrent()) {
            return;
        }

        unset($this->scenario, $this->readiness);
        Flux::modal('publish-scenario')->show();
    }

    public function publish(PublishScenario $publish): void
    {
        $this->attempt(function () use ($publish) {
            $publish->handle($this->requireScenario(), $this->actor());
            unset($this->scenario, $this->readiness);
            Flux::modal('publish-scenario')->close();
            Flux::toast('Skenario diterbitkan. Sekarang Anda bisa menjadwalkan sesi untuk kelas.', variant: 'success');
            $this->step = 'jadwal';
        });
    }

    public function unpublish(UnpublishScenario $unpublish): void
    {
        $this->attempt(function () use ($unpublish) {
            $unpublish->handle($this->requireScenario(), $this->actor());
            unset($this->scenario, $this->readiness);
            Flux::toast('Skenario dikembalikan ke draf.');
        });
    }

    public function duplicate(DuplicateScenario $duplicate): void
    {
        $copy = null;
        $this->attempt(function () use ($duplicate, &$copy) {
            $copy = $duplicate->handle($this->requireScenario(), $this->actor());
        });

        if ($copy instanceof Scenario) {
            Flux::toast('Salinan dibuat sebagai draf. Silakan ubah sesuai kebutuhan.', variant: 'success');
            $this->redirectRoute('lecturer.scenarios.edit', ['scenario' => $copy->id], navigate: true);
        }
    }

    public function schedule(SchedulePracticumSession $schedule): void
    {
        $this->attempt(function () use ($schedule) {
            $session = $schedule->handle($this->requireScenario(), [
                'classId' => $this->classId,
                'roomId' => $this->roomId === '' ? null : $this->roomId,
                'date' => $this->date,
                'startTime' => $this->startTime,
                'endTime' => $this->endTime,
            ], $this->actor());

            Flux::toast("Sesi dijadwalkan: {$session->starts_at->translatedFormat('l, d M Y')} pukul {$session->starts_at->format('H:i')}.", variant: 'success');
            $this->date = '';
            unset($this->scenario, $this->readiness, $this->sessions);
        });
    }

    public function confirmCancel(int $sessionId): void
    {
        $this->cancellingId = $this->sessions->firstWhere('id', $sessionId)?->id;
        Flux::modal('cancel-session')->show();
    }

    public function cancelSession(CancelPracticumSession $cancel): void
    {
        $session = $this->sessions->firstWhere('id', $this->cancellingId);
        if ($session === null) {
            return;
        }

        $this->attempt(function () use ($cancel, $session) {
            $cancel->handle($session, $this->actor());
            Flux::modal('cancel-session')->close();
            Flux::toast('Jadwal sesi dibatalkan.');
            $this->cancellingId = null;
            unset($this->scenario, $this->readiness, $this->sessions);
        });
    }

    public function render(): View
    {
        return view('livewire.lecturer.scenarios.scenario-wizard', [
            'stepLabels' => ScenarioReadiness::STEPS,
            'rolesByUnit' => ScenarioOptions::rolesByUnit(),
            'modes' => ScenarioMode::cases(),
            'types' => ScenarioType::cases(),
            'weightTotal' => array_sum(array_map(fn (array $c) => is_numeric($c['weight']) ? (int) $c['weight'] : 0, $this->criteria)),
            'briefingPreview' => $this->step === 'briefing' ? Markdown::render($this->briefing) : new HtmlString(''),
            'selectedClass' => $this->classes->firstWhere('id', (int) $this->classId),
            'published' => $this->scenario?->status === ScenarioStatus::Published,
        ])->title($this->scenario->title ?? 'Skenario Baru');
    }

    /**
     * Menyimpan langkah aktif lewat action yang sesuai. Mengembalikan false bila gagal.
     */
    private function saveCurrent(bool $toast = false): bool
    {
        if ($this->locked) {
            return true;
        }

        $saved = $this->attempt(function () {
            $by = $this->actor();

            match ($this->step) {
                'identitas' => $this->saveIdentity($by),
                'briefing' => app(SaveScenarioBriefing::class)->handle($this->requireScenario(), $this->briefing, $by),
                'data' => app(SaveScenarioDataset::class)->handle($this->requireScenario(), $this->datasetId, $by),
                'langkah' => $this->saveSteps($by),
                'rubrik' => $this->saveRubric($by),
                default => null,
            };
        });

        if ($saved) {
            $this->dirty = false;
            unset($this->scenario, $this->readiness);

            if ($toast && $this->step !== 'jadwal' && $this->scenarioId !== null) {
                Flux::toast('Tersimpan.', variant: 'success');
            }
        }

        return $saved;
    }

    private function saveIdentity(User $by): void
    {
        $isNew = $this->scenarioId === null;

        $scenario = app(SaveScenarioIdentity::class)->handle([
            'title' => $this->title, 'courseId' => $this->courseId, 'unitIds' => $this->unitIds, 'cpmkIds' => $this->cpmkIds,
            'mode' => $this->mode, 'type' => $this->type, 'duration' => $this->duration, 'objective' => $this->objective,
        ], $this->scenario, $by);

        if ($isNew) {
            Flux::toast('Draf skenario dibuat. Lanjutkan ke briefing.', variant: 'success');
            $this->redirectRoute('lecturer.scenarios.edit', ['scenario' => $scenario->id, 'langkah' => 'briefing'], navigate: true);
        }
    }

    private function saveSteps(User $by): void
    {
        $added = app(SaveScenarioSteps::class)->handle($this->requireScenario(), $this->steps, $this->roles, $by);

        $this->fillSteps($this->requireScenario()->refresh());

        if ($added !== []) {
            Flux::toast('Peran dari langkah tugas otomatis ditambahkan ke daftar peran.', variant: 'success');
        }
    }

    private function saveRubric(User $by): void
    {
        app(SaveScenarioRubric::class)->handle($this->requireScenario(), $this->criteria, $by, $this->saveAsTemplate ? $this->templateName : null);

        if ($this->saveAsTemplate) {
            Flux::toast("Rubrik juga disimpan sebagai templat \"{$this->templateName}\".", variant: 'success');
            $this->saveAsTemplate = false;
            $this->templateName = '';
            unset($this->templates);
        }
    }

    /**
     * Menjalankan aksi; pesan aturan bisnis tampil sebagai notifikasi, error validasi tampil di form.
     */
    private function attempt(callable $callback): bool
    {
        try {
            $callback();

            return true;
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');

            return false;
        }
    }

    private function fillFrom(Scenario $scenario): void
    {
        $scenario->load(['units', 'cpmks', 'steps', 'roleTemplates', 'rubric.criteria.levels']);

        $this->title = $scenario->title;
        $this->courseId = (string) $scenario->course_id;
        $this->unitIds = $scenario->units->map(fn (Unit $unit) => (string) $unit->id)->values()->all();
        $this->cpmkIds = $scenario->cpmks->map(fn (Cpmk $cpmk) => (string) $cpmk->id)->values()->all();
        $this->mode = $scenario->mode->value;
        $this->type = $scenario->type->value;
        $this->duration = (string) $scenario->duration_minutes;
        $this->objective = (string) $scenario->objective;
        $this->briefing = (string) $scenario->briefing;
        $this->datasetId = (string) $scenario->sim_dataset_id;
        $this->showAutoFeedback = (bool) $scenario->show_auto_feedback;
        $this->fillSteps($scenario);
        $this->criteria = $scenario->rubric ? $this->criteriaFrom($scenario->rubric) : [];
        $this->endTime = $this->defaultEnd();
    }

    private function fillSteps(Scenario $scenario): void
    {
        $this->steps = $scenario->steps->sortBy('position')->map(fn (ScenarioStep $step) => [
            'id' => $step->id,
            'instruction' => $step->instruction,
            'role' => $step->required_sim_role->value ?? '',
        ])->values()->all();
        $this->roles = array_values(array_map(fn ($template) => $template->sim_role->value, $scenario->roleTemplates->all()));
    }

    /**
     * @return list<array{name: string, weight: int, levels: array<int, string>}>
     */
    private function criteriaFrom(Rubric $rubric): array
    {
        return RubricCopier::toForm($rubric);
    }

    private function defaultEnd(): string
    {
        if (preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $this->startTime) !== 1) {
            return '';
        }

        $start = Carbon::createFromFormat('H:i', $this->startTime);
        $minutes = is_numeric($this->duration) ? (int) $this->duration : 100;

        return $start->copy()->addMinutes($minutes)->min($start->copy()->setTime(23, 59))->format('H:i');
    }

    private function requireScenario(): Scenario
    {
        return $this->scenario ?? throw new BusinessRuleException('Simpan identitas skenario dulu.');
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
