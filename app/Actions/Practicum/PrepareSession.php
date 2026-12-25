<?php

namespace App\Actions\Practicum;

use App\Enums\ScenarioMode;
use App\Enums\SessionStatus;
use App\Enums\SimRole;
use App\Enums\SubmissionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\PracticumGroup;
use App\Models\PracticumSession;
use App\Models\ScenarioRoleTemplate;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\SimWorkspaceSeeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menyiapkan sesi (planned → ready): membuat workspace untuk tiap kelompok/mahasiswa,
 * mengisinya dari paket data skenario, membagi peran simulasi awal, dan membuat lembar pengumpulan.
 */
class PrepareSession
{
    public function __construct(private SimWorkspaceSeeder $seeder) {}

    /**
     * @return Collection<int, SimWorkspace>
     */
    public function handle(PracticumSession $session, User $by): Collection
    {
        Gate::forUser($by)->authorize('manage', $session);

        if ($session->status !== SessionStatus::Planned) {
            throw new BusinessRuleException('Sesi ini sudah disiapkan sebelumnya.');
        }

        $scenario = $session->scenario;
        $dataset = $scenario->dataset ?? throw new BusinessRuleException('Skenario belum memilih paket data simulasi.');
        $roles = array_values($scenario->roleTemplates->map(fn (ScenarioRoleTemplate $template) => $template->sim_role)->unique()->all());
        $owners = $this->owners($session, $scenario->mode);

        $workspaces = DB::transaction(function () use ($session, $dataset, $roles, $owners, $by) {
            $workspaces = $owners->map(function (array $owner) use ($session, $dataset, $roles) {
                /** @var SimWorkspace $workspace */
                $workspace = $session->workspaces()->create(['owner_type' => $owner['type'], 'owner_id' => $owner['id']]);
                // Susunan anggota dibekukan: perubahan kelompok sesudah ini tidak mengubah workspace ini.
                $workspace->memberUsers()->sync($owner['members']->pluck('id')->all());

                $this->seeder->seed($workspace, $dataset);
                $this->assignDefaultRoles($workspace, $owner['members'], $roles);
                $workspace->submission()->create(['status' => SubmissionStatus::InProgress]);

                return $workspace;
            });

            $session->update(['status' => SessionStatus::Ready]);

            activity('app')->event('session_prepared')->causedBy($by)->performedOn($session)
                ->withProperties(['workspaces' => $workspaces->count()])
                ->log('Sesi praktikum disiapkan');

            return $workspaces;
        });

        return $workspaces;
    }

    /**
     * @return Collection<int, array{type: string, id: int, members: Collection<int, User>}>
     */
    private function owners(PracticumSession $session, ScenarioMode $mode): Collection
    {
        $class = $session->practicumClass;

        if ($mode === ScenarioMode::Individual) {
            $owners = $class->students()->orderBy('name')->get()
                ->map(fn (User $student) => ['type' => 'user', 'id' => $student->id, 'members' => collect([$student])]);
            $empty = 'Kelas belum memiliki mahasiswa.';
        } else {
            $owners = $class->groups()->with(['members' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get()
                ->filter(fn (PracticumGroup $group) => $group->members->isNotEmpty())
                ->map(fn (PracticumGroup $group) => ['type' => 'group', 'id' => $group->id, 'members' => $group->members->toBase()->values()]);
            $empty = 'Kelas belum memiliki kelompok yang berisi anggota.';
        }

        if ($owners->isEmpty()) {
            throw new BusinessRuleException($empty);
        }

        return $owners->values();
    }

    /**
     * Bagi peran bergiliran: setiap peran punya pemegang dan setiap anggota punya minimal satu peran.
     * Dosen bisa mengubahnya lewat SyncMemberSimRoles.
     *
     * @param  Collection<int, User>  $members
     * @param  list<SimRole>  $roles
     */
    private function assignDefaultRoles(SimWorkspace $workspace, Collection $members, array $roles): void
    {
        if ($roles === []) {
            return;
        }

        $rounds = max(count($roles), $members->count());

        for ($i = 0; $i < $rounds; $i++) {
            $workspace->roleAssignments()->firstOrCreate([
                'user_id' => $members[$i % $members->count()]->id,
                'sim_role' => $roles[$i % count($roles)],
            ]);
        }
    }
}
