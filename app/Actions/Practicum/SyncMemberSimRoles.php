<?php

namespace App\Actions\Practicum;

use App\Enums\SimRole;
use App\Exceptions\BusinessRuleException;
use App\Models\SimWorkspace;
use App\Models\User;
use App\Simulation\SimActivity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Dosen menetapkan peran simulasi seorang anggota di sebuah workspace (tabel sim_role_assignments).
 */
class SyncMemberSimRoles
{
    public function __construct(private SimActivity $activity) {}

    /**
     * @param  list<SimRole>  $roles
     */
    public function handle(SimWorkspace $workspace, User $member, array $roles, User $by): void
    {
        Gate::forUser($by)->authorize('manageRoles', $workspace);

        if (! $workspace->hasMember($member)) {
            throw new BusinessRuleException("{$member->name} bukan anggota workspace ini.");
        }

        $roles = array_values(array_unique($roles, SORT_REGULAR));

        DB::transaction(function () use ($workspace, $member, $roles, $by): void {
            $workspace->roleAssignments()
                ->where('user_id', $member->id)
                ->whereNotIn('sim_role', array_map(fn (SimRole $role) => $role->value, $roles))
                ->delete();

            foreach ($roles as $role) {
                $workspace->roleAssignments()->firstOrCreate(['user_id' => $member->id, 'sim_role' => $role]);
            }

            $this->activity->log(
                event: 'sim_roles_changed',
                description: "Peran simulasi {$member->name} diubah",
                subject: $member,
                properties: ['roles' => array_map(fn (SimRole $role) => $role->value, $roles)],
                workspace: $workspace,
                causer: $by,
            );
        });

        $workspace->unsetRelation('roleAssignments');
    }
}
