<?php

namespace App\Actions\Admin\Users;

use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Menonaktifkan atau mengaktifkan kembali akun. Akun nonaktif tidak bisa masuk,
 * dan sesi yang sedang terbuka ikut diakhiri (middleware EnsureUserIsActive). Data tidak dihapus.
 */
class SetUserActive
{
    public function handle(User $user, bool $active, User $actor): void
    {
        Gate::forUser($actor)->authorize('update', $user);

        if (! $active && $user->is($actor)) {
            throw new BusinessRuleException('Anda tidak bisa menonaktifkan akun sendiri.');
        }

        if ($user->is_active === $active) {
            return;
        }

        $user->forceFill(['is_active' => $active])->save();

        activity('app')->event($active ? 'user_activated' : 'user_deactivated')->causedBy($actor)->performedOn($user)
            ->log($active ? "Akun {$user->name} diaktifkan" : "Akun {$user->name} dinonaktifkan");
    }
}
