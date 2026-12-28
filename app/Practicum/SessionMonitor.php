<?php

namespace App\Practicum;

use App\Enums\GroupProgressStatus;
use App\Enums\SessionStatus;
use App\Enums\SimRole;
use App\Enums\SubmissionStatus;
use App\Grading\WorkSummary;
use App\Models\Attendance;
use App\Models\PracticumGroup;
use App\Models\PracticumSession;
use App\Models\ScenarioStep;
use App\Models\SessionObservation;
use App\Models\SimWorkspace;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

/**
 * Angka halaman Pantau Sesi (docs/erd/15-pantau-sesi.md): presensi, progres langkah, status kerja dan
 * tanda perlu perhatian per kelompok, hasil kerja per kelompok, dan aliran aktivitas. Semua dibaca dari
 * tabel yang sudah ada; jejak aktivitas semua ruang sesi diambil dengan satu kueri per pembaruan.
 */
final class SessionMonitor
{
    /** Kelompok dianggap diam bila tindakan terakhir lebih lama dari ini (sesi berjalan, belum mengumpulkan). */
    public const IDLE_MINUTES = 15;

    /** Tanda "belum ada langkah dicentang" setelah sesi berjalan selama ini. */
    public const NO_STEP_MINUTES = 30;

    public const FEED_LIMIT = 40;

    /** @var EloquentCollection<int, SimWorkspace> */
    private EloquentCollection $workspaces;

    /** @var EloquentCollection<int, ScenarioStep> */
    private EloquentCollection $steps;

    /** @var Collection<int, Attendance> user_id => presensi */
    private Collection $attendances;

    /** @var EloquentCollection<int, Activity> terbaru dulu */
    private EloquentCollection $activities;

    /** @var array<int, list<Activity>> id ruang => aktivitas percobaan berjalan (terbaru dulu) */
    private array $attempts = [];

    /** @var list<array{workspace: SimWorkspace, name: string, status: GroupProgressStatus, steps_done: int, steps_total: int, actions: int, last: ?Activity, attention: list<string>, members: list<array{user: User, attendance: ?Attendance, roles: list<SimRole>, actions: int, last_at: ?CarbonInterface}>}>|null */
    private ?array $groups = null;

    private CarbonImmutable $now;

    public function __construct(private PracticumSession $session)
    {
        $this->now = CarbonImmutable::now();
        $this->workspaces = $session->workspaces()
            ->with(['owner', 'memberUsers:id,name,nim,avatar_path', 'roleAssignments', 'submission', 'stepProgress', 'restores'])
            ->orderBy('id')->get();
        $this->steps = $session->scenario->steps()->orderBy('position')->get();
        $this->attendances = $session->attendances()->get()->keyBy('user_id');
        $this->activities = $this->loadActivities();

        foreach ($this->workspaces as $workspace) {
            $windows = $workspace->discardedWindows();
            $this->attempts[$workspace->id] = array_values($this->activities->filter(fn (Activity $activity) => (int) $activity->getProperty('sim_workspace_id') === $workspace->id
                && ! in_array($activity->event, ['workspace_reset', 'workspace_restored'], true)
                && ($workspace->seeded_at === null || $activity->created_at?->gte($workspace->seeded_at))
                && ! self::inWindows($activity->created_at, $windows))->all());
        }
    }

    public function session(): PracticumSession
    {
        return $this->session;
    }

    public function isLive(): bool
    {
        return $this->session->status === SessionStatus::Running;
    }

    /**
     * @return array{present: int, students: int, groups: int, active: int, attention: int, submitted: int, steps_percent: ?float}
     */
    public function totals(): array
    {
        $groups = $this->groups();
        $percents = array_values(array_filter(array_map(fn (array $g) => $g['steps_total'] > 0 ? $g['steps_done'] / $g['steps_total'] * 100 : null, $groups), fn (?float $p) => $p !== null));

        return [
            'present' => $this->attendances->count(),
            'students' => $this->session->practicumClass->students()->count(),
            'groups' => count($groups),
            'active' => count(array_filter($groups, fn (array $g) => $g['status'] === GroupProgressStatus::Working)),
            'attention' => count(array_filter($groups, fn (array $g) => $g['attention'] !== [])),
            'submitted' => count(array_filter($groups, fn (array $g) => in_array($g['status'], [GroupProgressStatus::Submitted, GroupProgressStatus::Graded], true))),
            'steps_percent' => $percents === [] ? null : round(array_sum($percents) / count($percents), 1),
        ];
    }

    /**
     * Progres per langkah skenario: berapa kelompok sudah mencentang langkah itu.
     *
     * @return list<array{step: ScenarioStep, done: int, total: int}>
     */
    public function stepSummary(): array
    {
        $total = $this->workspaces->count();

        return array_values($this->steps->map(fn (ScenarioStep $step) => [
            'step' => $step,
            'done' => $this->workspaces->filter(fn (SimWorkspace $w) => $w->stepProgress->contains('scenario_step_id', $step->id))->count(),
            'total' => $total,
        ])->all());
    }

