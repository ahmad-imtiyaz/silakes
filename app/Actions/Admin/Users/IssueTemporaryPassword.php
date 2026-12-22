<?php

namespace App\Actions\Admin\Users;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Mengganti kata sandi akun dengan kata sandi sementara baru (mis. pengguna lupa kata sandi).
 * Kata sandi lama langsung tidak berlaku.
 */
class IssueTemporaryPassword
{
    public function handle(User $user, User $actor): string
    {
        Gate::forUser($actor)->authorize('update', $user);

        $password = TemporaryPassword::make();
        $user->forceFill(['password' => $password, 'remember_token' => null])->save();

        activity('app')->event('user_password_reset')->causedBy($actor)->performedOn($user)
            ->log("Kata sandi {$user->name} diganti dengan kata sandi sementara");

        return $password;
    }
}
