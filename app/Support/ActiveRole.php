<?php

namespace App\Support;

use App\Enums\AppRole;
use App\Models\User;

/**
 * Peran aplikasi yang sedang dipakai ("Masuk sebagai"). Satu pengguna boleh punya beberapa peran,
 * misalnya Kepala Lab yang juga Dosen. Pilihan disimpan di sesi login.
 */
class ActiveRole
{
    public const SESSION_KEY = 'active_role';

    /**
     * @return list<AppRole>
     */
    public function available(User $user): array
    {
        $names = $user->getRoleNames()->all();

        return array_values(array_filter(AppRole::priority(), fn (AppRole $role) => in_array($role->value, $names, true)));
    }

    public function for(User $user): ?AppRole
    {
        $available = $this->available($user);
        $chosen = AppRole::tryFrom((string) session(self::SESSION_KEY));

        return in_array($chosen, $available, true) ? $chosen : ($available[0] ?? null);
    }

    public function switch(User $user, AppRole $role): void
    {
        abort_unless(in_array($role, $this->available($user), true), 403, 'Anda tidak memiliki peran ini.');

        session([self::SESSION_KEY => $role->value]);
    }
}