    /**
     * Kartu per kelompok, yang perlu perhatian lebih dulu.
     *
     * @return list<array{workspace: SimWorkspace, name: string, status: GroupProgressStatus, steps_done: int, steps_total: int, actions: int, last: ?Activity, attention: list<string>, members: list<array{user: User, attendance: ?Attendance, roles: list<SimRole>, actions: int, last_at: ?CarbonInterface}>}>
     */
    public function groups(): array
    {
        if ($this->groups !== null) {
            return $this->groups;
        }

        $groups = [];
        foreach ($this->workspaces as $workspace) {
            $groups[] = $this->group($workspace);
        }

        usort($groups, fn (array $a, array $b) => [$a['attention'] === [] ? 1 : 0, $a['workspace']->id] <=> [$b['attention'] === [] ? 1 : 0, $b['workspace']->id]);

        return $this->groups = $groups;
    }

    /**
     * Hasil kerja per kelompok (kartu WorkSummary::OUTPUTS), hanya baris yang tidak nol di salah satu kelompok.
     *
     * @return array{groups: list<string>, rows: list<array{label: string, values: list<int>}>}
     */
    public function outputs(): array
    {
        $tallies = [];
        foreach ($this->workspaces as $workspace) {
            $events = [];
            foreach ($this->attempts[$workspace->id] as $activity) {
                $event = (string) $activity->event;
                $events[$event] = ($events[$event] ?? 0) + 1;
            }
            $tallies[] = WorkSummary::tally($events);
        }

        $rows = [];
        foreach (WorkSummary::OUTPUTS as $key => $label) {
            $values = array_map(fn (array $tally) => $tally[$key] ?? 0, $tallies);
            if (array_sum($values) > 0) {
                $rows[] = ['label' => $label, 'values' => $values];
            }
        }

        return [
            'groups' => array_values($this->workspaces->map(fn (SimWorkspace $w) => self::groupName($w))->all()),
            'rows' => $rows,
        ];
    }

    /**
     * Tindakan terbaru di semua ruang sesi ini (termasuk reset oleh dosen), bisa disaring per ruang.
     *
     * @return EloquentCollection<int, Activity>
     */
    public function feed(?int $workspaceId = null, int $limit = self::FEED_LIMIT): EloquentCollection
    {
        $items = $this->activities
            ->when($workspaceId !== null, fn (EloquentCollection $c) => $c->filter(fn (Activity $a) => (int) $a->getProperty('sim_workspace_id') === $workspaceId))
            ->take($limit)
            ->values();
        $items->load('causer');

        return $items;
    }

    /**
     * Nama ruang menurut id, untuk aliran aktivitas.
     *
     * @return array<int, string>
     */
    public function groupNames(): array
    {
        return $this->workspaces->mapWithKeys(fn (SimWorkspace $w) => [$w->id => self::groupName($w)])->all();
    }

    /**
     * Catatan observasi dosen, terbaru dulu.
     *
     * @return EloquentCollection<int, SessionObservation>
     */
    public function observations(): EloquentCollection
    {
        return $this->session->observations()->with(['author:id,name', 'workspace.owner'])->latest()->latest('id')->get();
    }

    /**
     * Daftar hadir: semua mahasiswa kelas (urut nama) dengan kelompok dan jam presensi.
     *
     * @return list<array{user: User, group: string, attendance: ?Attendance}>
     */
    public function attendanceRows(): array
    {
        $groupOf = [];
        foreach ($this->workspaces as $workspace) {
            foreach ($workspace->members() as $member) {
                $groupOf[$member->id] = self::groupName($workspace);
            }
        }

        return array_values($this->session->practicumClass->students()->orderBy('name')->get()
            ->map(fn (User $student) => [
                'user' => $student,
                'group' => $groupOf[$student->id] ?? '–',
                'attendance' => $this->attendances->get($student->id),
            ])->all());
    }

    /**
     * Aktivitas di rentang yang datanya sudah diganti isi cadangan (lihat SimWorkspace::discardedWindows()).
     *
     * @param  list<array{0: CarbonInterface, 1: CarbonInterface}>  $windows
     */
    private static function inWindows(?CarbonInterface $time, array $windows): bool
    {
        foreach ($windows as [$from, $to]) {
            if ($time !== null && $time->gt($from) && $time->lte($to)) {
                return true;
            }
        }

        return false;
    }

    /** Jam saja bila hari ini, tanggal + jam bila hari lain. */
    public static function clock(?CarbonInterface $time): string
    {
        if ($time === null) {
            return '–';
        }

        return $time->isSameDay(CarbonImmutable::now()) ? $time->format('H:i') : $time->translatedFormat('d M H:i');
    }

    public static function groupName(SimWorkspace $workspace): string
    {
        return match (true) {
            $workspace->owner instanceof PracticumGroup, $workspace->owner instanceof User => $workspace->owner->name,
            default => 'Ruang #'.$workspace->id,
        };
    }

    /**
     * @return array{workspace: SimWorkspace, name: string, status: GroupProgressStatus, steps_done: int, steps_total: int, actions: int, last: ?Activity, attention: list<string>, members: list<array{user: User, attendance: ?Attendance, roles: list<SimRole>, actions: int, last_at: ?CarbonInterface}>}
     */
    private function group(SimWorkspace $workspace): array
    {
        $attempt = $this->attempts[$workspace->id];
        $last = $attempt[0] ?? null;
        $stepIds = $this->steps->pluck('id');
        $stepsDone = $workspace->stepProgress->whereIn('scenario_step_id', $stepIds)->count();
        $stepsTotal = $this->steps->count();
        $submission = $workspace->submission?->status;

        $members = [];
        foreach ($workspace->members() as $member) {
            $mine = array_values(array_filter($attempt, fn (Activity $a) => (int) $a->causer_id === $member->id && $a->causer_type === $member->getMorphClass()));
            $members[] = [
                'user' => $member,
                'attendance' => $this->attendances->get($member->id),
                'roles' => $workspace->rolesFor($member),
                'actions' => count($mine),
                'last_at' => $mine[0]->created_at ?? null,
            ];
        }

        $reference = $this->reference($workspace);
        $idleSince = $last->created_at ?? $reference;
        $live = $this->isLive() && $submission === SubmissionStatus::InProgress;
        $idle = $live && $idleSince->lte($this->now->subMinutes(self::IDLE_MINUTES));

        $status = match (true) {
            $submission === SubmissionStatus::Graded => GroupProgressStatus::Graded,
            $submission === SubmissionStatus::Submitted => GroupProgressStatus::Submitted,
            $last === null && $stepsDone === 0 => GroupProgressStatus::NotStarted,
            $idle => GroupProgressStatus::Idle,
            default => GroupProgressStatus::Working,
        };

        $attention = [];
        if (in_array($status, [GroupProgressStatus::Submitted, GroupProgressStatus::Graded], true)) {
            // Sudah mengumpulkan: tidak perlu didatangi.
        } else {
            if ($idle) {
                $attention[] = $last === null
                    ? 'Belum ada tindakan sejak '.self::clock($idleSince)
                    : 'Tidak ada tindakan sejak '.self::clock($idleSince);
            }
            if ($live && $stepsTotal > 0 && $stepsDone === 0 && $reference->lte($this->now->subMinutes(self::NO_STEP_MINUTES))) {
                $attention[] = 'Belum ada langkah yang dicentang';
            }
            $absent = count(array_filter($members, fn (array $m) => $m['attendance'] === null));
            if ($this->isLive() && $absent > 0) {
                $attention[] = $absent.' anggota belum hadir';
            }
            $noRole = count(array_filter($members, fn (array $m) => $m['roles'] === []));
            if (in_array($this->session->status, [SessionStatus::Ready, SessionStatus::Running], true) && $noRole > 0) {
                $attention[] = $noRole.' anggota belum punya peran';
            }
        }

        return [
            'workspace' => $workspace,
            'name' => self::groupName($workspace),
            'status' => $status,
            'steps_done' => $stepsDone,
            'steps_total' => $stepsTotal,
            'actions' => count($attempt),
            'last' => $last,
            'attention' => $attention,
            'members' => $members,
        ];
    }

    /** Titik awal hitung diam: jam mulai sesi atau saat data terakhir dimuat, mana yang lebih akhir. */
    private function reference(SimWorkspace $workspace): CarbonInterface
    {
        $start = $this->session->starts_at;
        $seeded = $workspace->seeded_at;

        return $seeded !== null && $seeded->gt($start) ? $seeded : $start;
    }

    /**
     * Jejak aktivitas simulasi semua ruang sesi sejak data paling awal dimuat, terbaru dulu.
     *
     * @return EloquentCollection<int, Activity>
     */
    private function loadActivities(): EloquentCollection
    {
        $since = $this->workspaces->pluck('seeded_at')->filter()->min();
        if ($this->workspaces->isEmpty() || $since === null) {
            return new EloquentCollection;
        }

        return Activity::query()
            ->where('log_name', 'sim')
            ->where('created_at', '>=', $since)
            ->whereIn('properties->sim_workspace_id', $this->workspaces->modelKeys())
            ->orderByDesc('created_at')->orderByDesc('id')
            ->get(['id', 'event', 'description', 'causer_id', 'causer_type', 'properties', 'created_at']);
    }
}
